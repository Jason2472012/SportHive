<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    /**
     * Handle incoming Midtrans payment status notification.
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        $serverKey = (string) config('midtrans.server_key');

        // 1. Signature Verification
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if (! hash_equals($expectedSignature, $signatureKey)) {
            Log::warning('Midtrans Webhook: Invalid signature', [
                'order_id' => $orderId,
                'received_signature' => $signatureKey,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Invalid signature key',
            ], 403);
        }

        // 2. Look up Order / Booking by booking_code, order_number, or payment_ref
        $booking = Booking::query()
            ->where('booking_code', $orderId)
            ->orWhere('order_number', $orderId)
            ->orWhere('payment_ref', $orderId)
            ->first();

        if (! $booking && is_numeric($orderId)) {
            $booking = Booking::find($orderId);
        }

        if (! $booking) {
            Log::warning('Midtrans Webhook: Booking not found', ['order_id' => $orderId]);

            return response()->json([
                'status' => 'error',
                'message' => 'Order not found',
            ], 404);
        }

        // 3. Idempotency Check: if already confirmed / paid, do not double-process
        if (in_array(strtolower($booking->status), ['paid', 'confirmed', 'completed'])) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Order already processed',
            ], 200);
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $paymentType = (string) ($payload['payment_type'] ?? '');
        $transactionId = (string) ($payload['transaction_id'] ?? $orderId);

        // 4. Map transaction_status & fraud_status
        if ($transactionStatus === 'capture') {
            if ($fraudStatus === 'accept') {
                $this->markAsConfirmed($booking, $paymentType, $transactionId);
            }
        } elseif ($transactionStatus === 'settlement') {
            $this->markAsConfirmed($booking, $paymentType, $transactionId);
        } elseif ($transactionStatus === 'pending') {
            $booking->status = 'PENDING';
            $booking->payment_type = $paymentType;
            $booking->save();
        } elseif (in_array($transactionStatus, ['deny', 'cancel'])) {
            $booking->status = 'CANCELLED';
            $booking->payment_type = $paymentType;
            $booking->save();
            $this->releaseSlot($booking);
        } elseif ($transactionStatus === 'expire') {
            $booking->status = 'EXPIRED';
            $booking->payment_type = $paymentType;
            $booking->save();
            $this->releaseSlot($booking);
        }

        return response()->json(['status' => 'ok'], 200);
    }

    /**
     * Mark booking as confirmed / paid and generate ticket code if needed.
     */
    protected function markAsConfirmed(Booking $booking, string $paymentType, string $transactionId): void
    {
        $booking->status = 'PAID';
        $booking->payment_type = $paymentType;
        $booking->payment_ref = $transactionId;
        $booking->paid_at = Carbon::now();

        if (empty($booking->e_ticket_code)) {
            $booking->e_ticket_code = 'SH-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        }

        $booking->save();

        // Mark associated slot as BOOKED
        if ($booking->slot) {
            $booking->slot->status = 'BOOKED';
            $booking->slot->save();
        }
    }

    /**
     * Release held slot back to AVAILABLE if booking cancelled or expired.
     */
    protected function releaseSlot(Booking $booking): void
    {
        if ($booking->slot && in_array(strtoupper($booking->slot->status), ['HELD', 'BOOKED'])) {
            $booking->slot->status = 'AVAILABLE';
            $booking->slot->save();
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\MidtransService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Show checkout / payment summary page for a booking.
     */
    public function show(Request $request, string $identifier, MidtransService $midtransService): View
    {
        // Find booking by booking_code, order_number, or id
        $booking = Booking::query()
            ->where('booking_code', $identifier)
            ->orWhere('order_number', $identifier)
            ->first();

        if (! $booking && is_numeric($identifier)) {
            $booking = Booking::find($identifier);
        }

        if (! $booking) {
            abort(404, 'Data pemesanan tidak ditemukan.');
        }

        // Authorization check
        if ($request->user() && $booking->user_id !== $request->user()->id && ! in_array($request->user()->role, ['SUPER_ADMIN', 'VENUE_OWNER'])) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        $booking->loadMissing(['user', 'slot.court.venue', 'slot.court.sport']);

        $snapToken = $booking->snap_token;
        $errorMessage = null;

        if (in_array(strtolower($booking->status), ['pending', 'pending_payment'])) {
            if ($booking->expires_at && $booking->expires_at->isPast()) {
                $booking->status = 'EXPIRED';
                $booking->save();
            } else {
                try {
                    $snapToken = $midtransService->createSnapToken($booking);
                } catch (Exception $e) {
                    $errorMessage = 'Gagal memuat pembayaran Midtrans: ' . $e->getMessage();
                }
            }
        }

        $isProduction = (bool) config('midtrans.is_production', false);
        $clientKey = (string) config('midtrans.client_key');
        $snapScriptUrl = $isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';

        return view('checkout.show', [
            'booking' => $booking,
            'snapToken' => $snapToken,
            'clientKey' => $clientKey,
            'snapScriptUrl' => $snapScriptUrl,
            'errorMessage' => $errorMessage,
        ]);
    }

    /**
     * Feedback page after payment redirect.
     */
    public function finish(Request $request, string $identifier): View
    {
        $booking = Booking::query()
            ->where('booking_code', $identifier)
            ->orWhere('order_number', $identifier)
            ->first();

        if (! $booking && is_numeric($identifier)) {
            $booking = Booking::find($identifier);
        }

        if (! $booking) {
            abort(404);
        }

        $booking->loadMissing(['user', 'slot.court.venue', 'slot.court.sport']);

        return view('checkout.finish', [
            'booking' => $booking,
            'status' => $booking->status,
        ]);
    }
}

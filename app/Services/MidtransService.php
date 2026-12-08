<?php

namespace App\Services;

use App\Models\Booking;
use Exception;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = (string) config('midtrans.server_key');
        Config::$clientKey = (string) config('midtrans.client_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }

    /**
     * Create or reuse Snap token for the given booking/order.
     */
    public function createSnapToken(Booking $booking): string
    {
        // Reuse existing token if already generated and non-empty
        if (! empty($booking->snap_token)) {
            return $booking->snap_token;
        }

        // Use booking_code or order_number as order_id
        $orderId = ! empty($booking->booking_code)
            ? $booking->booking_code
            : (! empty($booking->order_number) ? $booking->order_number : 'SH-' . $booking->id . '-' . time());

        $booking->booking_code = $orderId;
        $booking->order_number = $orderId;

        $grossAmount = (int) ($booking->gross_amount > 0
            ? $booking->gross_amount
            : round((float) $booking->total_price));

        if ($grossAmount <= 0) {
            $grossAmount = 1;
        }

        $booking->gross_amount = $grossAmount;

        $user = $booking->user;
        $name = $user ? ($user->name ?? 'Pelanggan SportHive') : 'Pelanggan SportHive';
        $email = $user ? ($user->email ?? 'customer@example.com') : 'customer@example.com';
        $phone = $user ? ($user->phone ?? '081234567890') : '081234567890';

        // Load relations for item description
        $booking->loadMissing(['slot.court.venue', 'slot.court.sport']);
        $court = $booking->slot?->court;
        $courtName = $court?->name ?? 'Lapangan Olahraga';
        $venueName = $court?->venue?->name ?? 'SportHive';
        $dateStr = $booking->booking_date ? $booking->booking_date->format('d/m/Y') : ($booking->slot?->start_at?->format('d/m/Y') ?? '');
        $timeStr = ($booking->start_time && $booking->end_time)
            ? substr($booking->start_time, 0, 5) . '-' . substr($booking->end_time, 0, 5)
            : ($booking->slot?->start_at ? $booking->slot->start_at->format('H:i') . '-' . $booking->slot->end_at->format('H:i') : '');

        $itemName = substr("{$venueName} - {$courtName} ({$dateStr} {$timeStr})", 0, 50);

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id' => 'BOOKING-' . $booking->id,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => $itemName,
                ],
            ],
            'customer_details' => [
                'first_name' => $name,
                'email' => $email,
                'phone' => $phone,
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
            $booking->snap_token = $snapToken;
            $booking->save();

            return $snapToken;
        } catch (Exception $e) {
            throw $e;
        }
    }
}

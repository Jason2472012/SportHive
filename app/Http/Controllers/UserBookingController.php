<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\TimeSlot;
use App\Services\MidtransService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserBookingController extends Controller
{
    /**
     * List user's bookings separated into Upcoming/Active and Past/Cancelled.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = Carbon::now();

        $allBookings = Booking::query()
            ->where('user_id', $user->id)
            ->with(['slot.court.venue', 'slot.court.sport'])
            ->latest('created_at')
            ->get();

        $upcoming = $allBookings->filter(function ($b) use ($now) {
            $status = strtolower($b->status);
            if (in_array($status, ['cancelled', 'expired'])) {
                return false;
            }

            if ($status === 'pending_payment' || $status === 'pending') {
                return ! ($b->expires_at && $b->expires_at->isPast());
            }

            // Confirmed / Paid
            $playDate = $b->booking_date ?? ($b->slot?->start_at ? Carbon::parse($b->slot->start_at)->toDateString() : null);
            if ($playDate) {
                return Carbon::parse($playDate)->endOfDay()->isFuture();
            }

            return true;
        });

        $past = $allBookings->reject(function ($b) use ($upcoming) {
            return $upcoming->contains('id', $b->id);
        });

        return view('bookings.index', [
            'upcomingBookings' => $upcoming,
            'pastBookings' => $past,
        ]);
    }

    /**
     * Show booking details.
     */
    public function show(Request $request, Booking $booking): View
    {
        if ($booking->user_id !== $request->user()->id && ! in_array($request->user()->role, ['SUPER_ADMIN', 'VENUE_OWNER'])) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $booking->loadMissing(['slot.court.venue', 'slot.court.sport', 'court.venue', 'court.sport', 'user', 'openRoom']);

        return view('bookings.show', [
            'booking' => $booking,
        ]);
    }

    /**
     * Create a new booking and lock the slots using pessimistic locking inside DB transaction.
     */
    public function store(Request $request, MidtransService $midtransService): RedirectResponse
    {
        $validated = $request->validate([
            'court_id' => ['required', 'exists:courts,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => ['required', 'string', 'regex:/^\d{2}:00$/'],
        ]);

        $court = Court::findOrFail($validated['court_id']);
        $bookingDate = Carbon::parse($validated['booking_date'])->startOfDay();
        $selectedSlotTimes = $validated['slots'];
        sort($selectedSlotTimes);

        // Validate contiguous slots
        $hours = [];
        foreach ($selectedSlotTimes as $timeStr) {
            $hours[] = (int) explode(':', $timeStr)[0];
        }

        for ($i = 0; $i < count($hours) - 1; $i++) {
            if ($hours[$i + 1] !== $hours[$i] + 1) {
                return back()->withInput()->with('error', 'Slot waktu yang dipilih harus berurutan / berdampingan.');
            }
        }

        $startTimeStr = sprintf('%02d:00:00', $hours[0]);
        $endTimeStr = sprintf('%02d:00:00', end($hours) + 1);
        $durationHours = count($hours);

        $now = Carbon::now();

        // Check if starting hour is already in past today
        if ($bookingDate->isToday()) {
            $earliestSlot = $bookingDate->copy()->setHour($hours[0]);
            if ($earliestSlot->lessThanOrEqualTo($now)) {
                return back()->withInput()->with('error', 'Slot jam yang Anda pilih sudah lewat untuk hari ini.');
            }
        }

        $defaultHourlyRate = (float) ($court->hourly_rate > 0 ? $court->hourly_rate : 100000);

        try {
            $booking = DB::transaction(function () use ($court, $bookingDate, $hours, $startTimeStr, $endTimeStr, $durationHours, $defaultHourlyRate, $now, $request) {
                // 1. Lock existing active overlapping bookings for this court
                $overlappingBookings = Booking::query()
                    ->whereHas('slot', function ($q) use ($court) {
                        $q->where('court_id', $court->id);
                    })
                    ->where(function ($q) use ($bookingDate) {
                        $q->whereDate('booking_date', $bookingDate)
                            ->orWhereHas('slot', function ($sq) use ($bookingDate) {
                                $sq->whereDate('start_at', $bookingDate);
                            });
                    })
                    ->where(function ($q) use ($now) {
                        $q->whereIn('status', ['confirmed', 'paid', 'completed', 'CONFIRMED', 'PAID', 'COMPLETED'])
                            ->orWhere(function ($pendingQ) use ($now) {
                                $pendingQ->whereIn('status', ['pending', 'pending_payment', 'PENDING'])
                                    ->where(function ($expQ) use ($now) {
                                        $expQ->whereNull('expires_at')
                                            ->orWhere('expires_at', '>', $now);
                                    });
                            });
                    })
                    ->lockForUpdate()
                    ->get();

                // Check for overlapping hour conflict
                foreach ($overlappingBookings as $ob) {
                    $obStartH = (int) explode(':', (string) ($ob->start_time ?? ($ob->slot ? Carbon::parse($ob->slot->start_at)->format('H:i') : '00:00')))[0];
                    $obEndH = (int) explode(':', (string) ($ob->end_time ?? ($ob->slot ? Carbon::parse($ob->slot->end_at)->format('H:i') : '00:00')))[0];

                    foreach ($hours as $h) {
                        if ($h >= $obStartH && $h < $obEndH) {
                            throw new Exception("Slot jam " . sprintf('%02d:00', $h) . " baru saja dipesan oleh pengguna lain.");
                        }
                    }
                }

                // 2. Check ALL selected hours in time_slots (lock + status + dynamic price)
                $totalPrice = 0.0;
                $firstSlot = null;
                $firstHourPrice = $defaultHourlyRate;

                foreach ($hours as $index => $h) {
                    $slotStartAt = $bookingDate->copy()->setHour($h)->setMinute(0)->setSecond(0);

                    $existingSlot = TimeSlot::query()
                        ->where('court_id', $court->id)
                        ->where('start_at', $slotStartAt)
                        ->lockForUpdate()
                        ->first();

                    if ($existingSlot) {
                        if (in_array(strtoupper((string) $existingSlot->status), ['BOOKED', 'OFF', 'DISABLED', 'HELD'], true)) {
                            throw new Exception("Slot jam " . sprintf('%02d:00', $h) . " tidak tersedia atau sedang dinonaktifkan.");
                        }

                        $hourPrice = $existingSlot->price !== null ? (float) $existingSlot->price : $defaultHourlyRate;
                    } else {
                        $hourPrice = $defaultHourlyRate;
                    }

                    $totalPrice += $hourPrice;

                    if ($index === 0) {
                        $firstSlot = $existingSlot;
                        $firstHourPrice = $hourPrice;
                    }
                }

                // 3. Hold or create the primary time_slot record for relationship integrity
                $firstStartAt = $bookingDate->copy()->setHour($hours[0])->setMinute(0)->setSecond(0);
                $firstEndAt = $bookingDate->copy()->setHour($hours[0] + 1)->setMinute(0)->setSecond(0);

                if (! $firstSlot) {
                    $slot = TimeSlot::create([
                        'court_id' => $court->id,
                        'start_at' => $firstStartAt,
                        'end_at' => $firstEndAt,
                        'price' => $firstHourPrice,
                        'status' => 'HELD',
                    ]);
                } else {
                    $firstSlot->status = 'HELD';
                    $firstSlot->save();
                    $slot = $firstSlot;
                }

                // 4. Create the Booking with PENDING status (mapped to pending_payment) and 15 mins expiration
                $bookingCode = 'SH-' . strtoupper(uniqid());

                $booking = Booking::create([
                    'booking_code' => $bookingCode,
                    'order_number' => $bookingCode,
                    'user_id' => $request->user()->id,
                    'court_id' => $court->id,
                    'slot_id' => $slot->id,
                    'booking_date' => $bookingDate->toDateString(),
                    'start_time' => $startTimeStr,
                    'end_time' => $endTimeStr,
                    'duration_hours' => $durationHours,
                    'status' => 'PENDING',
                    'total_price' => $totalPrice,
                    'gross_amount' => (int) round($totalPrice),
                    'expires_at' => $now->copy()->addMinutes(15),
                ]);

                return $booking;
            });

            // Call Midtrans to generate Snap Token
            $token = $midtransService->createSnapToken($booking);
            $booking->snap_token = $token;
            $booking->save();

            return redirect()->route('bookings.checkout', ['booking' => $booking->booking_code])
                ->with('success', 'Jadwal berhasil dikunci! Silakan selesaikan pembayaran sebelum batas waktu habis.');
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel unpaid booking to release the slot immediately.
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id && ! in_array($request->user()->role, ['SUPER_ADMIN', 'VENUE_OWNER'])) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (! in_array(strtolower($booking->status), ['pending', 'pending_payment'])) {
            return back()->with('error', 'Hanya pemesanan yang belum dibayar yang dapat dibatalkan.');
        }

        $booking->status = 'CANCELLED';
        $booking->save();

        if ($booking->slot && strtoupper($booking->slot->status) === 'HELD') {
            $booking->slot->status = 'AVAILABLE';
            $booking->slot->save();
        }

        return redirect()->route('bookings.index')->with('success', 'Pemesanan berhasil dibatalkan dan slot telah dilepas.');
    }
}

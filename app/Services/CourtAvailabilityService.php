<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CourtAvailabilityService
{
    /**
     * Generate hourly slots for a court on a given date and check their availability.
     *
     * @return Collection<int, array{
     *     slot_id: int|null,
     *     start_time: string,
     *     end_time: string,
     *     price: float,
     *     is_available: bool,
     *     reason: string|null
     * }>
     */
    public function getAvailableSlots(Court $court, string $dateString): Collection
    {
        $date = Carbon::parse($dateString)->startOfDay();
        $isToday = $date->isToday();
        $now = Carbon::now();

        // Operating hours
        $openTimeStr = $court->open_time ? substr((string) $court->open_time, 0, 5) : '08:00';
        $closeTimeStr = $court->close_time ? substr((string) $court->close_time, 0, 5) : '23:00';

        $openHour = (int) explode(':', $openTimeStr)[0];
        $closeHour = (int) explode(':', $closeTimeStr)[0];

        if ($closeHour <= $openHour) {
            $closeHour = 23;
        }

        $hourlyRate = (float) ($court->hourly_rate > 0 ? $court->hourly_rate : 100000);

        // Fetch pre-configured time slots if any exist for this court on this date
        $existingTimeSlots = TimeSlot::query()
            ->where('court_id', $court->id)
            ->whereDate('start_at', $date)
            ->get()
            ->keyBy(function ($slot) {
                return Carbon::parse($slot->start_at)->format('H:i');
            });

        // Fetch overlapping active bookings for this court on this date
        // Overlapping if status in ('confirmed', 'paid', 'completed') OR
        // status in ('pending', 'pending_payment') with expires_at in the future.
        $activeBookings = Booking::query()
            ->whereHas('slot', function ($q) use ($court) {
                $q->where('court_id', $court->id);
            })
            ->where(function ($q) use ($date) {
                $q->whereDate('booking_date', $date)
                    ->orWhereHas('slot', function ($sq) use ($date) {
                        $sq->whereDate('start_at', $date);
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
            ->get();

        $bookedHours = [];
        foreach ($activeBookings as $b) {
            if ($b->start_time && $b->end_time) {
                $startH = (int) explode(':', (string) $b->start_time)[0];
                $endH = (int) explode(':', (string) $b->end_time)[0];
                for ($h = $startH; $h < $endH; $h++) {
                    $bookedHours[sprintf('%02d:00', $h)] = true;
                }
            } elseif ($b->slot) {
                $startH = (int) Carbon::parse($b->slot->start_at)->format('H');
                $endH = (int) Carbon::parse($b->slot->end_at)->format('H');
                for ($h = $startH; $h < $endH; $h++) {
                    $bookedHours[sprintf('%02d:00', $h)] = true;
                }
            }
        }

        $slots = collect();

        for ($hour = $openHour; $hour < $closeHour; $hour++) {
            $startStr = sprintf('%02d:00', $hour);
            $endStr = sprintf('%02d:00', $hour + 1);

            $slotDateTime = $date->copy()->setHour($hour)->setMinute(0)->setSecond(0);

            $matchedDbSlot = $existingTimeSlots->get($startStr);
            $slotId = $matchedDbSlot ? $matchedDbSlot->id : null;
            $price = $matchedDbSlot ? (float) $matchedDbSlot->price : $hourlyRate;

            $isAvailable = true;
            $reason = null;

            // 1. Check if in the past
            if ($isToday && $slotDateTime->lessThanOrEqualTo($now)) {
                $isAvailable = false;
                $reason = 'Waktu telah lewat';
            } elseif ($date->isPast() && ! $isToday) {
                $isAvailable = false;
                $reason = 'Tanggal telah lewat';
            }

            // 2. Check if locked by manual status in DB slot (e.g. OFF / HELD / BOOKED)
            if ($isAvailable && $matchedDbSlot && in_array(strtoupper($matchedDbSlot->status), ['BOOKED', 'OFF'])) {
                $isAvailable = false;
                $reason = 'Sudah dipesan';
            }

            // 3. Check if occupied by overlapping active booking
            if ($isAvailable && isset($bookedHours[$startStr])) {
                $isAvailable = false;
                $reason = 'Sudah dipesan';
            }

            $slots->push([
                'slot_id' => $slotId,
                'start_time' => $startStr,
                'end_time' => $endStr,
                'price' => $price,
                'is_available' => $isAvailable,
                'reason' => $reason,
            ]);
        }

        return $slots;
    }
}

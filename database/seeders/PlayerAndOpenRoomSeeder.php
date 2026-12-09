<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Court;
use App\Models\OpenRoom;
use App\Models\RoomMember;
use App\Models\SportSkillLevel;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\UserSportProfile;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlayerAndOpenRoomSeeder extends Seeder
{
    /**
     * Seed Player accounts (Organizer & Member), upcoming PAID bookings, and a sample Open Room.
     */
    public function run(): void
    {
        $organizer = User::query()->where('email', 'player@sporthive.id')->first();

        if (! $organizer) {
            $organizer = User::query()->create([
                'name' => 'Andi Pratama',
                'email' => 'player@sporthive.id',
                'role' => 'PLAYER',
                'password_hash' => Hash::make('password'),
                'phone' => '081333444555',
                'rating_avg' => 4.75,
                'rating_count' => 4,
                'is_active' => true,
            ]);
        }

        $member = User::query()->firstOrNew([
            'email' => 'member@sporthive.id',
        ]);
        $member->forceFill([
            'name' => 'Bima Wijaya',
            'role' => 'PLAYER',
            'password_hash' => Hash::make('password'),
            'phone' => '081444555666',
            'rating_avg' => 4.50,
            'rating_count' => 2,
            'is_active' => true,
        ])->save();

        $futsalCourt = Court::query()
            ->whereHas('venue', fn ($q) => $q->where('validation_status', 'APPROVED'))
            ->whereHas('sport', fn ($q) => $q->where('name', 'Futsal'))
            ->first();

        $badmintonCourt = Court::query()
            ->whereHas('venue', fn ($q) => $q->where('validation_status', 'APPROVED'))
            ->whereHas('sport', fn ($q) => $q->where('name', 'Badminton'))
            ->first();

        if (! $futsalCourt) {
            return;
        }

        $futsalSkill = SportSkillLevel::query()
            ->where('sport_id', $futsalCourt->sport_id)
            ->where('name', 'Intermediate')
            ->first();

        if ($futsalSkill) {
            UserSportProfile::query()->firstOrCreate(
                ['user_id' => $organizer->id, 'sport_id' => $futsalCourt->sport_id],
                ['skill_level_id' => $futsalSkill->id, 'is_favorite' => true]
            );
            UserSportProfile::query()->firstOrCreate(
                ['user_id' => $member->id, 'sport_id' => $futsalCourt->sport_id],
                ['skill_level_id' => $futsalSkill->id, 'is_favorite' => true]
            );
        }

        $tomorrow = Carbon::tomorrow();

        // 1. Upcoming PAID booking (BELUM punya Open Room) -> siap untuk uji tombol "Buka Open Room"
        $slotForNewRoom = TimeSlot::query()->firstOrCreate(
            [
                'court_id' => $futsalCourt->id,
                'start_at' => $tomorrow->copy()->setTime(19, 0, 0),
                'end_at' => $tomorrow->copy()->setTime(20, 0, 0),
            ],
            [
                'price' => 150000,
                'status' => 'BOOKED',
            ]
        );

        Booking::query()->firstOrCreate(
            ['slot_id' => $slotForNewRoom->id],
            [
                'booking_code' => 'SH-DEMO-OPEN1',
                'order_number' => 'SH-DEMO-OPEN1',
                'user_id' => $organizer->id,
                'court_id' => $futsalCourt->id,
                'booking_date' => $tomorrow->toDateString(),
                'start_time' => '19:00:00',
                'end_time' => '20:00:00',
                'duration_hours' => 1,
                'status' => 'PAID',
                'total_price' => 150000,
                'gross_amount' => 150000,
                'payment_type' => 'qris',
                'payment_ref' => 'PAY-DEMO-OPEN1',
                'e_ticket_code' => 'SH-DEMO-OPEN1',
                'paid_at' => now(),
            ]
        );

        // 2. Upcoming PAID booking + Sample Active Open Room -> siap untuk uji Discovery Feed & Room Preview
        $targetCourt = $badmintonCourt ?? $futsalCourt;
        $targetPrice = $badmintonCourt ? 75000 : 150000;
        $slotForExistingRoom = TimeSlot::query()->firstOrCreate(
            [
                'court_id' => $targetCourt->id,
                'start_at' => $tomorrow->copy()->setTime(20, 0, 0),
                'end_at' => $tomorrow->copy()->setTime(21, 0, 0),
            ],
            [
                'price' => $targetPrice,
                'status' => 'BOOKED',
            ]
        );

        $existingRoomBooking = Booking::query()->firstOrCreate(
            ['slot_id' => $slotForExistingRoom->id],
            [
                'booking_code' => 'SH-DEMO-ROOM1',
                'order_number' => 'SH-DEMO-ROOM1',
                'user_id' => $organizer->id,
                'court_id' => $targetCourt->id,
                'booking_date' => $tomorrow->toDateString(),
                'start_time' => '20:00:00',
                'end_time' => '21:00:00',
                'duration_hours' => 1,
                'status' => 'PAID',
                'total_price' => $targetPrice,
                'gross_amount' => $targetPrice,
                'payment_type' => 'qris',
                'payment_ref' => 'PAY-DEMO-ROOM1',
                'e_ticket_code' => 'SH-DEMO-ROOM1',
                'paid_at' => now(),
            ]
        );

        $skillTarget = SportSkillLevel::query()
            ->where('sport_id', $targetCourt->sport_id)
            ->orderBy('level_order')
            ->first();

        $openRoom = OpenRoom::query()->firstOrCreate(
            ['booking_id' => $existingRoomBooking->id],
            [
                'title' => 'Main Bareng ' . ($targetCourt->sport->name ?? 'Olahraga') . ' Malam',
                'description' => 'Bawa raket/sepatu sendiri. Patungan dibayar tunai/transfer langsung di lokasi ke Organizer.',
                'type' => 'FUN',
                'quota' => 5,
                'fee_per_person' => 25000,
                'skill_target_id' => $skillTarget?->id,
                'status' => 'OPEN',
            ]
        );

        RoomMember::query()->firstOrCreate(
            ['room_id' => $openRoom->id, 'user_id' => $organizer->id],
            ['joined_at' => now()]
        );
    }
}

<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\Court;
use App\Models\JoinRequest;
use App\Models\Notification;
use App\Models\OpenRoom;
use App\Models\Rating;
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
                'title' => 'Main Bareng '.($targetCourt->sport->name ?? 'Olahraga').' Malam',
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

        // 3. Extra sample player (Citra) + second active Open Room with ACCEPTED member, Chat Messages, Ratings, & Notifications
        $extraMember = User::query()->firstOrNew([
            'email' => 'citra@sporthive.id',
        ]);
        $extraMember->forceFill([
            'name' => 'Citra Lestari',
            'role' => 'PLAYER',
            'password_hash' => Hash::make('password'),
            'phone' => '081555666777',
            'rating_avg' => 4.90,
            'rating_count' => 3,
            'is_active' => true,
        ])->save();

        $futsalBeginner = SportSkillLevel::query()
            ->where('sport_id', $futsalCourt->sport_id)
            ->orderBy('level_order')
            ->first();

        if ($futsalBeginner) {
            UserSportProfile::query()->firstOrCreate(
                ['user_id' => $extraMember->id, 'sport_id' => $futsalCourt->sport_id],
                ['skill_level_id' => $futsalBeginner->id, 'is_favorite' => true]
            );
        }

        $dayAfterTomorrow = Carbon::tomorrow()->addDay();
        $slotForJoinedRoom = TimeSlot::query()->firstOrCreate(
            [
                'court_id' => $futsalCourt->id,
                'start_at' => $dayAfterTomorrow->copy()->setTime(18, 0, 0),
                'end_at' => $dayAfterTomorrow->copy()->setTime(19, 0, 0),
            ],
            [
                'price' => 150000,
                'status' => 'BOOKED',
            ]
        );

        $joinedRoomBooking = Booking::query()->firstOrCreate(
            ['slot_id' => $slotForJoinedRoom->id],
            [
                'booking_code' => 'SH-DEMO-ROOM2',
                'order_number' => 'SH-DEMO-ROOM2',
                'user_id' => $organizer->id,
                'court_id' => $futsalCourt->id,
                'booking_date' => $dayAfterTomorrow->toDateString(),
                'start_time' => '18:00:00',
                'end_time' => '19:00:00',
                'duration_hours' => 1,
                'status' => 'PAID',
                'total_price' => 150000,
                'gross_amount' => 150000,
                'payment_type' => 'qris',
                'payment_ref' => 'PAY-DEMO-ROOM2',
                'e_ticket_code' => 'SH-DEMO-ROOM2',
                'paid_at' => now(),
            ]
        );

        $joinedOpenRoom = OpenRoom::query()->firstOrCreate(
            ['booking_id' => $joinedRoomBooking->id],
            [
                'title' => 'Mini Turnamen Futsal Komunitas',
                'description' => 'Format 5v5 kompetitif santai. Siapkan jersey gelap dan terang. Patungan dibayar langsung di lokasi.',
                'type' => 'TOURNAMENT',
                'quota' => 6,
                'fee_per_person' => 30000,
                'skill_target_id' => $futsalSkill?->id,
                'status' => 'OPEN',
            ]
        );

        foreach ([$organizer->id, $member->id, $extraMember->id] as $participantId) {
            RoomMember::query()->firstOrCreate(
                ['room_id' => $joinedOpenRoom->id, 'user_id' => $participantId],
                ['joined_at' => now()]
            );
        }

        JoinRequest::query()->firstOrCreate(
            ['room_id' => $joinedOpenRoom->id, 'user_id' => $member->id],
            [
                'message' => 'Siap gabung sebagai flank, rutin main futsal akhir pekan!',
                'status' => 'ACCEPTED',
                'created_at' => now()->subHours(3),
                'responded_at' => now()->subHours(2),
            ]
        );

        JoinRequest::query()->firstOrCreate(
            ['room_id' => $joinedOpenRoom->id, 'user_id' => $extraMember->id],
            [
                'message' => 'Ikut meramaikan turnamen santai ya!',
                'status' => 'ACCEPTED',
                'created_at' => now()->subHours(2),
                'responded_at' => now()->subHour(),
            ]
        );

        Rating::query()->firstOrCreate(
            [
                'room_id' => $joinedOpenRoom->id,
                'rater_id' => $member->id,
                'ratee_id' => $organizer->id,
            ],
            [
                'stars' => 5,
                'comment' => 'Organizer sangat responsif dan koordinasi jadwalnya rapi!',
                'created_at' => now()->subDay(),
            ]
        );

        if ($joinedOpenRoom->chatMessages()->count() === 0) {
            ChatMessage::query()->create([
                'room_id' => $joinedOpenRoom->id,
                'sender_id' => $organizer->id,
                'body' => 'Halo teman-teman! Terima kasih sudah gabung. Nanti kita kumpul 15 menit sebelum kick-off ya.',
                'created_at' => now()->subMinutes(45),
            ]);
            ChatMessage::query()->create([
                'room_id' => $joinedOpenRoom->id,
                'sender_id' => $member->id,
                'body' => 'Siap Mas Andi! Saya bawa jersey warna gelap dan terang.',
                'created_at' => now()->subMinutes(20),
            ]);
        }

        // Seed sample notifications for immediate UI verification
        if (Notification::query()->where('user_id', $member->id)->count() === 0) {
            Notification::sendNotification(
                userId: (int) $member->id,
                type: 'JOIN_STATUS',
                title: 'Permintaan Gabung Diterima',
                body: 'Organizer telah menerima permintaan Anda untuk bergabung di "'.$joinedOpenRoom->title.'". Anda sekarang dapat mengakses Chat Room.',
                refType: 'open_room',
                refId: (int) $joinedOpenRoom->id
            );
            Notification::sendNotification(
                userId: (int) $member->id,
                type: 'NEW_CHAT',
                title: 'Pesan Baru di '.$joinedOpenRoom->title,
                body: $organizer->name.': Halo teman-teman! Nanti kita kumpul 15 menit sebelum kick-off ya.',
                refType: 'room_chat',
                refId: (int) $joinedOpenRoom->id
            );
            Notification::sendNotification(
                userId: (int) $member->id,
                type: 'SCHEDULE_REMINDER',
                title: 'Pengingat Jadwal Main',
                body: 'Jangan lupa sesi "'.$joinedOpenRoom->title.'" dijadwalkan pada '.$dayAfterTomorrow->format('d M Y').' pukul 18:00 WIB.',
                refType: 'open_room',
                refId: (int) $joinedOpenRoom->id
            );
        }

        if (Notification::query()->where('user_id', $organizer->id)->count() === 0) {
            Notification::sendNotification(
                userId: (int) $organizer->id,
                type: 'NEW_CHAT',
                title: 'Pesan Baru di '.$joinedOpenRoom->title,
                body: $member->name.': Siap Mas Andi! Saya bawa jersey warna gelap dan terang.',
                refType: 'room_chat',
                refId: (int) $joinedOpenRoom->id
            );
        }
    }
}

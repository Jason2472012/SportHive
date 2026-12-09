<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\Court;
use App\Models\JoinRequest;
use App\Models\Notification;
use App\Models\OpenRoom;
use App\Models\RoomMember;
use App\Models\Sport;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomChatTest extends TestCase
{
    use RefreshDatabase;

    private function createChatFixture(): array
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'VENUE_OWNER',
            'is_active' => true,
        ]);

        $organizer = User::create([
            'name' => 'Andi Organizer',
            'email' => 'org_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $acceptedMember = User::create([
            'name' => 'Bima Member',
            'email' => 'member_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $pendingPlayer = User::create([
            'name' => 'Candra Pending',
            'email' => 'pending_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $outsider = User::create([
            'name' => 'Dodi Outsider',
            'email' => 'outsider_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $sport = Sport::query()->create(['name' => 'Futsal', 'is_active' => true, 'created_at' => now()]);
        $venue = Venue::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Arena Juara',
            'address' => 'Jl. Braga 10',
            'city' => 'Bandung',
            'validation_status' => 'APPROVED',
        ]);
        $court = Court::query()->create([
            'venue_id' => $venue->id,
            'sport_id' => $sport->id,
            'name' => 'Lapangan 1',
            'open_time' => '08:00:00',
            'close_time' => '23:00:00',
            'hourly_rate' => 120000,
            'is_active' => true,
        ]);

        $tomorrow = Carbon::tomorrow();
        $slot = TimeSlot::query()->create([
            'court_id' => $court->id,
            'start_at' => $tomorrow->copy()->setTime(19, 0),
            'end_at' => $tomorrow->copy()->setTime(20, 0),
            'price' => 120000,
            'status' => 'BOOKED',
        ]);

        $booking = Booking::query()->create([
            'user_id' => $organizer->id,
            'court_id' => $court->id,
            'slot_id' => $slot->id,
            'booking_date' => $tomorrow->toDateString(),
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 1,
            'status' => 'PAID',
            'total_price' => 120000,
            'gross_amount' => 120000,
        ]);

        $room = OpenRoom::query()->create([
            'booking_id' => $booking->id,
            'title' => 'Futsal Malam Koordinasi',
            'type' => 'FUN',
            'quota' => 5,
            'fee_per_person' => 25000,
            'status' => 'OPEN',
        ]);

        RoomMember::query()->create(['room_id' => $room->id, 'user_id' => $organizer->id, 'joined_at' => now()]);
        RoomMember::query()->create(['room_id' => $room->id, 'user_id' => $acceptedMember->id, 'joined_at' => now()]);

        JoinRequest::query()->create([
            'room_id' => $room->id,
            'user_id' => $pendingPlayer->id,
            'status' => 'PENDING',
            'created_at' => now(),
        ]);

        return compact('organizer', 'acceptedMember', 'pendingPlayer', 'outsider', 'room');
    }

    public function test_non_members_and_pending_requesters_are_forbidden_from_room_chat(): void
    {
        $fx = $this->createChatFixture();
        $room = $fx['room'];

        foreach ([$fx['pendingPlayer'], $fx['outsider']] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->get(route('rooms.chat.show', $room))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->getJson(route('rooms.chat.messages', $room))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->postJson(route('rooms.chat.store', $room), ['body' => 'Halo ilegal'])
                ->assertForbidden();
        }
    }

    public function test_organizer_and_accepted_member_can_send_poll_and_trigger_new_chat_notifications(): void
    {
        $fx = $this->createChatFixture();
        $organizer = $fx['organizer'];
        $member = $fx['acceptedMember'];
        $room = $fx['room'];

        // Member opens chat page
        $this->actingAs($member)
            ->get(route('rooms.chat.show', $room))
            ->assertOk()
            ->assertSee('Futsal Malam Koordinasi');

        // Member sends message via JSON
        $postRes = $this->actingAs($member)
            ->postJson(route('rooms.chat.store', $room), [
                'body' => 'Halo semua, pakai jersey biru ya!',
            ]);

        $postRes->assertCreated()
            ->assertJsonPath('message.body', 'Halo semua, pakai jersey biru ya!')
            ->assertJsonPath('message.is_mine', true);

        $firstMsgId = (int) $postRes->json('message.id');

        // Organizer receives NEW_CHAT notification, sender does NOT
        $this->assertDatabaseHas('notifications', [
            'user_id' => $organizer->id,
            'type' => 'NEW_CHAT',
            'ref_type' => 'room_chat',
            'ref_id' => $room->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $member->id,
            'type' => 'NEW_CHAT',
            'ref_type' => 'room_chat',
            'ref_id' => $room->id,
        ]);

        // Organizer polls messages and marks unread NEW_CHAT notifications for this room as read
        $this->actingAs($organizer)
            ->getJson(route('rooms.chat.messages', $room))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'Halo semua, pakai jersey biru ya!');

        $this->assertSame(
            0,
            Notification::query()
                ->where('user_id', $organizer->id)
                ->where('type', 'NEW_CHAT')
                ->whereNull('read_at')
                ->count()
        );

        // Organizer replies via form POST
        $this->actingAs($organizer)
            ->post(route('rooms.chat.store', $room), [
                'body' => 'Siap, sampai ketemu jam 19.00!',
            ])
            ->assertRedirect(route('rooms.chat.show', $room));

        // Member polls with after_id and gets ONLY the new reply
        $this->actingAs($member)
            ->getJson(route('rooms.chat.messages', ['room' => $room, 'after_id' => $firstMsgId]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'Siap, sampai ketemu jam 19.00!')
            ->assertJsonPath('messages.0.is_organizer', true);

        $this->assertSame(2, ChatMessage::query()->where('room_id', $room->id)->count());
    }

    public function test_whitespace_only_chat_message_is_rejected(): void
    {
        $fx = $this->createChatFixture();

        $this->actingAs($fx['acceptedMember'])
            ->postJson(route('rooms.chat.store', $fx['room']), ['body' => '    '])
            ->assertUnprocessable();
    }
}

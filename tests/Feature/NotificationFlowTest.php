<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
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

class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRoom(): array
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'VENUE_OWNER',
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Pemain Satu',
            'email' => 'p1_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $otherUser = User::create([
            'name' => 'Pemain Dua',
            'email' => 'p2_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $sport = Sport::query()->create(['name' => 'Badminton', 'is_active' => true, 'created_at' => now()]);
        $venue = Venue::query()->create([
            'owner_id' => $owner->id,
            'name' => 'GOR Jaya',
            'address' => 'Jl. Sudirman',
            'city' => 'Bandung',
            'validation_status' => 'APPROVED',
        ]);
        $court = Court::query()->create([
            'venue_id' => $venue->id,
            'sport_id' => $sport->id,
            'name' => 'Court 1',
            'open_time' => '08:00:00',
            'close_time' => '23:00:00',
            'hourly_rate' => 75000,
            'is_active' => true,
        ]);

        $startAt = Carbon::now()->addHour()->startOfMinute();
        $slot = TimeSlot::query()->create([
            'court_id' => $court->id,
            'start_at' => $startAt,
            'end_at' => $startAt->copy()->addHour(),
            'price' => 75000,
            'status' => 'BOOKED',
        ]);

        $booking = Booking::query()->create([
            'user_id' => $user->id,
            'court_id' => $court->id,
            'slot_id' => $slot->id,
            'booking_date' => $startAt->toDateString(),
            'start_time' => $startAt->format('H:i:s'),
            'end_time' => $startAt->copy()->addHour()->format('H:i:s'),
            'duration_hours' => 1,
            'status' => 'PAID',
            'total_price' => 75000,
            'gross_amount' => 75000,
        ]);

        $room = OpenRoom::query()->create([
            'booking_id' => $booking->id,
            'title' => 'Badminton Sore Cepat',
            'type' => 'FUN',
            'quota' => 4,
            'fee_per_person' => 20000,
            'status' => 'OPEN',
        ]);

        RoomMember::query()->create(['room_id' => $room->id, 'user_id' => $user->id, 'joined_at' => now()]);
        RoomMember::query()->create(['room_id' => $room->id, 'user_id' => $otherUser->id, 'joined_at' => now()]);

        return compact('user', 'otherUser', 'room');
    }

    public function test_user_can_view_filter_open_and_mark_notifications_as_read(): void
    {
        $fx = $this->createUserWithRoom();
        $user = $fx['user'];
        $otherUser = $fx['otherUser'];
        $room = $fx['room'];

        $n1 = Notification::sendNotification(
            userId: (int) $user->id,
            type: 'JOIN_REQUEST',
            title: 'Request Masuk',
            body: 'Ada pemain baru mengajukan gabung.',
            refType: 'open_room',
            refId: (int) $room->id
        );

        $n2 = Notification::sendNotification(
            userId: (int) $user->id,
            type: 'NEW_CHAT',
            title: 'Pesan Chat Baru',
            body: 'Bawa shuttlecock ya!',
            refType: 'room_chat',
            refId: (int) $room->id
        );

        // Notification center lists both
        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Request Masuk')
            ->assertSee('Pesan Chat Baru');

        // Filter by type NEW_CHAT (main list contains only n2, not n1)
        $this->actingAs($user)
            ->get(route('notifications.index', ['type' => 'NEW_CHAT']))
            ->assertOk()
            ->assertSee('Pesan Chat Baru')
            ->assertViewHas('notifications', function ($paginator) use ($n1, $n2) {
                $ids = collect($paginator->items())->pluck('id')->all();

                return in_array($n2->id, $ids, true) && ! in_array($n1->id, $ids, true);
            });

        // Unread summary JSON for navbar bell
        $this->actingAs($user)
            ->getJson(route('notifications.unread-summary'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'items');

        // Other user cannot open or mark someone else's notification
        $this->actingAs($otherUser)
            ->get(route('notifications.open', $n1))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patch(route('notifications.read', $n1))
            ->assertForbidden();

        // Opening notification marks as read and redirects to referenced room
        $this->actingAs($user)
            ->get(route('notifications.open', $n1))
            ->assertRedirect(route('rooms.show', $room));

        $this->assertNotNull($n1->fresh()->read_at);
        $this->assertNull($n2->fresh()->read_at);

        // Mark all as read marks remaining unread notification
        $this->actingAs($user)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull($n2->fresh()->read_at);
        $this->actingAs($user)
            ->getJson(route('notifications.unread-summary'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_schedule_reminder_command_notifies_upcoming_room_members_once(): void
    {
        $fx = $this->createUserWithRoom();
        $user = $fx['user'];
        $otherUser = $fx['otherUser'];
        $room = $fx['room'];

        $this->artisan('rooms:send-schedule-reminders', ['--hours' => 2])
            ->assertSuccessful();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'SCHEDULE_REMINDER',
            'ref_type' => 'open_room',
            'ref_id' => $room->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $otherUser->id,
            'type' => 'SCHEDULE_REMINDER',
            'ref_type' => 'open_room',
            'ref_id' => $room->id,
        ]);

        // Running again must not create duplicates
        $this->artisan('rooms:send-schedule-reminders', ['--hours' => 2])
            ->assertSuccessful();

        $this->assertSame(
            2,
            Notification::query()->where('type', 'SCHEDULE_REMINDER')->where('ref_id', $room->id)->count()
        );
    }
}

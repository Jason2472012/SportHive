<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\OpenRoom;
use App\Models\RoomMember;
use App\Models\Sport;
use App\Models\SportSkillLevel;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenRoomFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createBookingFixture(string $status = 'PAID', ?Carbon $date = null): array
    {
        $owner = User::create([
            'name' => 'Owner Arena',
            'email' => 'owner_' . uniqid() . '@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'VENUE_OWNER',
            'is_active' => true,
        ]);
        $player = User::create([
            'name' => 'Player Satu',
            'email' => 'player_' . uniqid() . '@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
            'rating_avg' => 4.8,
            'rating_count' => 5,
        ]);

        $sport = Sport::query()->create([
            'name' => 'Futsal',
            'is_active' => true,
            'created_at' => now(),
        ]);

        $skill = SportSkillLevel::query()->create([
            'sport_id' => $sport->id,
            'name' => 'Intermediate',
            'level_order' => 2,
        ]);

        $venue = Venue::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Arena Juara',
            'address' => 'Jl. Merdeka No. 10',
            'city' => 'Bandung',
            'validation_status' => 'APPROVED',
        ]);

        $court = Court::query()->create([
            'venue_id' => $venue->id,
            'sport_id' => $sport->id,
            'name' => 'Lapangan A',
            'open_time' => '08:00:00',
            'close_time' => '23:00:00',
            'hourly_rate' => 120000,
            'is_active' => true,
        ]);

        $playDate = $date ?? Carbon::tomorrow();
        $slot = TimeSlot::query()->create([
            'court_id' => $court->id,
            'start_at' => $playDate->copy()->setTime(19, 0, 0),
            'end_at' => $playDate->copy()->setTime(20, 0, 0),
            'price' => 120000,
            'status' => 'BOOKED',
        ]);

        $booking = Booking::query()->create([
            'user_id' => $player->id,
            'court_id' => $court->id,
            'slot_id' => $slot->id,
            'booking_date' => $playDate->toDateString(),
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 1,
            'status' => $status,
            'total_price' => 120000,
            'gross_amount' => 120000,
        ]);

        return compact('owner', 'player', 'sport', 'skill', 'venue', 'court', 'slot', 'booking');
    }

    public function test_booking_owner_with_paid_upcoming_booking_can_create_open_room(): void
    {
        $fixture = $this->createBookingFixture('PAID');
        $player = $fixture['player'];
        $booking = $fixture['booking'];
        $skill = $fixture['skill'];

        // Booking detail page shows "Buka Open Room"
        $this->actingAs($player)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Buka Open Room');

        // Create form loads
        $this->actingAs($player)
            ->get(route('rooms.create', $booking))
            ->assertOk()
            ->assertSee('Buka Open Room');

        // Store Open Room
        $response = $this->actingAs($player)
            ->post(route('rooms.store', $booking), [
                'title' => 'Futsal Santai Malam',
                'type' => 'FUN',
                'additional_players' => 4,
                'fee_per_person' => 25000,
                'skill_target_id' => $skill->id,
                'description' => 'Bawa jersey gelap dan terang.',
            ]);

        $room = OpenRoom::query()->where('booking_id', $booking->id)->first();
        $this->assertNotNull($room);
        $response->assertRedirect(route('rooms.show', $room));

        $this->assertSame(5, $room->quota);
        $this->assertSame(4, $room->getRemainingSlots());
        $this->assertTrue(
            RoomMember::query()
                ->where('room_id', $room->id)
                ->where('user_id', $player->id)
                ->exists()
        );

        // Booking detail page now shows "Lihat Open Room"
        $this->actingAs($player)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Lihat Open Room');
    }

    public function test_unpaid_booking_or_non_owner_cannot_create_open_room(): void
    {
        $fixture = $this->createBookingFixture('PENDING');
        $player = $fixture['player'];
        $booking = $fixture['booking'];
        $otherPlayer = User::create([
            'name' => 'Other Player',
            'email' => 'other_' . uniqid() . '@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        // Non-owner gets 403
        $this->actingAs($otherPlayer)
            ->get(route('rooms.create', $booking))
            ->assertForbidden();

        // Owner with PENDING booking gets redirected with error
        $this->actingAs($player)
            ->get(route('rooms.create', $booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('error');
    }

    public function test_discovery_feed_and_room_preview_work_with_filters(): void
    {
        $fixture = $this->createBookingFixture('PAID');
        $player = $fixture['player'];
        $booking = $fixture['booking'];
        $sport = $fixture['sport'];
        $skill = $fixture['skill'];

        $room = OpenRoom::query()->create([
            'booking_id' => $booking->id,
            'title' => 'Sparring Futsal Bandung',
            'description' => 'Main santai tapi tetap sportif.',
            'type' => 'TOURNAMENT',
            'quota' => 5,
            'fee_per_person' => 30000,
            'skill_target_id' => $skill->id,
            'status' => 'OPEN',
        ]);

        RoomMember::query()->create([
            'room_id' => $room->id,
            'user_id' => $player->id,
            'joined_at' => now(),
        ]);

        $viewer = User::create([
            'name' => 'Viewer Player',
            'email' => 'viewer_' . uniqid() . '@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        // Discovery feed shows room
        $this->actingAs($viewer)
            ->get(route('rooms.index', [
                'sport_id' => $sport->id,
                'city' => 'Bandung',
                'skill_target_id' => $skill->id,
            ]))
            ->assertOk()
            ->assertSee('Sparring Futsal Bandung')
            ->assertSee('Sisa 4 slot tersedia');

        // Filter mismatch hides room
        $this->actingAs($viewer)
            ->get(route('rooms.index', ['city' => 'Surabaya']))
            ->assertOk()
            ->assertDontSee('Sparring Futsal Bandung');

        // Room preview shows details, off-platform notice, and organizer roster
        $this->actingAs($viewer)
            ->get(route('rooms.show', $room))
            ->assertOk()
            ->assertSee('Sparring Futsal Bandung')
            ->assertSee('di luar aplikasi')
            ->assertSee($player->name)
            ->assertSee('Organizer');
    }
}

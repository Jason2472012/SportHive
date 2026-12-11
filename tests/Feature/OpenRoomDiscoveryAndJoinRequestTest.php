<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\Court;
use App\Models\JoinRequest;
use App\Models\Notification;
use App\Models\OpenRoom;
use App\Models\Rating;
use App\Models\RoomMember;
use App\Models\Sport;
use App\Models\SportSkillLevel;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\UserSportProfile;
use App\Models\Venue;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenRoomDiscoveryAndJoinRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createMatchmakingFixtures(): array
    {
        $owner = User::create([
            'name' => 'Owner Venue',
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
            'rating_avg' => 4.80,
            'rating_count' => 6,
        ]);

        $player = User::create([
            'name' => 'Bima Player',
            'email' => 'player_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
            'rating_avg' => 4.50,
            'rating_count' => 3,
        ]);

        $futsal = Sport::query()->create(['name' => 'Futsal', 'is_active' => true, 'created_at' => now()]);
        $badminton = Sport::query()->create(['name' => 'Badminton', 'is_active' => true, 'created_at' => now()]);

        $futsalBeginner = SportSkillLevel::query()->create(['sport_id' => $futsal->id, 'name' => 'Beginner', 'level_order' => 1]);
        $futsalInter = SportSkillLevel::query()->create(['sport_id' => $futsal->id, 'name' => 'Intermediate', 'level_order' => 2]);
        $badmintonPro = SportSkillLevel::query()->create(['sport_id' => $badminton->id, 'name' => 'Advanced', 'level_order' => 3]);

        UserSportProfile::query()->create([
            'user_id' => $organizer->id,
            'sport_id' => $futsal->id,
            'skill_level_id' => $futsalInter->id,
            'is_favorite' => true,
        ]);

        UserSportProfile::query()->create([
            'user_id' => $player->id,
            'sport_id' => $futsal->id,
            'skill_level_id' => $futsalInter->id,
            'is_favorite' => true,
        ]);

        $venueBandung = Venue::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Arena Merdeka',
            'address' => 'Jl. Merdeka No. 1',
            'city' => 'Bandung',
            'validation_status' => 'APPROVED',
        ]);

        $venueJakarta = Venue::query()->create([
            'owner_id' => $owner->id,
            'name' => 'GOR Senayan',
            'address' => 'Jl. Asia Afrika No. 9',
            'city' => 'Jakarta',
            'validation_status' => 'APPROVED',
        ]);

        $futsalCourt = Court::query()->create([
            'venue_id' => $venueBandung->id,
            'sport_id' => $futsal->id,
            'name' => 'Lapangan Futsal 1',
            'open_time' => '08:00:00',
            'close_time' => '23:00:00',
            'hourly_rate' => 120000,
            'is_active' => true,
        ]);

        $badmintonCourt = Court::query()->create([
            'venue_id' => $venueJakarta->id,
            'sport_id' => $badminton->id,
            'name' => 'Court Badminton A',
            'open_time' => '08:00:00',
            'close_time' => '22:00:00',
            'hourly_rate' => 80000,
            'is_active' => true,
        ]);

        $tomorrow = Carbon::tomorrow();
        $nextWeek = Carbon::today()->addDays(5);

        $slot1 = TimeSlot::query()->create([
            'court_id' => $futsalCourt->id,
            'start_at' => $tomorrow->copy()->setTime(19, 0),
            'end_at' => $tomorrow->copy()->setTime(20, 0),
            'price' => 120000,
            'status' => 'BOOKED',
        ]);

        $booking1 = Booking::query()->create([
            'user_id' => $organizer->id,
            'court_id' => $futsalCourt->id,
            'slot_id' => $slot1->id,
            'booking_date' => $tomorrow->toDateString(),
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 1,
            'status' => 'PAID',
            'total_price' => 120000,
            'gross_amount' => 120000,
        ]);

        $futsalRoom = OpenRoom::query()->create([
            'booking_id' => $booking1->id,
            'title' => 'Futsal Santai Bandung',
            'description' => 'Main fun match bareng komunitas.',
            'type' => 'FUN',
            'quota' => 5,
            'fee_per_person' => 25000,
            'skill_target_id' => $futsalInter->id,
            'status' => 'OPEN',
        ]);

        RoomMember::query()->create([
            'room_id' => $futsalRoom->id,
            'user_id' => $organizer->id,
            'joined_at' => now(),
        ]);

        $slot2 = TimeSlot::query()->create([
            'court_id' => $badmintonCourt->id,
            'start_at' => $nextWeek->copy()->setTime(20, 0),
            'end_at' => $nextWeek->copy()->setTime(21, 0),
            'price' => 80000,
            'status' => 'BOOKED',
        ]);

        $booking2 = Booking::query()->create([
            'user_id' => $organizer->id,
            'court_id' => $badmintonCourt->id,
            'slot_id' => $slot2->id,
            'booking_date' => $nextWeek->toDateString(),
            'start_time' => '20:00:00',
            'end_time' => '21:00:00',
            'duration_hours' => 1,
            'status' => 'PAID',
            'total_price' => 80000,
            'gross_amount' => 80000,
        ]);

        $badmintonRoom = OpenRoom::query()->create([
            'booking_id' => $booking2->id,
            'title' => 'Turnamen Badminton Jakarta',
            'description' => 'Kompetisi ganda putra.',
            'type' => 'TOURNAMENT',
            'quota' => 4,
            'fee_per_person' => 45000,
            'skill_target_id' => $badmintonPro->id,
            'status' => 'OPEN',
        ]);

        RoomMember::query()->create([
            'room_id' => $badmintonRoom->id,
            'user_id' => $organizer->id,
            'joined_at' => now(),
        ]);

        return compact(
            'organizer',
            'player',
            'futsal',
            'badminton',
            'futsalBeginner',
            'futsalInter',
            'badmintonPro',
            'futsalRoom',
            'badmintonRoom',
            'tomorrow',
            'nextWeek'
        );
    }

    public function test_player_can_browse_and_filter_open_rooms_by_keyword_type_date_and_sort(): void
    {
        $fx = $this->createMatchmakingFixtures();
        $player = $fx['player'];

        // Keyword search
        $this->actingAs($player)
            ->get(route('rooms.index', ['q' => 'Merdeka']))
            ->assertOk()
            ->assertSee('Futsal Santai Bandung')
            ->assertDontSee('Turnamen Badminton Jakarta');

        // Filter by game type TOURNAMENT
        $this->actingAs($player)
            ->get(route('rooms.index', ['type' => 'TOURNAMENT']))
            ->assertOk()
            ->assertSee('Turnamen Badminton Jakarta')
            ->assertDontSee('Futsal Santai Bandung');

        // Filter by exact play date
        $this->actingAs($player)
            ->get(route('rooms.index', ['date' => $fx['tomorrow']->toDateString()]))
            ->assertOk()
            ->assertSee('Futsal Santai Bandung')
            ->assertDontSee('Turnamen Badminton Jakarta');

        // Sort by cheapest shows Rp 25.000 room before Rp 45.000 room
        $this->actingAs($player)
            ->get(route('rooms.index', ['sort' => 'cheapest']))
            ->assertOk()
            ->assertSeeInOrder(['Futsal Santai Bandung', 'Turnamen Badminton Jakarta']);
    }

    public function test_room_preview_includes_skill_check_and_player_profile_endpoint(): void
    {
        $fx = $this->createMatchmakingFixtures();
        $player = $fx['player'];
        $organizer = $fx['organizer'];
        $futsalRoom = $fx['futsalRoom'];

        Rating::query()->create([
            'room_id' => $futsalRoom->id,
            'rater_id' => $player->id,
            'ratee_id' => $organizer->id,
            'stars' => 5,
            'comment' => 'Mainnya sportif dan ramah!',
            'created_at' => now(),
        ]);

        // Preview room shows skill check compatibility + distribution + roster
        $this->actingAs($player)
            ->get(route('rooms.show', $futsalRoom))
            ->assertOk()
            ->assertSee('Cek Skill Pemain dalam Room')
            ->assertSee('Cocok dengan Target Skill')
            ->assertSee('Intermediate')
            ->assertSee('Ajukan Request Join');

        // Player Profile JSON (used by modal)
        $this->actingAs($player)
            ->getJson(route('players.show', $organizer))
            ->assertOk()
            ->assertJsonPath('name', 'Andi Organizer')
            ->assertJsonPath('sport_profiles.0.sport_name', 'Futsal')
            ->assertJsonPath('sport_profiles.0.skill_name', 'Intermediate')
            ->assertJsonPath('recent_ratings.0.comment', 'Mainnya sportif dan ramah!');

        // Player Profile HTML fallback page
        $this->actingAs($player)
            ->get(route('players.show', $organizer))
            ->assertOk()
            ->assertSee('Andi Organizer')
            ->assertSee('Mainnya sportif dan ramah!');
    }

    public function test_player_can_submit_and_cancel_join_request_and_notifies_organizer(): void
    {
        $fx = $this->createMatchmakingFixtures();
        $player = $fx['player'];
        $organizer = $fx['organizer'];
        $room = $fx['futsalRoom'];

        // 1. Submit Join Request
        $this->actingAs($player)
            ->post(route('rooms.join-requests.store', $room), [
                'message' => 'Halo, saya biasa main di posisi pivot.',
            ])
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('join_requests', [
            'room_id' => $room->id,
            'user_id' => $player->id,
            'status' => 'PENDING',
            'message' => 'Halo, saya biasa main di posisi pivot.',
        ]);

        // Organizer receives JOIN_REQUEST notification
        $this->assertDatabaseHas('notifications', [
            'user_id' => $organizer->id,
            'type' => 'JOIN_REQUEST',
            'ref_type' => 'open_room',
            'ref_id' => $room->id,
        ]);

        // Room preview shows PENDING state & Cancel button
        $this->actingAs($player)
            ->get(route('rooms.show', $room))
            ->assertOk()
            ->assertSee('Request Join Menunggu Konfirmasi')
            ->assertSee('Batalkan Request Join');

        // Requested scope lists this room
        $this->actingAs($player)
            ->get(route('rooms.index', ['scope' => 'requested']))
            ->assertOk()
            ->assertSee('Futsal Santai Bandung')
            ->assertSee('Menunggu Konfirmasi');

        // 2. Duplicate request does not create second row
        $this->actingAs($player)
            ->post(route('rooms.join-requests.store', $room), ['message' => 'Duplikat'])
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('info');

        $this->assertSame(1, JoinRequest::query()->where('room_id', $room->id)->where('user_id', $player->id)->count());

        // 3. Cancel pending join request
        $this->actingAs($player)
            ->delete(route('rooms.join-requests.destroy', $room))
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('join_requests', [
            'room_id' => $room->id,
            'user_id' => $player->id,
        ]);

        // 4. Player can request again after cancelling
        $this->actingAs($player)
            ->post(route('rooms.join-requests.store', $room), [
                'message' => 'Ajukan ulang ya!',
            ])
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('join_requests', [
            'room_id' => $room->id,
            'user_id' => $player->id,
            'status' => 'PENDING',
            'message' => 'Ajukan ulang ya!',
        ]);
    }

    public function test_organizer_cannot_request_own_room_and_full_or_rejected_requests_are_guarded(): void
    {
        $fx = $this->createMatchmakingFixtures();
        $organizer = $fx['organizer'];
        $player = $fx['player'];
        $room = $fx['futsalRoom'];

        // Organizer cannot request own room
        $this->actingAs($organizer)
            ->post(route('rooms.join-requests.store', $room))
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('error');

        // Rejected request cannot be cancelled or re-submitted
        JoinRequest::query()->create([
            'room_id' => $room->id,
            'user_id' => $player->id,
            'status' => 'REJECTED',
            'created_at' => now(),
            'responded_at' => now(),
        ]);

        $this->actingAs($player)
            ->delete(route('rooms.join-requests.destroy', $room))
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('error');

        $this->actingAs($player)
            ->post(route('rooms.join-requests.store', $room))
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('error');

        // Full room blocks new player
        $otherPlayer = User::create([
            'name' => 'Candra',
            'email' => 'candra_'.uniqid().'@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $room->update(['quota' => 1]);

        $this->actingAs($otherPlayer)
            ->post(route('rooms.join-requests.store', $room))
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('error');

        $this->assertSame(0, Notification::query()->where('user_id', $organizer->id)->count());
    }

    public function test_database_seeder_populates_rooms_chat_and_notifications_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $member = User::query()->where('email', 'member@sporthive.id')->first();
        $this->assertNotNull($member);

        $this->assertGreaterThanOrEqual(2, OpenRoom::query()->count());
        $this->assertGreaterThanOrEqual(2, ChatMessage::query()->count());
        $this->assertGreaterThanOrEqual(3, Notification::query()->where('user_id', $member->id)->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\OpenRoom;
use App\Models\Sport;
use App\Models\SportSkillLevel;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CrossRoleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_superadmin_to_venueowner_to_player_flow(): void
    {
        $serverKey = 'test-server-key';
        config(['midtrans.server_key' => $serverKey]);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'sa@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'SUPER_ADMIN',
            'is_active' => true,
        ]);

        $venueOwner = User::create([
            'name' => 'Venue Owner',
            'email' => 'vo@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'VENUE_OWNER',
            'is_active' => true,
        ]);

        $player = User::create([
            'name' => 'Player One',
            'email' => 'player1@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        // 1. SuperAdmin creates Sport & SkillLevel
        $this->actingAs($superAdmin)
            ->post(route('superadmin.sports.store'), ['name' => 'Badminton'])
            ->assertRedirect();

        $sport = Sport::where('name', 'Badminton')->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('superadmin.sports.skill-levels.store', $sport), [
                'name' => 'Beginner',
                'level_order' => 1,
            ])
            ->assertRedirect();

        $skill = SportSkillLevel::where('sport_id', $sport->id)->firstOrFail();

        // 2. VenueOwner creates Venue (starts PENDING)
        $this->actingAs($venueOwner)
            ->post(route('venueowner.venues.store'), [
                'name' => 'GOR Sejahtera',
                'city' => 'Bandung',
                'address' => 'Jl. Asia Afrika No. 1',
                'description' => 'GOR indoor bersih',
            ])
            ->assertRedirect();

        $venue = Venue::where('name', 'GOR Sejahtera')->firstOrFail();
        $this->assertSame('PENDING', $venue->validation_status);

        // VenueOwner creates Court
        $this->actingAs($venueOwner)
            ->post(route('venueowner.courts.store'), [
                'venue_id' => $venue->id,
                'sport_id' => $sport->id,
                'name' => 'Court 1',
                'open_time' => '08:00',
                'close_time' => '22:00',
                'hourly_rate' => 80000,
                'is_active' => true,
            ])
            ->assertRedirect();

        $court = Court::where('name', 'Court 1')->firstOrFail();

        // Before SuperAdmin approval, Court should NOT appear in public catalog
        $this->get(route('courts.index'))
            ->assertOk()
            ->assertDontSee('Court 1');

        // 3. SuperAdmin approves Venue -> Court now appears in public catalog
        $this->actingAs($superAdmin)
            ->patch(route('superadmin.venues.approve', $venue))
            ->assertRedirect();

        $this->assertSame('APPROVED', $venue->fresh()->validation_status);

        $this->get(route('courts.index'))
            ->assertOk()
            ->assertSee('Court 1')
            ->assertSee('GOR Sejahtera');

        // 4. VenueOwner creates a TimeSlot and toggles it OFF, and creates another AVAILABLE slot
        $tomorrow = Carbon::tomorrow();
        $offSlot = TimeSlot::create([
            'court_id' => $court->id,
            'start_at' => $tomorrow->copy()->setTime(10, 0, 0),
            'end_at' => $tomorrow->copy()->setTime(11, 0, 0),
            'price' => 80000,
            'status' => 'AVAILABLE',
        ]);

        $this->actingAs($venueOwner)
            ->patch(route('venueowner.slots.toggle-status', $offSlot))
            ->assertRedirect();

        $this->assertSame('OFF', $offSlot->fresh()->status);

        // 5. Player books 19:00-20:00 (AVAILABLE)
        $mockMidtrans = Mockery::mock(MidtransService::class);
        $mockMidtrans->shouldReceive('createSnapToken')->once()->andReturn('snap-e2e-token');
        $this->app->instance(MidtransService::class, $mockMidtrans);

        $this->actingAs($player)
            ->post(route('bookings.store'), [
                'court_id' => $court->id,
                'booking_date' => $tomorrow->toDateString(),
                'slots' => ['19:00'],
            ])
            ->assertRedirect();

        $booking = Booking::where('user_id', $player->id)->firstOrFail();
        $this->assertSame('PENDING', $booking->status);

        // 6. Midtrans webhook settles payment -> PAID
        $orderId = $booking->booking_code;
        $statusCode = '200';
        $grossAmount = (string) $booking->gross_amount;
        $sig = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $sig,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'trx-e2e-1',
        ])->assertOk();

        $booking->refresh();
        $this->assertSame('PAID', $booking->status);
        $this->assertNotEmpty($booking->e_ticket_code);

        // 7. Player opens OpenRoom from PAID booking
        $this->actingAs($player)
            ->post(route('rooms.store', $booking), [
                'title' => 'Badminton Bareng',
                'type' => 'FUN',
                'additional_players' => 3,
                'fee_per_person' => 20000,
                'skill_target_id' => $skill->id,
            ])
            ->assertRedirect();

        $room = OpenRoom::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(3, $room->getRemainingSlots());

        // 8. VenueOwner sees booking in operational list & checks in -> COMPLETED
        $this->actingAs($venueOwner)
            ->get(route('venueowner.bookings.index'))
            ->assertOk()
            ->assertSee($booking->e_ticket_code);

        $this->actingAs($venueOwner)
            ->patch(route('venueowner.bookings.check-in', $booking))
            ->assertRedirect();

        $this->assertSame('COMPLETED', $booking->fresh()->status);
    }

    public function test_bugfix_regressions_for_pricing_multihour_guard_eticket_and_navigation(): void
    {
        $venueOwner = User::create([
            'name' => 'Owner Dua',
            'email' => 'vo2@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'VENUE_OWNER',
            'is_active' => true,
        ]);

        $player = User::create([
            'name' => 'Player Dua',
            'email' => 'p2@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'is_active' => true,
        ]);

        $sport = Sport::create(['name' => 'Tennis', 'is_active' => true, 'created_at' => now()]);

        $pendingVenue = Venue::create([
            'owner_id' => $venueOwner->id,
            'name' => 'Pending Arena',
            'city' => 'Jakarta',
            'address' => 'Jl. Sudirman',
            'validation_status' => 'PENDING',
        ]);

        $pendingCourt = Court::create([
            'venue_id' => $pendingVenue->id,
            'sport_id' => $sport->id,
            'name' => 'Court Pending',
            'open_time' => '08:00',
            'close_time' => '22:00',
            'hourly_rate' => 80000,
            'is_active' => true,
        ]);

        // 1. CourtCatalogController@show blocks PENDING venue for Player, allows Owner
        $this->actingAs($player)
            ->get(route('courts.show', $pendingCourt))
            ->assertNotFound();

        $this->actingAs($venueOwner)
            ->get(route('courts.show', $pendingCourt))
            ->assertOk();

        // Approve venue for remaining tests
        $pendingVenue->update(['validation_status' => 'APPROVED']);
        $tomorrow = Carbon::tomorrow();

        // 2. Multi-hour booking blocked if second hour is OFF in time_slots
        TimeSlot::create([
            'court_id' => $pendingCourt->id,
            'start_at' => $tomorrow->copy()->setTime(10, 0, 0),
            'end_at' => $tomorrow->copy()->setTime(11, 0, 0),
            'price' => 80000,
            'status' => 'AVAILABLE',
        ]);
        TimeSlot::create([
            'court_id' => $pendingCourt->id,
            'start_at' => $tomorrow->copy()->setTime(11, 0, 0),
            'end_at' => $tomorrow->copy()->setTime(12, 0, 0),
            'price' => 80000,
            'status' => 'OFF',
        ]);

        $this->actingAs($player)
            ->post(route('bookings.store'), [
                'court_id' => $pendingCourt->id,
                'booking_date' => $tomorrow->toDateString(),
                'slots' => ['10:00', '11:00'],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, Booking::where('user_id', $player->id)->count());

        // 3. Dynamic TimeSlot pricing: 18:00 custom 150000 + 19:00 default 80000 = 230000
        TimeSlot::create([
            'court_id' => $pendingCourt->id,
            'start_at' => $tomorrow->copy()->setTime(18, 0, 0),
            'end_at' => $tomorrow->copy()->setTime(19, 0, 0),
            'price' => 150000,
            'status' => 'AVAILABLE',
        ]);

        $mockMidtrans = Mockery::mock(MidtransService::class);
        $mockMidtrans->shouldReceive('createSnapToken')->once()->andReturn('snap-dyn-token');
        $this->app->instance(MidtransService::class, $mockMidtrans);

        $this->actingAs($player)
            ->post(route('bookings.store'), [
                'court_id' => $pendingCourt->id,
                'booking_date' => $tomorrow->toDateString(),
                'slots' => ['18:00', '19:00'],
            ])
            ->assertRedirect();

        $booking = Booking::where('user_id', $player->id)->firstOrFail();
        $this->assertSame(230000, (int) $booking->gross_amount);
        $this->assertEquals(230000.0, (float) $booking->total_price);

        // 4. bookings/show renders safely even when start_time/end_time are null (fallback to slot)
        $booking->update(['start_time' => null, 'end_time' => null]);
        $this->actingAs($player)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('18:00 - 19:00');

        // 5. Welcome & Dashboard navigation links
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('courts.index'));

        $this->actingAs($player)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('courts.index'))
            ->assertSee(route('bookings.index'))
            ->assertSee(route('rooms.index'));
    }
}

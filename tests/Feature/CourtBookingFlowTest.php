<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CourtBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected Venue $venue;
    protected Court $court;
    protected Sport $sport;
    protected string $serverKey = 'mock-midtrans-server-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => $this->serverKey]);

        $this->customer = User::create([
            'name' => 'Dimas Maulana',
            'email' => 'dimas@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'PLAYER',
            'phone' => '081298765432',
            'is_active' => true,
        ]);

        $owner = User::create([
            'name' => 'Owner Venue',
            'email' => 'owner@example.com',
            'password_hash' => bcrypt('password123'),
            'role' => 'VENUE_OWNER',
            'is_active' => true,
        ]);

        $this->venue = Venue::create([
            'owner_id' => $owner->id,
            'name' => 'Champion Sport Hub',
            'address' => 'Jl. Sudirman No. 10',
            'city' => 'Jakarta Selatan',
            'validation_status' => 'APPROVED',
        ]);

        $this->sport = Sport::create([
            'name' => 'Badminton',
            'is_active' => true,
        ]);

        $this->court = Court::create([
            'venue_id' => $this->venue->id,
            'sport_id' => $this->sport->id,
            'name' => 'Lapangan Badminton A',
            'price_per_hour' => 100000,
            'hourly_rate' => 100000,
            'open_time' => '08:00:00',
            'close_time' => '22:00:00',
            'is_active' => true,
        ]);
    }

    public function test_user_can_view_active_courts_and_filter_by_sport(): void
    {
        $response = $this->get(route('courts.index', ['sport_id' => $this->sport->id]));

        $response->assertStatus(200);
        $response->assertSee('Lapangan Badminton A');
        $response->assertSee('Champion Sport Hub');
    }

    public function test_user_can_view_court_details_and_slot_availability_for_date(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        $response = $this->get(route('courts.show', [
            'court' => $this->court->id,
            'date' => $targetDate,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Lapangan Badminton A');
        $response->assertSee('08:00 - 09:00');
        $response->assertSee('21:00 - 22:00');
    }

    public function test_creating_a_booking_locks_slot_and_generates_snap_token(): void
    {
        $midtransMock = Mockery::mock(MidtransService::class);
        $midtransMock->shouldReceive('createSnapToken')
            ->andReturn('mock-snap-token-xyz-123');
        $this->app->instance(MidtransService::class, $midtransMock);

        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        $response = $this->actingAs($this->customer)->post(route('bookings.store'), [
            'court_id' => $this->court->id,
            'booking_date' => $targetDate,
            'slots' => ['09:00', '10:00'],
        ]);

        $booking = Booking::first();
        $this->assertNotNull($booking);
        $this->assertTrue($booking->isPendingPayment());
        $this->assertEquals(200000, (int) $booking->total_price);
        $this->assertEquals('mock-snap-token-xyz-123', $booking->snap_token);
        $this->assertEquals('09:00:00', $booking->start_time);
        $this->assertEquals('11:00:00', $booking->end_time);
        $this->assertEquals(2, $booking->duration_hours);
        $this->assertNotNull($booking->expires_at);

        $response->assertRedirect(route('bookings.checkout', ['booking' => $booking->booking_code]));
    }

    public function test_attempting_to_book_already_locked_or_confirmed_slot_fails(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        // Create an existing slot and confirmed booking from 14:00 to 16:00
        $slot = \App\Models\TimeSlot::create([
            'court_id' => $this->court->id,
            'start_at' => Carbon::parse($targetDate)->setHour(14)->setMinute(0),
            'end_at' => Carbon::parse($targetDate)->setHour(16)->setMinute(0),
            'price' => 200000,
            'status' => 'BOOKED',
        ]);

        Booking::create([
            'order_number' => 'SH-EXISTING-001',
            'booking_code' => 'BK-EXISTING-001',
            'user_id' => $this->customer->id,
            'court_id' => $this->court->id,
            'slot_id' => $slot->id,
            'booking_date' => $targetDate,
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'duration_hours' => 2,
            'total_price' => 200000,
            'gross_amount' => 200000,
            'status' => 'PAID',
            'expires_at' => Carbon::now()->addHour(),
        ]);

        // Attempting to book 15:00 - 17:00 (overlapping 15:00 slot)
        $response = $this->actingAs($this->customer)->post(route('bookings.store'), [
            'court_id' => $this->court->id,
            'booking_date' => $targetDate,
            'slots' => ['15:00', '16:00'],
        ]);

        $response->assertSessionHas('error');
    }

    public function test_midtrans_settlement_webhook_confirms_booking(): void
    {
        $slot = \App\Models\TimeSlot::create([
            'court_id' => $this->court->id,
            'start_at' => Carbon::tomorrow()->setHour(18)->setMinute(0),
            'end_at' => Carbon::tomorrow()->setHour(20)->setMinute(0),
            'price' => 200000,
            'status' => 'HELD',
        ]);

        $booking = Booking::create([
            'order_number' => 'SH-WEBHOOK-001',
            'booking_code' => 'BK-WEBHOOK-001',
            'user_id' => $this->customer->id,
            'court_id' => $this->court->id,
            'slot_id' => $slot->id,
            'booking_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 2,
            'total_price' => 200000,
            'gross_amount' => 200000,
            'status' => 'PENDING',
            'expires_at' => Carbon::now()->addMinutes(15),
        ]);

        $orderId = 'BK-WEBHOOK-001';
        $statusCode = '200';
        $grossAmount = '200000';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'settlement_time' => Carbon::now()->toDateTimeString(),
        ];

        $response = $this->postJson(route('midtrans.webhook'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok']);

        $booking->refresh();
        $this->assertTrue($booking->isConfirmed());
        $this->assertEquals('qris', $booking->payment_type);
        $this->assertNotNull($booking->paid_at);
    }

    public function test_running_expire_unpaid_command_releases_expired_slots(): void
    {
        $slot = \App\Models\TimeSlot::create([
            'court_id' => $this->court->id,
            'start_at' => Carbon::tomorrow()->setHour(10)->setMinute(0),
            'end_at' => Carbon::tomorrow()->setHour(11)->setMinute(0),
            'price' => 100000,
            'status' => 'HELD',
        ]);

        $expiredBooking = Booking::create([
            'order_number' => 'SH-EXPIRE-001',
            'booking_code' => 'BK-EXPIRE-001',
            'user_id' => $this->customer->id,
            'court_id' => $this->court->id,
            'slot_id' => $slot->id,
            'booking_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_hours' => 1,
            'total_price' => 100000,
            'gross_amount' => 100000,
            'status' => 'PENDING',
            'expires_at' => Carbon::now()->subMinutes(5), // expired 5 mins ago
        ]);

        $this->artisan('bookings:expire-unpaid')
            ->assertSuccessful();

        $expiredBooking->refresh();
        $this->assertTrue($expiredBooking->isExpired());
    }
}

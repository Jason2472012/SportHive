<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Sport;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Venue $venue;
    protected Court $court;
    protected TimeSlot $slot;
    protected Booking $booking;
    protected string $serverKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->serverKey = 'test-server-key-12345';
        config(['midtrans.server_key' => $this->serverKey]);

        $this->user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password_hash' => bcrypt('password'),
            'role' => 'PLAYER',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $owner = User::create([
            'name' => 'Owner Arena',
            'email' => 'owner.arena@example.com',
            'password_hash' => bcrypt('password'),
            'role' => 'VENUE_OWNER',
            'is_active' => true,
        ]);

        $sport = Sport::create([
            'name' => 'Futsal',
            'icon_url' => 'futsal.png',
            'is_active' => true,
        ]);

        $this->venue = Venue::create([
            'owner_id' => $owner->id,
            'name' => 'Arena Sport Futsal',
            'city' => 'Bandung',
            'address' => 'Jl. Riau No. 12',
            'validation_status' => 'APPROVED',
        ]);

        $this->court = Court::create([
            'venue_id' => $this->venue->id,
            'sport_id' => $sport->id,
            'name' => 'Lapangan 1 Futsal',
            'is_active' => true,
        ]);

        $this->slot = TimeSlot::create([
            'court_id' => $this->court->id,
            'start_at' => Carbon::tomorrow()->setHour(14)->setMinute(0),
            'end_at' => Carbon::tomorrow()->setHour(15)->setMinute(0),
            'price' => 150000,
            'status' => 'AVAILABLE',
        ]);

        $this->booking = Booking::create([
            'order_number' => 'SH-TEST-001',
            'user_id' => $this->user->id,
            'slot_id' => $this->slot->id,
            'status' => 'PENDING',
            'total_price' => 150000,
            'gross_amount' => 150000,
        ]);
    }

    public function test_valid_signature_with_settlement_status_updates_order_to_paid(): void
    {
        $orderId = 'SH-TEST-001';
        $statusCode = '200';
        $grossAmount = '150000';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-trx-999',
        ];

        $response = $this->postJson('/api/midtrans/webhook', $payload);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok']);

        $this->booking->refresh();
        $this->assertEquals('PAID', $this->booking->status);
        $this->assertEquals('qris', $this->booking->payment_type);
        $this->assertEquals('midtrans-trx-999', $this->booking->payment_ref);
        $this->assertNotNull($this->booking->paid_at);
        $this->assertNotNull($this->booking->e_ticket_code);

        $this->slot->refresh();
        $this->assertEquals('BOOKED', $this->slot->status);
    }

    public function test_invalid_signature_returns_403_and_leaves_order_unchanged(): void
    {
        $payload = [
            'order_id' => 'SH-TEST-001',
            'status_code' => '200',
            'gross_amount' => '150000',
            'signature_key' => 'invalid-signature-hash-string',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
        ];

        $response = $this->postJson('/api/midtrans/webhook', $payload);

        $response->assertStatus(403);
        $response->assertJson(['status' => 'error']);

        $this->booking->refresh();
        $this->assertEquals('PENDING', $this->booking->status);
        $this->assertNull($this->booking->paid_at);
    }

    public function test_expire_status_updates_order_to_expired(): void
    {
        $orderId = 'SH-TEST-001';
        $statusCode = '200';
        $grossAmount = '150000';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'expire',
            'payment_type' => 'echannel',
        ];

        $response = $this->postJson('/api/midtrans/webhook', $payload);

        $response->assertStatus(200);

        $this->booking->refresh();
        $this->assertEquals('EXPIRED', $this->booking->status);
    }

    public function test_cancel_status_updates_order_to_cancelled(): void
    {
        $orderId = 'SH-TEST-001';
        $statusCode = '200';
        $grossAmount = '150000';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'cancel',
            'payment_type' => 'gopay',
        ];

        $response = $this->postJson('/api/midtrans/webhook', $payload);

        $response->assertStatus(200);

        $this->booking->refresh();
        $this->assertEquals('CANCELLED', $this->booking->status);
    }

    public function test_idempotency_prevents_duplicate_processing_when_already_paid(): void
    {
        $this->booking->update([
            'status' => 'PAID',
            'payment_type' => 'qris',
            'paid_at' => Carbon::now()->subMinute(),
            'e_ticket_code' => 'SH-EXISTING-123',
        ]);

        $orderId = 'SH-TEST-001';
        $statusCode = '200';
        $grossAmount = '150000';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
        ];

        $response = $this->postJson('/api/midtrans/webhook', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'ok',
            'message' => 'Order already processed',
        ]);

        $this->booking->refresh();
        $this->assertEquals('SH-EXISTING-123', $this->booking->e_ticket_code);
    }
}

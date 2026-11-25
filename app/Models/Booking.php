<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'order_number',
        'user_id',
        'court_id',
        'slot_id',
        'booking_date',
        'start_time',
        'end_time',
        'duration_hours',
        'status',
        'total_price',
        'gross_amount',
        'snap_token',
        'payment_ref',
        'payment_type',
        'e_ticket_code',
        'paid_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'duration_hours' => 'integer',
            'total_price' => 'decimal:2',
            'gross_amount' => 'integer',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (empty($booking->booking_code)) {
                $booking->booking_code = 'SH-' . strtoupper(uniqid());
            }
            if (empty($booking->order_number)) {
                $booking->order_number = $booking->booking_code;
            }
            if (empty($booking->gross_amount) && ! empty($booking->total_price)) {
                $booking->gross_amount = (int) round((float) $booking->total_price);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class, 'court_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class, 'slot_id');
    }

    public function openRoom(): HasOne
    {
        return $this->hasOne(OpenRoom::class, 'booking_id');
    }

    public function canOpenRoom(): bool
    {
        return in_array(strtoupper($this->status), ['PAID', 'CONFIRMED']) && ! $this->openRoom()->exists();
    }

    public function isPendingPayment(): bool
    {
        $status = strtolower($this->status);
        return in_array($status, ['pending', 'pending_payment']);
    }

    public function isConfirmed(): bool
    {
        $status = strtolower($this->status);
        return in_array($status, ['paid', 'confirmed', 'completed']);
    }

    public function isExpired(): bool
    {
        $status = strtolower($this->status);
        if ($status === 'expired') {
            return true;
        }

        if ($this->isPendingPayment() && $this->expires_at && $this->expires_at->isPast()) {
            return true;
        }

        return false;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
        'ref_type',
        'ref_id',
        'read_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function sendNotification(
        int $userId,
        string $type,
        string $title,
        string $body,
        ?string $refType = null,
        ?int $refId = null
    ): self {
        return self::query()->create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'created_at' => now(),
        ]);
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'JOIN_REQUEST' => 'Permintaan Gabung',
            'JOIN_STATUS' => 'Status Request',
            'NEW_CHAT' => 'Pesan Chat Baru',
            'SCHEDULE_REMINDER' => 'Pengingat Jadwal',
            'BOOKING' => 'Pemesanan',
            default => 'Sistem',
        };
    }

    public function resolveTargetUrl(): string
    {
        if (! $this->ref_id) {
            return route('notifications.index');
        }

        return match ($this->ref_type) {
            'room_chat' => OpenRoom::query()->whereKey($this->ref_id)->exists()
                ? route('rooms.chat.show', $this->ref_id)
                : route('rooms.index'),
            'open_room' => OpenRoom::query()->whereKey($this->ref_id)->exists()
                ? route('rooms.show', $this->ref_id)
                : route('rooms.index'),
            'booking' => Booking::query()->whereKey($this->ref_id)->exists()
                ? route('bookings.show', $this->ref_id)
                : route('bookings.index'),
            default => route('notifications.index'),
        };
    }
}

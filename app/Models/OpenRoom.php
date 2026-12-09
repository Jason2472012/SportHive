<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OpenRoom extends Model
{
    protected $table = 'open_rooms';

    protected $fillable = [
        'booking_id',
        'title',
        'description',
        'type',
        'quota',
        'fee_per_person',
        'skill_target_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'fee_per_person' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function skillTarget(): BelongsTo
    {
        return $this->belongsTo(SportSkillLevel::class, 'skill_target_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(RoomMember::class, 'room_id');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class, 'room_id');
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'room_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'room_id');
    }

    public function getRemainingSlots(): int
    {
        if (array_key_exists('members_count', $this->attributes)) {
            $memberCount = (int) $this->attributes['members_count'];
        } elseif ($this->relationLoaded('members')) {
            $memberCount = $this->members->count();
        } else {
            $memberCount = $this->members()->count();
        }

        return max(0, (int) $this->quota - $memberCount);
    }

    public function isFull(): bool
    {
        return $this->getRemainingSlots() <= 0;
    }

    public function isOrganizer(User|int|null $user): bool
    {
        if ($user === null) {
            return false;
        }

        $userId = $user instanceof User ? (int) $user->id : (int) $user;
        $booking = $this->relationLoaded('booking') ? $this->booking : $this->booking()->first();

        return $booking !== null && (int) $booking->user_id === $userId;
    }

    public function hasMember(User|int|null $user): bool
    {
        if ($user === null) {
            return false;
        }

        $userId = $user instanceof User ? (int) $user->id : (int) $user;

        if ($this->relationLoaded('members')) {
            return $this->members->contains(fn (RoomMember $member) => (int) $member->user_id === $userId);
        }

        return $this->members()->where('user_id', $userId)->exists();
    }

    public function canAccessChat(User|int|null $user): bool
    {
        return $this->isOrganizer($user) || $this->hasMember($user);
    }

    public function getPlayStartAt(): ?Carbon
    {
        $booking = $this->relationLoaded('booking') ? $this->booking : $this->booking()->with('slot')->first();

        if (! $booking) {
            return null;
        }

        if ($booking->booking_date) {
            $dateStr = $booking->booking_date->toDateString();
            $timeStr = $booking->start_time ? substr((string) $booking->start_time, 0, 8) : '00:00:00';

            return Carbon::parse($dateStr.' '.$timeStr);
        }

        if ($booking->slot && $booking->slot->start_at) {
            return Carbon::parse($booking->slot->start_at);
        }

        return null;
    }

    public function getPlayEndAt(): ?Carbon
    {
        $booking = $this->relationLoaded('booking') ? $this->booking : $this->booking()->with('slot')->first();

        if (! $booking) {
            return null;
        }

        if ($booking->booking_date && $booking->end_time) {
            return Carbon::parse($booking->booking_date->toDateString().' '.substr((string) $booking->end_time, 0, 8));
        }

        if ($booking->slot && $booking->slot->end_at) {
            return Carbon::parse($booking->slot->end_at);
        }

        return null;
    }

    public function isUpcoming(): bool
    {
        $startAt = $this->getPlayStartAt();

        if ($startAt !== null) {
            return $startAt->isFuture();
        }

        $booking = $this->relationLoaded('booking') ? $this->booking : $this->booking()->first();

        if ($booking?->booking_date) {
            return $booking->booking_date->endOfDay()->isFuture();
        }

        return false;
    }
}

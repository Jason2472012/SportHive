@extends('layouts.template-home')

@section('title', 'Jelajahi Open Room · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container">
        <div class="section-heading" style="margin-bottom: 24px;">
            <div>
                <p class="eyebrow">Matchmaking Komunitas</p>
                <h2>Jelajahi Open Room Aktif</h2>
                <p class="muted">Temukan sesi bermain yang masih mencari pemain tambahan di dekatmu.</p>
            </div>
            <a href="{{ route('bookings.index') }}" class="button button-outline">Pemesanan Saya</a>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="padding: 20px 24px; margin-bottom: 32px; border-radius: 16px;">
            <form action="{{ route('rooms.index') }}" method="GET" style="display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end;">
                <div style="flex: 1; min-width: 180px;">
                    <label for="sport_id" style="display: block; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Cabang Olahraga</label>
                    <select id="sport_id" name="sport_id" style="width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; font: inherit; background: white;">
                        <option value="">Semua Olahraga</option>
                        @foreach($sports as $sport)
                            <option value="{{ $sport->id }}" {{ (string) $selectedSportId === (string) $sport->id ? 'selected' : '' }}>
                                {{ $sport->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="flex: 1; min-width: 180px;">
                    <label for="city" style="display: block; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Kota / Lokasi</label>
                    <input id="city" type="text" name="city" value="{{ $selectedCity }}" placeholder="Contoh: Bandung, Jakarta..." style="width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; font: inherit;">
                </div>

                <div style="flex: 1; min-width: 180px;">
                    <label for="skill_target_id" style="display: block; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Target Skill Level</label>
                    <select id="skill_target_id" name="skill_target_id" style="width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; font: inherit; background: white;">
                        <option value="">Semua Level</option>
                        @foreach($skillLevels as $level)
                            <option value="{{ $level->id }}" {{ (string) $selectedSkillTargetId === (string) $level->id ? 'selected' : '' }}>
                                {{ $level->sport->name ?? 'Sport' }} — {{ $level->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <button type="submit" class="button" style="min-height: 44px; padding: 10px 24px;">Filter Room</button>
                    @if($selectedSportId || $selectedCity || $selectedSkillTargetId)
                        <a href="{{ route('rooms.index') }}" class="button button-outline" style="min-height: 44px; margin-left: 8px;">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Grid Open Room -->
        <div class="card-grid">
            @forelse($rooms as $room)
                @php
                    $booking = $room->booking;
                    $court = $booking?->court ?? $booking?->slot?->court;
                    $venue = $court?->venue;
                    $sport = $court?->sport;
                    $remaining = $room->getRemainingSlots();
                    $playDate = $booking?->booking_date
                        ? $booking->booking_date->format('d M Y')
                        : ($booking?->slot?->start_at ? $booking->slot->start_at->format('d M Y') : '-');
                    $playTime = ($booking?->start_time && $booking?->end_time)
                        ? substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5)
                        : ($booking?->slot?->start_at ? $booking->slot->start_at->format('H:i') . ' - ' . $booking->slot->end_at->format('H:i') : '-');
                @endphp
                <article class="card">
                    <div class="card-body">
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <span class="tag">{{ $sport->name ?? 'Olahraga' }}</span>
                            <span class="tag {{ $room->type === 'TOURNAMENT' ? 'tag-warn' : '' }}">
                                {{ $room->type === 'TOURNAMENT' ? 'Tournament' : 'Fun Match' }}
                            </span>
                            <span class="tag tag-warn">
                                {{ $room->skillTarget->name ?? 'Semua Level' }}
                            </span>
                        </div>

                        <h3 style="font-size: 1.15rem; font-weight: 700; margin: 6px 0 4px;">{{ $room->title ?? 'Open Room' }}</h3>
                        <p class="meta" style="color: var(--muted); font-size: 0.85rem; margin: 0 0 4px;">
                            <strong>{{ $venue->name ?? 'Venue' }}</strong> · {{ $venue->city ?? '-' }}
                        </p>
                        <p class="meta" style="color: var(--muted); font-size: 0.83rem; margin: 0 0 8px;">
                            {{ $playDate }} · {{ $playTime }} WIB
                        </p>
                        <p class="meta" style="font-size: 0.85rem; font-weight: 600; color: var(--primary); margin: 0 0 12px;">
                            Sisa {{ $remaining }} slot tersedia ({{ $room->members_count ?? $room->members()->count() }}/{{ $room->quota }} pemain)
                        </p>

                        <div class="card-row">
                            <span class="price">
                                @if((float) $room->fee_per_person > 0)
                                    Rp {{ number_format($room->fee_per_person, 0, ',', '.') }} <small>/ orang</small>
                                @else
                                    Gratis <small>/ patungan</small>
                                @endif
                            </span>
                            <a class="button" href="{{ route('rooms.show', $room) }}">Lihat Room</a>
                        </div>
                    </div>
                </article>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; background: white; border-radius: 18px; border: 1px solid var(--border);">
                    <h3>Belum ada Open Room aktif yang sesuai</h3>
                    <p class="muted">Coba ubah filter pencarian Anda, atau pesan lapangan dan buka Open Room Anda sendiri.</p>
                    <a href="{{ route('courts.index') }}" class="button" style="margin-top: 10px;">Cari Lapangan</a>
                </div>
            @endforelse
        </div>

        <div style="margin-top: 32px;">
            {{ $rooms->links() }}
        </div>
    </div>
</section>
@endsection

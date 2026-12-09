@extends('layouts.template-home')

@section('title', 'Jelajahi Open Room · ' . config('app.name', 'SportHive'))

@push('styles')
<style>
    .room-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .room-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border: 1px solid var(--border);
        border-radius: 999px;
        background: white;
        color: var(--ink);
        font-size: 0.88rem;
        font-weight: 700;
        transition: all 0.2s;
    }

    .room-tab:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .room-tab.is-active {
        border-color: var(--primary);
        background: var(--primary);
        color: white;
    }

    .room-tab-badge {
        display: inline-flex;
        min-width: 22px;
        height: 22px;
        align-items: center;
        justify-content: center;
        padding: 0 6px;
        border-radius: 999px;
        background: var(--soft);
        color: var(--primary-dark);
        font-size: 0.74rem;
        font-weight: 800;
    }

    .room-tab.is-active .room-tab-badge {
        background: rgb(255 255 255 / 20%);
        color: white;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        align-items: end;
    }

    .filter-field label {
        display: block;
        margin-bottom: 6px;
        color: var(--muted);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .filter-field input,
    .filter-field select {
        width: 100%;
        min-height: 44px;
        padding: 8px 12px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: white;
        color: var(--ink);
        font: inherit;
        font-size: 0.9rem;
    }

    .filter-actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .slot-bar {
        width: 100%;
        height: 7px;
        overflow: hidden;
        border-radius: 999px;
        background: var(--soft);
        margin: 6px 0 12px;
    }

    .slot-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: var(--primary);
    }

    .tag-info {
        background: #dbeafe;
        color: #1e40af;
    }

    .tag-danger {
        background: #fee2e2;
        color: #991b1b;
    }

    .card-actions {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }

    @media (max-width: 960px) {
        .filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .filter-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container">
        <div class="section-heading" style="margin-bottom: 20px;">
            <div>
                <p class="eyebrow">Matchmaking Komunitas</p>
                <h2>Jelajahi Open Room Aktif</h2>
                <p class="muted">Temukan sesi bermain yang masih mencari pemain tambahan, cek kecocokan skill, dan ajukan request join.</p>
            </div>
            <a href="{{ route('bookings.index') }}" class="button button-outline">Pemesanan Saya</a>
        </div>

        <!-- Scope Tabs -->
        <div class="room-tabs" role="tablist" aria-label="Kategori daftar Open Room">
            <a href="{{ route('rooms.index', ['scope' => 'available']) }}"
               class="room-tab {{ $selectedScope === 'available' ? 'is-active' : '' }}">
                Open Room Tersedia
            </a>
            <a href="{{ route('rooms.index', ['scope' => 'joined']) }}"
               class="room-tab {{ $selectedScope === 'joined' ? 'is-active' : '' }}">
                Room Saya / Diikuti
                <span class="room-tab-badge">{{ $joinedCount }}</span>
            </a>
            <a href="{{ route('rooms.index', ['scope' => 'requested']) }}"
               class="room-tab {{ $selectedScope === 'requested' ? 'is-active' : '' }}">
                Request Join Saya
                <span class="room-tab-badge">{{ $requestedCount }}</span>
            </a>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="padding: 20px 24px; margin-bottom: 28px; border-radius: 16px;">
            <form action="{{ route('rooms.index') }}" method="GET" class="filter-grid">
                <input type="hidden" name="scope" value="{{ $selectedScope }}">

                <div class="filter-field">
                    <label for="q">Kata Kunci</label>
                    <input id="q" type="text" name="q" value="{{ $selectedSearch }}" placeholder="Judul room, venue, lapangan...">
                </div>

                <div class="filter-field">
                    <label for="sport_id">Cabang Olahraga</label>
                    <select id="sport_id" name="sport_id">
                        <option value="">Semua Olahraga</option>
                        @foreach($sports as $sport)
                            <option value="{{ $sport->id }}" {{ (string) $selectedSportId === (string) $sport->id ? 'selected' : '' }}>
                                {{ $sport->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="city">Kota / Lokasi</label>
                    <input id="city" type="text" name="city" list="city-suggestions" value="{{ $selectedCity }}" placeholder="Contoh: Bandung, Jakarta...">
                    <datalist id="city-suggestions">
                        @foreach($cities as $cityOption)
                            <option value="{{ $cityOption }}">
                        @endforeach
                    </datalist>
                </div>

                <div class="filter-field">
                    <label for="skill_target_id">Target Skill Level</label>
                    <select id="skill_target_id" name="skill_target_id">
                        <option value="">Semua Level</option>
                        @foreach($skillLevels as $level)
                            <option value="{{ $level->id }}"
                                    data-sport-id="{{ $level->sport_id }}"
                                    {{ (string) $selectedSkillTargetId === (string) $level->id ? 'selected' : '' }}>
                                {{ $level->sport->name ?? 'Sport' }} — {{ $level->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="type">Tipe Permainan</label>
                    <select id="type" name="type">
                        <option value="">Semua Tipe</option>
                        <option value="FUN" {{ $selectedType === 'FUN' ? 'selected' : '' }}>Fun Match</option>
                        <option value="TOURNAMENT" {{ $selectedType === 'TOURNAMENT' ? 'selected' : '' }}>Tournament</option>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="date">Tanggal Main</label>
                    <input id="date" type="date" name="date" value="{{ $selectedDate }}">
                </div>

                <div class="filter-field">
                    <label for="sort">Urutkan</label>
                    <select id="sort" name="sort">
                        <option value="latest" {{ $selectedSort === 'latest' ? 'selected' : '' }}>Terbaru Dibuat</option>
                        <option value="nearest" {{ $selectedSort === 'nearest' ? 'selected' : '' }}>Jadwal Terdekat</option>
                        <option value="cheapest" {{ $selectedSort === 'cheapest' ? 'selected' : '' }}>Patungan Termurah</option>
                        <option value="most_slots" {{ $selectedSort === 'most_slots' ? 'selected' : '' }}>Sisa Slot Terbanyak</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="button" style="flex: 1; min-height: 44px; padding: 10px 18px;">Filter Room</button>
                    @if($selectedSearch || $selectedSportId || $selectedCity || $selectedSkillTargetId || $selectedType || $selectedDate || $selectedSort !== 'latest')
                        <a href="{{ route('rooms.index', ['scope' => $selectedScope]) }}" class="button button-outline" style="min-height: 44px; padding: 10px 14px;">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        @php
            $currentUserId = (int) auth()->id();
        @endphp

        <!-- Grid Open Room -->
        <div class="card-grid">
            @forelse($rooms as $room)
                @php
                    $booking = $room->booking;
                    $court = $booking?->court ?? $booking?->slot?->court;
                    $venue = $court?->venue;
                    $sport = $court?->sport;
                    $memberCount = (int) ($room->members_count ?? $room->members()->count());
                    $remaining = $room->getRemainingSlots();
                    $fillPercent = $room->quota > 0 ? min(100, (int) round(($memberCount / $room->quota) * 100)) : 0;

                    $playDate = $booking?->booking_date
                        ? $booking->booking_date->format('d M Y')
                        : ($booking?->slot?->start_at ? $booking->slot->start_at->format('d M Y') : '-');
                    $playTime = ($booking?->start_time && $booking?->end_time)
                        ? substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5)
                        : ($booking?->slot?->start_at ? $booking->slot->start_at->format('H:i') . ' - ' . $booking->slot->end_at->format('H:i') : '-');

                    $isOrganizerCard = (int) $booking?->user_id === $currentUserId;
                    $isMemberCard = in_array((int) $room->id, $userJoinedRoomIds, true);
                    $canChatCard = $isOrganizerCard || $isMemberCard;
                    $joinReqCard = $userJoinRequestsByRoom->get($room->id);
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

                            @if($isOrganizerCard)
                                <span class="tag tag-info">Organizer</span>
                            @elseif($isMemberCard)
                                <span class="tag">Sudah Bergabung</span>
                            @elseif($joinReqCard?->status === 'PENDING')
                                <span class="tag tag-info">Menunggu Konfirmasi</span>
                            @elseif($joinReqCard?->status === 'REJECTED')
                                <span class="tag tag-danger">Request Ditolak</span>
                            @endif
                        </div>

                        <h3 style="font-size: 1.15rem; font-weight: 700; margin: 6px 0 4px;">{{ $room->title ?? 'Open Room' }}</h3>
                        <p class="meta" style="color: var(--muted); font-size: 0.84rem; margin: 0;">
                            Organizer: <strong>{{ $booking?->user?->name ?? 'Organizer' }}</strong>
                        </p>
                        <p class="meta" style="color: var(--muted); font-size: 0.85rem; margin: 0;">
                            <strong>{{ $venue->name ?? 'Venue' }}</strong> · {{ $venue->city ?? '-' }}
                        </p>
                        <p class="meta" style="color: var(--muted); font-size: 0.83rem; margin: 0 0 6px;">
                            {{ $playDate }} · {{ $playTime }} WIB
                        </p>

                        <div>
                            <p class="meta" style="font-size: 0.84rem; font-weight: 600; color: var(--primary); margin: 0;">
                                @if($remaining > 0)
                                    Sisa {{ $remaining }} slot tersedia ({{ $memberCount }}/{{ $room->quota }} pemain)
                                @else
                                    Slot penuh ({{ $memberCount }}/{{ $room->quota }} pemain)
                                @endif
                            </p>
                            <div class="slot-bar" aria-hidden="true">
                                <div class="slot-bar-fill" style="width: {{ $fillPercent }}%;"></div>
                            </div>
                        </div>

                        <div class="card-row">
                            <span class="price">
                                @if((float) $room->fee_per_person > 0)
                                    Rp {{ number_format($room->fee_per_person, 0, ',', '.') }} <small>/ orang</small>
                                @else
                                    Gratis <small>/ patungan</small>
                                @endif
                            </span>
                            <div class="card-actions">
                                @if($canChatCard)
                                    <a class="button button-outline" style="min-height: 38px; padding: 7px 14px; font-size: 0.84rem;" href="{{ route('rooms.chat.show', $room) }}">Chat</a>
                                @endif
                                <a class="button" style="min-height: 38px; padding: 7px 16px; font-size: 0.84rem;" href="{{ route('rooms.show', $room) }}">Lihat Room</a>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; background: white; border-radius: 18px; border: 1px solid var(--border);">
                    @if($selectedScope === 'joined')
                        <h3>Belum ada Open Room yang kamu ikuti</h3>
                        <p class="muted">Jelajahi Open Room aktif dan ajukan request join, atau buka Open Room dari pemesanan lapanganmu.</p>
                        <a href="{{ route('rooms.index', ['scope' => 'available']) }}" class="button" style="margin-top: 10px;">Jelajahi Open Room</a>
                    @elseif($selectedScope === 'requested')
                        <h3>Belum ada riwayat Request Join</h3>
                        <p class="muted">Temukan Open Room yang sesuai jadwal dan skill kamu untuk mulai bergabung.</p>
                        <a href="{{ route('rooms.index', ['scope' => 'available']) }}" class="button" style="margin-top: 10px;">Cari Open Room</a>
                    @else
                        <h3>Belum ada Open Room aktif yang sesuai</h3>
                        <p class="muted">Coba ubah filter pencarian Anda, atau pesan lapangan dan buka Open Room Anda sendiri.</p>
                        <a href="{{ route('courts.index') }}" class="button" style="margin-top: 10px;">Cari Lapangan</a>
                    @endif
                </div>
            @endforelse
        </div>

        <div style="margin-top: 32px;">
            {{ $rooms->links() }}
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        const sportSelect = document.getElementById('sport_id');
        const skillSelect = document.getElementById('skill_target_id');
        if (!sportSelect || !skillSelect) return;

        const allOptions = Array.from(skillSelect.options).map((opt) => ({
            value: opt.value,
            text: opt.text,
            sportId: opt.dataset.sportId || ''
        }));

        function syncSkillOptions() {
            const selectedSport = sportSelect.value;
            const currentSkill = skillSelect.value;

            skillSelect.innerHTML = '';
            let hasCurrent = false;

            allOptions.forEach((opt) => {
                if (opt.value === '' || !selectedSport || opt.sportId === selectedSport) {
                    const el = document.createElement('option');
                    el.value = opt.value;
                    el.textContent = opt.text;
                    if (opt.sportId) el.dataset.sportId = opt.sportId;
                    if (opt.value === currentSkill) {
                        el.selected = true;
                        hasCurrent = true;
                    }
                    skillSelect.appendChild(el);
                }
            });

            if (!hasCurrent) {
                skillSelect.value = '';
            }
        }

        sportSelect.addEventListener('change', syncSkillOptions);
        syncSkillOptions();
    })();
</script>
@endpush

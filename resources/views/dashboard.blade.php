@extends('layouts.template-home')

@section('title', 'Dashboard Pemain · ' . config('app.name', 'SportHive'))

@push('styles')
<style>
    .dash-wrap {
        padding: 36px 0 80px;
        background: #f5f8f5;
        min-height: calc(100vh - 180px);
    }
    .dash-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 22px;
        flex-wrap: wrap;
        padding: 28px 30px;
        margin-bottom: 24px;
        border-radius: 22px;
        background: linear-gradient(125deg, #0e4a2d, var(--primary-dark) 52%, var(--primary));
        color: #fff;
        box-shadow: 0 18px 42px rgb(16 74 44 / 18%);
    }
    .dash-user {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }
    .dash-avatar {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        object-fit: cover;
        border: 2.5px solid rgb(255 255 255 / 45%);
        background: rgb(255 255 255 / 16%);
        color: #fff;
        display: grid;
        place-items: center;
        font-size: 1.55rem;
        font-weight: 850;
        flex-shrink: 0;
    }
    .dash-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        background: rgb(255 255 255 / 18%);
        color: #eefcf2;
        font-size: 0.78rem;
        font-weight: 700;
    }
    .dash-hero-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .btn-hero-light {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 9px 18px;
        border-radius: 999px;
        background: #fff;
        color: var(--primary-dark);
        font-size: 0.9rem;
        font-weight: 750;
    }
    .btn-hero-light:hover {
        background: #eaf7ee;
    }
    .btn-hero-glass {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 9px 18px;
        border: 1px solid rgb(255 255 255 / 40%);
        border-radius: 999px;
        background: rgb(255 255 255 / 12%);
        color: #fff;
        font-size: 0.9rem;
        font-weight: 700;
    }
    .btn-hero-glass:hover {
        background: rgb(255 255 255 / 22%);
    }
    .stats-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .stat-box {
        padding: 20px 22px;
        border: 1px solid var(--border);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 8px 24px rgb(15 45 28 / 5%);
    }
    .stat-label {
        font-size: 0.8rem;
        font-weight: 750;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .stat-val {
        margin-top: 6px;
        font-size: 1.9rem;
        font-weight: 850;
        color: var(--ink);
        line-height: 1.1;
    }
    .stat-sub {
        margin-top: 4px;
        font-size: 0.8rem;
        color: var(--muted);
    }
    .dash-grid {
        display: grid;
        grid-template-columns: 1.35fr 1fr;
        gap: 22px;
        align-items: start;
    }
    .panel-box {
        padding: 24px 26px;
        border: 1px solid var(--border);
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 10px 28px rgb(15 45 28 / 6%);
    }
    .panel-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }
    .panel-top h2 {
        font-size: 1.18rem;
        margin: 0;
    }
    .panel-link {
        color: var(--primary);
        font-size: 0.86rem;
        font-weight: 750;
    }
    .panel-link:hover {
        text-decoration: underline;
    }
    .item-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        padding: 14px 16px;
        border: 1px solid var(--border);
        border-radius: 14px;
        background: #fafcfa;
    }
    .item-row + .item-row {
        margin-top: 11px;
    }
    .empty-box {
        padding: 26px 18px;
        border: 1.5px dashed var(--border);
        border-radius: 14px;
        text-align: center;
        color: var(--muted);
        font-size: 0.9rem;
    }
    .sport-chip-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 14px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: #f8fbf9;
    }
    .sport-chip-card + .sport-chip-card {
        margin-top: 9px;
    }
    .alert-success {
        background: #d1fae5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        padding: 13px 18px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-size: 0.92rem;
    }
    @media (max-width: 960px) {
        .stats-row {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .dash-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 520px) {
        .stats-row {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<section class="dash-wrap">
    <div class="container">
        @if(session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif

        <!-- Hero Welcome Banner -->
        <div class="dash-hero">
            <div class="dash-user">
                @if($user->photo_url)
                    <img src="{{ $user->photo_url }}" alt="Foto {{ $user->name }}" class="dash-avatar">
                @else
                    <div class="dash-avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                @endif

                <div>
                    <p style="margin: 0 0 4px; font-size: 0.78rem; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; color: #bdf3cc;">
                        Dashboard Pemain
                    </p>
                    <h1 style="margin: 0 0 6px; font-size: clamp(1.45rem, 3vw, 1.95rem); line-height: 1.15; letter-spacing: -.03em;">
                        Halo, {{ $user->name }}!
                    </h1>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="dash-pill">{{ str_replace('_', ' ', $user->role) }}</span>
                        <span class="dash-pill">★ {{ number_format((float) $user->rating_avg, 2) }} ({{ $user->rating_count }} ulasan)</span>
                        <span style="font-size: 0.85rem; color: #dcf7e4;">{{ $user->email }}</span>
                    </div>
                </div>
            </div>

            <div class="dash-hero-actions">
                <a href="{{ route('courts.index') }}" class="btn-hero-light">+ Cari &amp; Pesan Lapangan</a>
                <a href="{{ route('rooms.index') }}" class="btn-hero-glass">Jelajahi Open Room</a>
                <a href="{{ route('profile.edit') }}" class="btn-hero-glass">Kelola Profil</a>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-label">Jadwal Aktif</div>
                <div class="stat-val">{{ $stats['active_bookings'] }}</div>
                <div class="stat-sub">Booking aktif &amp; menunggu bayar</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Sesi Selesai</div>
                <div class="stat-val">{{ $stats['completed_bookings'] }}</div>
                <div class="stat-sub">Pertandingan yang sudah check-in</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Open Room</div>
                <div class="stat-val">{{ $stats['open_rooms'] }}</div>
                <div class="stat-sub">Room yang dibuat atau diikuti</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Olahraga Saya</div>
                <div class="stat-val">{{ $stats['sports_count'] }}</div>
                <div class="stat-sub">Cabang olahraga di profil Anda</div>
            </div>
        </div>

        <div class="dash-grid">
            <!-- Kolom Kiri: Jadwal Bermain & Open Room -->
            <div style="display: grid; gap: 22px;">
                <div class="panel-box">
                    <div class="panel-top">
                        <h2>Jadwal Bermain &amp; Booking Aktif</h2>
                        <a href="{{ route('bookings.index') }}" class="panel-link">Lihat Semua &rarr;</a>
                    </div>

                    @forelse($upcomingBookings as $b)
                        @php
                            $court = $b->court ?? $b->slot?->court;
                            $venue = $court?->venue;
                            $sportName = $court?->sport?->name ?? 'Olahraga';
                            $playDate = $b->booking_date ? $b->booking_date->format('d M Y') : ($b->slot?->start_at?->format('d M Y') ?? '-');
                            $playTime = ($b->start_time && $b->end_time)
                                ? substr($b->start_time, 0, 5) . ' - ' . substr($b->end_time, 0, 5)
                                : ($b->slot?->start_at ? $b->slot->start_at->format('H:i') . ' - ' . $b->slot->end_at->format('H:i') : '-');
                        @endphp
                        <div class="item-row">
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                                    <span class="tag">{{ $sportName }}</span>
                                    @if($b->isConfirmed())
                                        <span class="tag" style="background: #d1fae5; color: #065f46;">Terkonfirmasi</span>
                                    @else
                                        <span class="tag tag-warn">Menunggu Bayar</span>
                                    @endif
                                </div>
                                <strong style="display: block; font-size: 1rem;">{{ $venue->name ?? 'Venue' }} — {{ $court->name ?? 'Lapangan' }}</strong>
                                <span class="meta" style="font-size: 0.84rem;">{{ $playDate }} · {{ $playTime }} WIB</span>
                            </div>

                            <a href="{{ route('bookings.show', $b) }}" class="button button-outline" style="min-height: 36px; padding: 6px 14px; font-size: 0.84rem;">Detail</a>
                        </div>
                    @empty
                        <div class="empty-box">
                            <p style="margin: 0 0 12px;">Belum ada jadwal booking aktif saat ini.</p>
                            <a href="{{ route('courts.index') }}" class="button" style="min-height: 38px; padding: 8px 18px; font-size: 0.86rem;">Cari Lapangan Sekarang</a>
                        </div>
                    @endforelse
                </div>

                <div class="panel-box">
                    <div class="panel-top">
                        <h2>Open Room Saya</h2>
                        <a href="{{ route('rooms.index') }}" class="panel-link">Jelajahi Open Room &rarr;</a>
                    </div>

                    @forelse($myRooms as $room)
                        @php
                            $roomVenue = $room->booking?->court?->venue ?? $room->booking?->slot?->court?->venue;
                            $roomSport = $room->booking?->court?->sport?->name ?? $room->booking?->slot?->court?->sport?->name ?? 'Olahraga';
                        @endphp
                        <div class="item-row">
                            <div>
                                <div style="display: flex; align-items: center; gap: 7px; margin-bottom: 4px;">
                                    <span class="tag">{{ $roomSport }}</span>
                                    <span class="tag tag-warn">{{ $room->status }}</span>
                                </div>
                                <strong style="display: block; font-size: 0.98rem;">{{ $room->title ?? 'Open Room' }}</strong>
                                <span class="meta" style="font-size: 0.83rem;">{{ $roomVenue->name ?? 'Venue' }} · {{ $room->members_count }}/{{ $room->quota }} pemain</span>
                            </div>
                            <a href="{{ route('rooms.show', $room) }}" class="button button-outline" style="min-height: 36px; padding: 6px 14px; font-size: 0.84rem;">Lihat Room</a>
                        </div>
                    @empty
                        <div class="empty-box">
                            Anda belum membuat atau bergabung dengan Open Room apa pun.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Kolom Kanan: Profil Olahraga & Aksi Cepat -->
            <div style="display: grid; gap: 22px;">
                <div class="panel-box">
                    <div class="panel-top">
                        <h2>Profil Olahraga &amp; Skill Level</h2>
                        <a href="{{ route('profile.edit') }}" class="panel-link">Kelola &rarr;</a>
                    </div>

                    @forelse($sportProfiles as $sp)
                        <div class="sport-chip-card">
                            <div>
                                <strong style="font-size: 0.96rem;">{{ $sp->sport->name ?? 'Olahraga' }}</strong>
                                @if($sp->is_favorite)
                                    <span class="tag" style="margin-left: 6px;">★ Favorit</span>
                                @endif
                            </div>
                            <span class="tag tag-warn">{{ $sp->skillLevel->name ?? '-' }}</span>
                        </div>
                    @empty
                        <div class="empty-box">
                            Belum ada skill level olahraga yang dipilih.
                        </div>
                    @endforelse

                    <a href="{{ route('profile.edit') }}" class="button" style="width: 100%; margin-top: 16px;">
                        Kelola Profil &amp; Skill Level
                    </a>
                </div>

                <div class="panel-box">
                    <h2 style="font-size: 1.12rem; margin-bottom: 12px;">Pintasan Cepat</h2>
                    <div style="display: grid; gap: 9px;">
                        <a href="{{ route('courts.index') }}" class="button button-outline" style="justify-content: space-between; border-radius: 12px;">
                            <span>Cari &amp; Booking Lapangan</span><span>&rarr;</span>
                        </a>
                        <a href="{{ route('bookings.index') }}" class="button button-outline" style="justify-content: space-between; border-radius: 12px;">
                            <span>Riwayat Pemesanan &amp; E-Tiket</span><span>&rarr;</span>
                        </a>
                        <a href="{{ route('rooms.index') }}" class="button button-outline" style="justify-content: space-between; border-radius: 12px;">
                            <span>Cari Teman Main (Open Room)</span><span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

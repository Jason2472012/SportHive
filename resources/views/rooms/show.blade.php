@extends('layouts.template-home')

@section('title', ($room->title ?? 'Detail Open Room') . ' · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 920px;">
        <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <a href="{{ route('rooms.index') }}" style="color: var(--muted); font-size: 0.88rem; text-decoration: none;">&larr; Kembali ke Daftar Open Room</a>
            @if($isOrganizer)
                <a href="{{ route('bookings.show', $booking) }}" class="button button-outline" style="padding: 8px 14px; font-size: 0.85rem;">Lihat E-Tiket Booking</a>
            @endif
        </div>

        @if(session('success'))
            <div style="background: #d1fae5; color: #065f46; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ session('success') }}
            </div>
        @endif

        @if(session('info'))
            <div style="background: #dbeafe; color: #1e40af; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ session('info') }}
            </div>
        @endif

        @if(session('error'))
            <div style="background: #fee2e2; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ session('error') }}
            </div>
        @endif

        @php
            $playDate = $booking?->booking_date
                ? $booking->booking_date->format('d M Y')
                : ($booking?->slot?->start_at ? $booking->slot->start_at->format('d M Y') : '-');
            $playTime = ($booking?->start_time && $booking?->end_time)
                ? substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5)
                : ($booking?->slot?->start_at ? $booking->slot->start_at->format('H:i') . ' - ' . $booking->slot->end_at->format('H:i') : '-');
        @endphp

        <div style="display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 24px; align-items: start;">
            <!-- Detail Sesi -->
            <div class="card" style="padding: 28px; border-radius: 18px; background: white;">
                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px;">
                    <span class="tag">{{ $sport->name ?? 'Olahraga' }}</span>
                    <span class="tag {{ $room->type === 'TOURNAMENT' ? 'tag-warn' : '' }}">
                        {{ $room->type === 'TOURNAMENT' ? 'Tournament' : 'Fun Match' }}
                    </span>
                    <span class="tag tag-warn">Target: {{ $room->skillTarget->name ?? 'Semua Level' }}</span>
                    <span class="tag" style="background: {{ $room->status === 'OPEN' ? '#d1fae5' : '#fee2e2' }}; color: {{ $room->status === 'OPEN' ? '#065f46' : '#991b1b' }};">
                        {{ $room->status }}
                    </span>
                </div>

                <h1 style="font-size: 1.65rem; font-weight: 800; margin: 0 0 8px;">{{ $room->title }}</h1>
                <p class="muted" style="margin: 0 0 20px;">
                    Diselenggarakan oleh <strong>{{ $booking->user->name ?? 'Organizer' }}</strong>
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; padding: 18px; background: var(--soft); border-radius: 14px; margin-bottom: 22px;">
                    <div>
                        <span class="muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; display: block;">Venue & Lapangan</span>
                        <strong>{{ $venue->name ?? 'Venue' }}</strong>
                        <div class="muted" style="font-size: 0.85rem;">{{ $court->name ?? 'Lapangan' }} · {{ $venue->city ?? '' }}</div>
                    </div>
                    <div>
                        <span class="muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; display: block;">Jadwal Bermain</span>
                        <strong>{{ $playDate }}</strong>
                        <div class="muted" style="font-size: 0.85rem;">{{ $playTime }} WIB</div>
                    </div>
                    <div>
                        <span class="muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; display: block;">Ketersediaan Slot</span>
                        <strong style="color: var(--primary);">Sisa {{ $remainingSlots }} slot</strong>
                        <div class="muted" style="font-size: 0.85rem;">{{ $room->members->count() }} dari {{ $room->quota }} pemain terisi</div>
                    </div>
                </div>

                <div style="margin-bottom: 22px;">
                    <h3 style="font-size: 1rem; font-weight: 700; margin: 0 0 8px;">Catatan Teknis & Deskripsi</h3>
                    @if($room->description)
                        <p style="margin: 0; white-space: pre-line; color: var(--ink);">{{ $room->description }}</p>
                    @else
                        <p class="muted" style="margin: 0;">Tidak ada catatan tambahan dari Organizer.</p>
                    @endif
                </div>

                <!-- Roster Pemain -->
                <div>
                    <h3 style="font-size: 1rem; font-weight: 700; margin: 0 0 12px;">Roster Pemain ({{ $room->members->count() }}/{{ $room->quota }})</h3>
                    <div style="display: grid; gap: 10px;">
                        @foreach($room->members as $member)
                            @php
                                $memberUser = $member->user;
                                $isMemberOrganizer = $memberUser && (int) $memberUser->id === (int) $booking?->user_id;
                                $sportProfile = $memberUser?->sportProfiles?->firstWhere('sport_id', $sport?->id);
                            @endphp
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border: 1px solid var(--border); border-radius: 12px; gap: 12px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; border-radius: 999px; background: var(--soft); color: var(--primary); font-weight: 800; display: grid; place-items: center;">
                                        {{ strtoupper(substr($memberUser->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div style="font-weight: 700;">
                                            {{ $memberUser->name ?? 'Pemain' }}
                                            @if($isMemberOrganizer)
                                                <span class="tag" style="margin-left: 6px; font-size: 0.72rem;">Organizer</span>
                                            @endif
                                        </div>
                                        <div class="muted" style="font-size: 0.8rem;">
                                            Skill: {{ $sportProfile?->skillLevel?->name ?? 'Belum diatur' }}
                                        </div>
                                    </div>
                                </div>
                                <div style="text-align: right; font-size: 0.85rem;">
                                    <strong>★ {{ number_format((float) ($memberUser->rating_avg ?? 0), 1) }}</strong>
                                    <span class="muted">({{ (int) ($memberUser->rating_count ?? 0) }})</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Sidebar Patungan & Status -->
            <aside style="display: grid; gap: 16px;">
                <div class="card" style="padding: 24px; border-radius: 18px; background: white;">
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Estimasi Patungan</span>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--primary); margin-bottom: 10px;">
                        @if((float) $room->fee_per_person > 0)
                            Rp {{ number_format($room->fee_per_person, 0, ',', '.') }} <small style="font-size: 0.85rem; color: var(--muted);">/ orang</small>
                        @else
                            Gratis
                        @endif
                    </div>

                    <div style="background: #fef3c7; color: #92400e; padding: 12px 14px; border-radius: 10px; font-size: 0.82rem; line-height: 1.5; margin-bottom: 18px;">
                        <strong>Info Pembayaran:</strong> Patungan dilakukan <strong>di luar aplikasi</strong> (tunai atau transfer langsung ke Organizer). Platform hanya memproses pembayaran sewa lapangan utama.
                    </div>

                    @if($isOrganizer)
                        <div style="padding: 12px 14px; background: var(--soft); border-radius: 10px; font-size: 0.88rem; font-weight: 600; color: var(--primary); text-align: center;">
                            Anda adalah Organizer sesi ini.
                        </div>
                    @elseif($isMember)
                        <div style="padding: 12px 14px; background: #d1fae5; border-radius: 10px; font-size: 0.88rem; font-weight: 600; color: #065f46; text-align: center;">
                            Anda sudah tergabung di room ini.
                        </div>
                    @elseif($remainingSlots <= 0)
                        <button type="button" class="button" disabled style="width: 100%; opacity: 0.5; cursor: not-allowed;">Slot Penuh</button>
                    @else
                        <div style="padding: 12px 14px; background: var(--soft); border-radius: 10px; font-size: 0.84rem; color: var(--muted); text-align: center;">
                            Fitur Request Join akan tersedia pada tahap berikutnya.
                        </div>
                    @endif
                </div>

                @if($venue && $venue->address)
                    <div class="card" style="padding: 20px; border-radius: 18px; background: white;">
                        <span class="muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Alamat Lokasi</span>
                        <p style="margin: 0; font-size: 0.88rem;">{{ $venue->address }}</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</section>
@endsection

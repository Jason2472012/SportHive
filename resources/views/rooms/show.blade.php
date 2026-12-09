@extends('layouts.template-home')

@section('title', ($room->title ?? 'Detail Open Room') . ' · ' . config('app.name', 'SportHive'))

@push('styles')
<style>
    .room-layout {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
        gap: 24px;
        align-items: start;
    }

    .skill-check-card {
        margin-bottom: 22px;
        padding: 18px;
        border: 1px solid var(--border);
        border-radius: 14px;
        background: #fafdfb;
    }

    .skill-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: white;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .compat-box {
        padding: 12px 14px;
        border-radius: 12px;
        font-size: 0.86rem;
        line-height: 1.5;
        margin-bottom: 14px;
    }

    .compat-match,
    .compat-open {
        background: #d1fae5;
        color: #065f46;
    }

    .compat-above {
        background: #dbeafe;
        color: #1e40af;
    }

    .compat-below,
    .compat-unset {
        background: #fef3c7;
        color: #92400e;
    }

    .roster-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        border: 1px solid var(--border);
        border-radius: 12px;
        gap: 12px;
        flex-wrap: wrap;
    }

    .button-sm {
        min-height: 34px;
        padding: 6px 12px;
        font-size: 0.8rem;
    }

    .button-danger-outline {
        border-color: #dc2626;
        background: transparent;
        color: #dc2626;
    }

    .button-danger-outline:hover {
        background: #dc2626;
        color: white;
    }

    .join-textarea {
        width: 100%;
        min-height: 82px;
        padding: 10px 12px;
        border: 1px solid var(--border);
        border-radius: 10px;
        font: inherit;
        font-size: 0.88rem;
        resize: vertical;
        margin-bottom: 12px;
    }

    .chat-snippet {
        padding: 10px 12px;
        border-radius: 10px;
        background: var(--soft);
        font-size: 0.84rem;
    }

    .profile-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 18px;
        background: rgb(13 25 18 / 55%);
        backdrop-filter: blur(4px);
    }

    .profile-modal-backdrop.is-open {
        display: flex;
    }

    .profile-modal {
        width: min(520px, 100%);
        max-height: 88vh;
        overflow-y: auto;
        padding: 24px;
        border-radius: 18px;
        background: white;
        box-shadow: 0 24px 60px rgb(0 0 0 / 22%);
    }

    @media (max-width: 820px) {
        .room-layout {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 980px;">
        <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <a href="{{ route('rooms.index') }}" style="color: var(--muted); font-size: 0.88rem; text-decoration: none;">&larr; Kembali ke Daftar Open Room</a>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                @if($canAccessChat)
                    <a href="{{ route('rooms.chat.show', $room) }}" class="button" style="min-height: 38px; padding: 8px 16px; font-size: 0.85rem;">
                        Buka Chat Room ({{ $chatMessagesCount }})
                    </a>
                @endif
                @if($isOrganizer)
                    <a href="{{ route('bookings.show', $booking) }}" class="button button-outline" style="min-height: 38px; padding: 8px 14px; font-size: 0.85rem;">Lihat E-Tiket Booking</a>
                @endif
            </div>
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

        @if($errors->any())
            <div style="background: #fee2e2; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ $errors->first() }}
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

        <div class="room-layout">
            <!-- Preview Room, Cek Skill, & Roster Pemain -->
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
                    @if($booking?->user)
                        · <button type="button" class="button-quiet" style="color: var(--primary); font-weight: 700; cursor: pointer;" data-player-profile-url="{{ route('players.show', $booking->user) }}">Lihat Profil Organizer</button>
                    @endif
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; padding: 18px; background: var(--soft); border-radius: 14px; margin-bottom: 22px;">
                    <div>
                        <span class="muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; display: block;">Venue &amp; Lapangan</span>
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
                    <h3 style="font-size: 1rem; font-weight: 700; margin: 0 0 8px;">Catatan Teknis &amp; Deskripsi</h3>
                    @if($room->description)
                        <p style="margin: 0; white-space: pre-line; color: var(--ink);">{{ $room->description }}</p>
                    @else
                        <p class="muted" style="margin: 0;">Tidak ada catatan tambahan dari Organizer.</p>
                    @endif
                </div>

                <!-- Extend Use Case: Cek Skill Pemain dalam Room -->
                <div class="skill-check-card" id="cek-skill-room">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px;">
                        <div>
                            <h3 style="font-size: 1rem; font-weight: 800; margin: 0;">Cek Skill Pemain dalam Room</h3>
                            <p class="muted" style="margin: 2px 0 0; font-size: 0.82rem;">
                                Perbandingan kecocokan level skill kamu dan sebaran skill pemain yang sudah tergabung di cabang {{ $sport->name ?? 'olahraga ini' }}.
                            </p>
                        </div>
                        <span class="tag tag-warn">Target Room: {{ $room->skillTarget->name ?? 'Semua Level' }}</span>
                    </div>

                    <div class="compat-box compat-{{ $skillCompatibility['status'] }}">
                        <strong>{{ $skillCompatibility['label'] }}</strong>
                        <div>{{ $skillCompatibility['detail'] }}</div>
                        <div style="margin-top: 4px; font-size: 0.8rem; opacity: 0.9;">
                            Skill kamu ({{ $sport->name ?? 'Olahraga' }}): <strong>{{ $mySportProfile?->skillLevel?->name ?? 'Belum diatur' }}</strong>
                        </div>
                    </div>

                    <div style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); margin-bottom: 8px;">
                        Sebaran Skill Anggota Saat Ini
                    </div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        @foreach($skillDistribution as $item)
                            <span class="skill-pill" title="{{ implode(', ', $item['players']) }}">
                                <span>{{ $item['name'] }}</span>
                                <span style="color: var(--primary);">{{ $item['count'] }} pemain</span>
                            </span>
                        @endforeach
                    </div>
                </div>

                <!-- Include Use Case: Roster & Profil Pemain -->
                <div>
                    <h3 style="font-size: 1rem; font-weight: 700; margin: 0 0 12px;">Roster &amp; Profil Pemain ({{ $room->members->count() }}/{{ $room->quota }})</h3>
                    <div style="display: grid; gap: 10px;">
                        @foreach($room->members as $member)
                            @php
                                $memberUser = $member->user;
                                $isMemberOrganizer = $memberUser && (int) $memberUser->id === (int) $booking?->user_id;
                                $sportProfile = $memberUser?->sportProfiles?->firstWhere('sport_id', $sport?->id);
                            @endphp
                            <div class="roster-item">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; border-radius: 999px; background: var(--soft); color: var(--primary); font-weight: 800; display: grid; place-items: center; flex-shrink: 0;">
                                        {{ strtoupper(mb_substr($memberUser->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div style="font-weight: 700;">
                                            {{ $memberUser->name ?? 'Pemain' }}
                                            @if($isMemberOrganizer)
                                                <span class="tag" style="margin-left: 6px; font-size: 0.72rem;">Organizer</span>
                                            @endif
                                        </div>
                                        <div class="muted" style="font-size: 0.8rem;">
                                            Skill {{ $sport->name ?? '' }}: <strong>{{ $sportProfile?->skillLevel?->name ?? 'Belum diatur' }}</strong>
                                        </div>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="text-align: right; font-size: 0.85rem;">
                                        <strong>★ {{ number_format((float) ($memberUser->rating_avg ?? 0), 1) }}</strong>
                                        <span class="muted">({{ (int) ($memberUser->rating_count ?? 0) }})</span>
                                    </div>
                                    @if($memberUser)
                                        <button type="button"
                                                class="button button-outline button-sm"
                                                data-player-profile-url="{{ route('players.show', $memberUser) }}">
                                            Lihat Profil
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Sidebar Patungan, Request Join / Cancel, & Preview Chat Room -->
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
                        <div style="padding: 12px 14px; background: var(--soft); border-radius: 10px; font-size: 0.88rem; font-weight: 600; color: var(--primary); text-align: center; margin-bottom: 12px;">
                            Anda adalah Organizer sesi ini.
                        </div>
                        <a href="{{ route('rooms.chat.show', $room) }}" class="button" style="width: 100%;">Masuk Chat Room</a>
                    @elseif($isMember)
                        <div style="padding: 12px 14px; background: #d1fae5; border-radius: 10px; font-size: 0.88rem; font-weight: 600; color: #065f46; text-align: center; margin-bottom: 12px;">
                            Anda sudah tergabung di room ini.
                        </div>
                        <a href="{{ route('rooms.chat.show', $room) }}" class="button" style="width: 100%;">Masuk Chat Room</a>
                    @elseif($myJoinRequest && $myJoinRequest->status === 'PENDING')
                        <div style="padding: 14px; background: #dbeafe; color: #1e40af; border-radius: 12px; font-size: 0.86rem; margin-bottom: 14px;">
                            <strong>Request Join Menunggu Konfirmasi</strong>
                            <p style="margin: 6px 0 0; font-size: 0.82rem;">
                                Diajukan pada {{ $myJoinRequest->created_at?->format('d M Y, H:i') ?? '-' }} WIB.
                            </p>
                            @if($myJoinRequest->message)
                                <p style="margin: 8px 0 0; padding: 8px 10px; border-radius: 8px; background: rgb(255 255 255 / 70%); font-size: 0.82rem;">
                                    “{{ $myJoinRequest->message }}”
                                </p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('rooms.join-requests.destroy', $room) }}" onsubmit="return confirm('Batalkan permintaan bergabung ke Open Room ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="button button-danger-outline" style="width: 100%;">Batalkan Request Join</button>
                        </form>
                    @elseif($myJoinRequest && $myJoinRequest->status === 'REJECTED')
                        <div style="padding: 14px; background: #fee2e2; color: #991b1b; border-radius: 12px; font-size: 0.86rem; text-align: center;">
                            <strong>Permintaan Bergabung Ditolak</strong>
                            <p style="margin: 6px 0 0; font-size: 0.82rem;">
                                Organizer menolak permintaan Anda untuk sesi ini. Silakan jelajahi Open Room lainnya.
                            </p>
                        </div>
                    @elseif(! $isUpcoming || ! $isBookingPaid || $room->status !== 'OPEN')
                        <button type="button" class="button" disabled style="width: 100%; opacity: 0.5; cursor: not-allowed;">Room Tidak Tersedia</button>
                    @elseif($remainingSlots <= 0)
                        <button type="button" class="button" disabled style="width: 100%; opacity: 0.5; cursor: not-allowed;">Slot Penuh</button>
                    @else
                        <form method="POST" action="{{ route('rooms.join-requests.store', $room) }}">
                            @csrf
                            <label for="join-message" style="display: block; font-size: 0.74rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); margin-bottom: 6px;">
                                Catatan ke Organizer (Opsional)
                            </label>
                            <textarea id="join-message"
                                      name="message"
                                      maxlength="255"
                                      class="join-textarea"
                                      placeholder="Contoh: Halo, saya rutin main futsal seminggu sekali dan siap hadir tepat waktu.">{{ old('message') }}</textarea>
                            <button type="submit" class="button" style="width: 100%;">Ajukan Request Join</button>
                        </form>
                    @endif
                </div>

                @if($canAccessChat)
                    <div class="card" style="padding: 20px; border-radius: 18px; background: white;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <span class="muted" style="font-size: 0.74rem; text-transform: uppercase; font-weight: 800;">Chat Room</span>
                            <span class="tag">{{ $chatMessagesCount }} pesan</span>
                        </div>
                        @if($recentMessages->isNotEmpty())
                            <div style="display: grid; gap: 8px; margin-bottom: 14px;">
                                @foreach($recentMessages as $msg)
                                    <div class="chat-snippet">
                                        <div style="display: flex; justify-content: space-between; gap: 8px; font-size: 0.76rem; margin-bottom: 2px;">
                                            <strong>{{ $msg->sender?->name ?? 'Pemain' }}</strong>
                                            <span class="muted">{{ $msg->created_at?->format('H:i') }}</span>
                                        </div>
                                        <div style="color: var(--ink); word-break: break-word;">{{ \Illuminate\Support\Str::limit($msg->body, 90) }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="muted" style="font-size: 0.85rem; margin-bottom: 14px;">Belum ada percakapan. Mulai koordinasi jersey, raket, atau titik kumpul di Chat Room.</p>
                        @endif
                        <a href="{{ route('rooms.chat.show', $room) }}" class="button button-outline" style="width: 100%; min-height: 40px; font-size: 0.88rem;">Buka Chat Room</a>
                    </div>
                @endif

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

<!-- Modal Preview Profil Pemain -->
<div class="profile-modal-backdrop" id="player-profile-modal" role="dialog" aria-modal="true" aria-labelledby="profile-modal-title">
    <div class="profile-modal">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px;">
            <h2 id="profile-modal-title" style="font-size: 1.2rem; margin: 0;">Profil Pemain</h2>
            <button type="button" id="close-profile-modal" class="button button-outline button-sm">Tutup</button>
        </div>
        <div id="profile-modal-body">
            <p class="muted">Memuat profil pemain...</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('player-profile-modal');
        const modalBody = document.getElementById('profile-modal-body');
        const closeBtn = document.getElementById('close-profile-modal');

        if (!modal || !modalBody) return;

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        function closeModal() {
            modal.classList.remove('is-open');
        }

        closeBtn?.addEventListener('click', closeModal);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeModal();
        });

        document.querySelectorAll('[data-player-profile-url]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const url = btn.getAttribute('data-player-profile-url');
                modal.classList.add('is-open');
                modalBody.innerHTML = '<p class="muted">Memuat profil pemain...</p>';

                try {
                    const response = await fetch(url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!response.ok) throw new Error('Gagal memuat profil');
                    const data = await response.json();

                    const skillsHtml = data.sport_profiles.length > 0
                        ? data.sport_profiles.map((s) => `
                            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border:1px solid var(--border);border-radius:10px;margin-bottom:8px;">
                                <span><strong>${escapeHtml(s.sport_name)}</strong>${s.is_favorite ? ' <span class="tag" style="margin-left:6px;">Favorit</span>' : ''}</span>
                                <span class="tag tag-warn">${escapeHtml(s.skill_name)}</span>
                            </div>
                        `).join('')
                        : '<p class="muted" style="font-size:0.86rem;">Belum mengatur profil olahraga.</p>';

                    const reviewsHtml = data.recent_ratings.length > 0
                        ? data.recent_ratings.map((r) => `
                            <div style="padding:10px 0;border-bottom:1px solid var(--border);">
                                <div style="display:flex;justify-content:space-between;font-size:0.84rem;">
                                    <strong>${escapeHtml(r.rater_name)}</strong>
                                    <span style="color:#b45309;font-weight:700;">★ ${r.stars}/5</span>
                                </div>
                                <div class="muted" style="font-size:0.78rem;">${escapeHtml(r.room_title)} · ${escapeHtml(r.created_at)}</div>
                                ${r.comment ? `<p style="margin:4px 0 0;font-size:0.86rem;">${escapeHtml(r.comment)}</p>` : ''}
                            </div>
                        `).join('')
                        : '<p class="muted" style="font-size:0.86rem;">Belum ada ulasan pasca-pertandingan.</p>';

                    modalBody.innerHTML = `
                        <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px;">
                            <div style="width:56px;height:56px;border-radius:999px;background:var(--soft);color:var(--primary);font-size:1.4rem;font-weight:800;display:grid;place-items:center;flex-shrink:0;">
                                ${escapeHtml(data.initial)}
                            </div>
                            <div style="flex:1;">
                                <div style="font-size:1.15rem;font-weight:800;">${escapeHtml(data.name)}</div>
                                <div class="muted" style="font-size:0.82rem;">Bergabung ${escapeHtml(data.member_since)} · ${data.joined_rooms_count} sesi diikuti</div>
                                <div style="font-size:0.88rem;font-weight:700;color:var(--primary);margin-top:2px;">★ ${escapeHtml(data.rating_avg)} (${data.rating_count} ulasan)</div>
                            </div>
                        </div>
                        <div style="margin-bottom:16px;">
                            <div style="font-size:0.76rem;font-weight:800;text-transform:uppercase;color:var(--muted);margin-bottom:8px;">Cabang Olahraga &amp; Skill</div>
                            ${skillsHtml}
                        </div>
                        <div style="margin-bottom:16px;">
                            <div style="font-size:0.76rem;font-weight:800;text-transform:uppercase;color:var(--muted);margin-bottom:8px;">Ulasan Terbaru</div>
                            ${reviewsHtml}
                        </div>
                        <a href="${escapeHtml(data.profile_url)}" class="button button-outline" style="width:100%;min-height:40px;font-size:0.86rem;">Buka Halaman Profil Lengkap</a>
                    `;
                } catch (err) {
                    modalBody.innerHTML = `<p style="color:#991b1b;">Gagal memuat profil pemain. <a href="${escapeHtml(url)}" style="text-decoration:underline;">Buka halaman profil</a>.</p>`;
                }
            });
        });
    })();
</script>
@endpush

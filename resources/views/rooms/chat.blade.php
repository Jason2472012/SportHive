@extends('layouts.template-home')

@section('title', 'Chat Room · ' . ($room->title ?? 'Open Room') . ' · ' . config('app.name', 'SportHive'))

@push('styles')
<style>
    .chat-layout {
        display: grid;
        grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr);
        gap: 22px;
        align-items: start;
    }

    .chat-shell {
        display: flex;
        flex-direction: column;
        height: min(74vh, 660px);
        min-height: 460px;
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: 18px;
        background: white;
        box-shadow: var(--shadow);
    }

    .chat-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 16px 20px;
        border-bottom: 1px solid var(--border);
        background: #fafdfb;
    }

    .live-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #e1f4e7;
        color: var(--primary-dark);
        font-size: 0.74rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--primary);
    }

    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        background: #f7faf7;
    }

    .chat-empty {
        margin: auto;
        max-width: 340px;
        text-align: center;
        color: var(--muted);
        font-size: 0.9rem;
    }

    .msg-row {
        display: flex;
        gap: 10px;
        align-items: flex-end;
        max-width: 82%;
    }

    .msg-row.is-mine {
        align-self: flex-end;
        flex-direction: row-reverse;
    }

    .msg-avatar {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        background: #e1f4e7;
        color: var(--primary-dark);
        font-size: 0.82rem;
        font-weight: 800;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .msg-bubble {
        padding: 10px 14px;
        border-radius: 16px;
        border: 1px solid var(--border);
        background: white;
        color: var(--ink);
        word-break: break-word;
    }

    .msg-row.is-mine .msg-bubble {
        border-color: var(--primary);
        background: var(--primary);
        color: white;
    }

    .msg-meta {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 4px;
        font-size: 0.74rem;
        color: var(--muted);
    }

    .msg-row.is-mine .msg-meta {
        justify-content: flex-end;
        color: #d8f5e1;
    }

    .msg-body {
        margin: 0;
        font-size: 0.92rem;
        line-height: 1.5;
        white-space: pre-wrap;
    }

    .chat-composer {
        display: flex;
        gap: 10px;
        align-items: flex-end;
        padding: 14px 18px;
        border-top: 1px solid var(--border);
        background: white;
    }

    .chat-input {
        flex: 1;
        min-height: 44px;
        max-height: 120px;
        padding: 10px 14px;
        border: 1px solid var(--border);
        border-radius: 12px;
        font: inherit;
        font-size: 0.92rem;
        resize: none;
    }

    .chat-error {
        display: none;
        padding: 8px 18px;
        background: #fee2e2;
        color: #991b1b;
        font-size: 0.82rem;
    }

    @media (max-width: 860px) {
        .chat-layout {
            grid-template-columns: 1fr;
        }
        .chat-shell {
            height: 70vh;
        }
    }
</style>
@endpush

@section('content')
<section class="section section-soft" style="padding: 32px 0 72px;">
    <div class="container" style="max-width: 1040px;">
        <div style="margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <a href="{{ route('rooms.show', $room) }}" style="color: var(--muted); font-size: 0.88rem;">
                &larr; Kembali ke Detail Open Room
            </a>
            <a href="{{ route('rooms.index', ['scope' => 'joined']) }}" class="button button-outline" style="min-height: 36px; padding: 6px 14px; font-size: 0.84rem;">
                Daftar Room Saya
            </a>
        </div>

        @php
            $playDate = $booking?->booking_date
                ? $booking->booking_date->format('d M Y')
                : ($booking?->slot?->start_at ? $booking->slot->start_at->format('d M Y') : '-');
            $playTime = ($booking?->start_time && $booking?->end_time)
                ? substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5)
                : ($booking?->slot?->start_at ? $booking->slot->start_at->format('H:i') . ' - ' . $booking->slot->end_at->format('H:i') : '-');
            $currentUserId = (int) auth()->id();
            $organizerId = (int) ($booking?->user_id ?? 0);
        @endphp

        <div class="chat-layout">
            <!-- Panel Chat Utama -->
            <div class="chat-shell"
                 id="room-chat-app"
                 data-messages-url="{{ route('rooms.chat.messages', $room) }}"
                 data-post-url="{{ route('rooms.chat.store', $room) }}"
                 data-last-id="{{ $lastMessageId }}">
                <div class="chat-header">
                    <div>
                        <h1 style="font-size: 1.2rem; margin: 0 0 2px;">{{ $room->title ?? 'Chat Open Room' }}</h1>
                        <p class="muted" style="margin: 0; font-size: 0.82rem;">
                            {{ $sport->name ?? 'Olahraga' }} · {{ $playDate }}, {{ $playTime }} WIB · {{ $venue->name ?? 'Venue' }}
                        </p>
                    </div>
                    <span class="live-pill" id="chat-sync-status">
                        <span class="live-dot"></span>
                        Sinkron otomatis
                    </span>
                </div>

                <div class="chat-messages" id="chat-messages" aria-live="polite">
                    @forelse($messages as $msg)
                        @php
                            $isMine = (int) $msg->sender_id === $currentUserId;
                            $isMsgOrganizer = $organizerId > 0 && (int) $msg->sender_id === $organizerId;
                            $senderName = $msg->sender?->name ?? 'Pemain';
                        @endphp
                        <div class="msg-row {{ $isMine ? 'is-mine' : '' }}" data-msg-id="{{ $msg->id }}">
                            @if(! $isMine)
                                <div class="msg-avatar">{{ strtoupper(mb_substr($senderName, 0, 1)) }}</div>
                            @endif
                            <div class="msg-bubble">
                                <div class="msg-meta">
                                    <strong>{{ $isMine ? 'Anda' : $senderName }}</strong>
                                    @if($isMsgOrganizer && ! $isMine)
                                        <span class="tag" style="padding: 1px 7px; font-size: 0.66rem;">Organizer</span>
                                    @endif
                                    <span>{{ $msg->created_at?->format('H:i') }}</span>
                                </div>
                                <p class="msg-body">{{ $msg->body }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="chat-empty" id="chat-empty-state">
                            <p style="font-weight: 700; color: var(--ink); margin-bottom: 4px;">Belum ada pesan di Chat Room ini</p>
                            <p style="margin: 0;">Gunakan chat ini untuk koordinasi warna jersey, perlengkapan, dan titik kumpul sebelum bermain.</p>
                        </div>
                    @endforelse
                </div>

                <div class="chat-error" id="chat-error-banner" role="alert"></div>

                <form class="chat-composer" id="chat-form" method="POST" action="{{ route('rooms.chat.store', $room) }}">
                    @csrf
                    <textarea id="chat-body"
                              name="body"
                              class="chat-input"
                              rows="1"
                              maxlength="1000"
                              required
                              placeholder="Tulis pesan koordinasi... (Enter untuk kirim, Shift+Enter baris baru)"></textarea>
                    <button type="submit" id="chat-send-btn" class="button" style="min-height: 44px; padding: 10px 20px;">Kirim</button>
                </form>
            </div>

            <!-- Sidebar Informasi Room & Anggota Chat -->
            <aside style="display: grid; gap: 16px;">
                <div class="card" style="padding: 20px; border-radius: 18px; background: white;">
                    <span class="muted" style="font-size: 0.74rem; text-transform: uppercase; font-weight: 800; display: block; margin-bottom: 8px;">Info Sesi</span>
                    <div style="display: grid; gap: 8px; font-size: 0.88rem;">
                        <div>
                            <span class="muted">Venue:</span>
                            <strong>{{ $venue->name ?? '-' }}</strong> ({{ $court->name ?? '-' }})
                        </div>
                        <div>
                            <span class="muted">Jadwal:</span>
                            <strong>{{ $playDate }} · {{ $playTime }} WIB</strong>
                        </div>
                        <div>
                            <span class="muted">Estimasi Patungan:</span>
                            <strong style="color: var(--primary);">
                                {{ (float) $room->fee_per_person > 0 ? 'Rp ' . number_format($room->fee_per_person, 0, ',', '.') . '/orang' : 'Gratis' }}
                            </strong>
                        </div>
                    </div>
                    <p class="muted" style="margin: 12px 0 0; font-size: 0.78rem; padding: 10px; border-radius: 10px; background: #fef3c7; color: #92400e;">
                        Patungan dilakukan langsung di luar aplikasi bersama Organizer.
                    </p>
                </div>

                <div class="card" style="padding: 20px; border-radius: 18px; background: white;">
                    <span class="muted" style="font-size: 0.74rem; text-transform: uppercase; font-weight: 800; display: block; margin-bottom: 12px;">
                        Peserta Chat ({{ $room->members->count() }}/{{ $room->quota }})
                    </span>
                    <div style="display: grid; gap: 10px;">
                        @foreach($room->members as $member)
                            @php
                                $memberUser = $member->user;
                                $isMemberOrganizer = $memberUser && (int) $memberUser->id === $organizerId;
                            @endphp
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                    <div class="msg-avatar">{{ strtoupper(mb_substr($memberUser->name ?? 'P', 0, 1)) }}</div>
                                    <div style="min-width: 0;">
                                        <div style="font-weight: 700; font-size: 0.88rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            {{ $memberUser->name ?? 'Pemain' }}
                                        </div>
                                        @if($isMemberOrganizer)
                                            <span class="tag" style="padding: 1px 7px; font-size: 0.68rem;">Organizer</span>
                                        @else
                                            <span class="muted" style="font-size: 0.76rem;">Anggota</span>
                                        @endif
                                    </div>
                                </div>
                                @if($memberUser)
                                    <a href="{{ route('players.show', $memberUser) }}" style="font-size: 0.78rem; color: var(--primary); font-weight: 700; white-space: nowrap;">Profil</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        const app = document.getElementById('room-chat-app');
        const list = document.getElementById('chat-messages');
        const form = document.getElementById('chat-form');
        const input = document.getElementById('chat-body');
        const sendBtn = document.getElementById('chat-send-btn');
        const errorBanner = document.getElementById('chat-error-banner');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (!app || !list || !form || !input) return;

        const messagesUrl = app.dataset.messagesUrl;
        const postUrl = app.dataset.postUrl;
        let lastId = parseInt(app.dataset.lastId || '0', 10);
        let isPolling = false;
        let isSending = false;

        function scrollToBottom(force = false) {
            const threshold = 120;
            const isNearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < threshold;
            if (force || isNearBottom) {
                list.scrollTop = list.scrollHeight;
            }
        }

        function showError(msg) {
            if (!errorBanner) return;
            errorBanner.textContent = msg;
            errorBanner.style.display = 'block';
        }

        function clearError() {
            if (!errorBanner) return;
            errorBanner.textContent = '';
            errorBanner.style.display = 'none';
        }

        function appendMessage(msg) {
            if (list.querySelector(`[data-msg-id="${msg.id}"]`)) {
                return;
            }

            const emptyState = document.getElementById('chat-empty-state');
            if (emptyState) emptyState.remove();

            const row = document.createElement('div');
            row.className = 'msg-row' + (msg.is_mine ? ' is-mine' : '');
            row.setAttribute('data-msg-id', String(msg.id));

            if (!msg.is_mine) {
                const avatar = document.createElement('div');
                avatar.className = 'msg-avatar';
                avatar.textContent = msg.sender_initial || 'P';
                row.appendChild(avatar);
            }

            const bubble = document.createElement('div');
            bubble.className = 'msg-bubble';

            const meta = document.createElement('div');
            meta.className = 'msg-meta';

            const senderStrong = document.createElement('strong');
            senderStrong.textContent = msg.is_mine ? 'Anda' : (msg.sender_name || 'Pemain');
            meta.appendChild(senderStrong);

            if (msg.is_organizer && !msg.is_mine) {
                const badge = document.createElement('span');
                badge.className = 'tag';
                badge.style.padding = '1px 7px';
                badge.style.fontSize = '0.66rem';
                badge.textContent = 'Organizer';
                meta.appendChild(badge);
            }

            const timeSpan = document.createElement('span');
            timeSpan.textContent = msg.time || '';
            meta.appendChild(timeSpan);

            const bodyP = document.createElement('p');
            bodyP.className = 'msg-body';
            bodyP.textContent = msg.body || '';

            bubble.appendChild(meta);
            bubble.appendChild(bodyP);
            row.appendChild(bubble);
            list.appendChild(row);

            if (msg.id > lastId) {
                lastId = msg.id;
            }
        }

        async function pollMessages() {
            if (isPolling || document.hidden) return;
            isPolling = true;

            try {
                const url = `${messagesUrl}?after_id=${encodeURIComponent(lastId)}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.messages) && data.messages.length > 0) {
                    const shouldStick = list.scrollHeight - list.scrollTop - list.clientHeight < 120;
                    data.messages.forEach(appendMessage);
                    if (shouldStick) scrollToBottom(true);
                }
            } catch (_) {
                // Silent retry on next interval
            } finally {
                isPolling = false;
            }
        }

        async function sendMessage(event) {
            event.preventDefault();
            if (isSending) return;

            const body = input.value.trim();
            if (!body) {
                showError('Pesan tidak boleh kosong.');
                return;
            }

            clearError();
            isSending = true;
            if (sendBtn) sendBtn.disabled = true;

            try {
                const res = await fetch(postUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ body })
                });

                const data = await res.json();
                if (!res.ok) {
                    showError(data.message || 'Gagal mengirim pesan.');
                    return;
                }

                if (data.message) {
                    appendMessage(data.message);
                    scrollToBottom(true);
                }
                input.value = '';
                input.focus();
            } catch (_) {
                showError('Terjadi kesalahan jaringan saat mengirim pesan.');
            } finally {
                isSending = false;
                if (sendBtn) sendBtn.disabled = false;
            }
        }

        form.addEventListener('submit', sendMessage);
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                form.requestSubmit();
            }
        });

        scrollToBottom(true);
        setInterval(pollMessages, 4000);
    })();
</script>
@endpush

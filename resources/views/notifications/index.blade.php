@extends('layouts.template-home')

@section('title', 'Notifikasi · ' . config('app.name', 'SportHive'))

@push('styles')
<style>
    .notif-filters {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .notif-pills {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .notif-pill {
        padding: 8px 14px;
        border: 1px solid var(--border);
        border-radius: 999px;
        background: white;
        color: var(--ink);
        font-size: 0.84rem;
        font-weight: 700;
    }

    .notif-pill.is-active {
        border-color: var(--primary);
        background: var(--primary);
        color: white;
    }

    .notif-list {
        display: grid;
        gap: 12px;
    }

    .notif-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        padding: 18px 20px;
        border: 1px solid var(--border);
        border-radius: 16px;
        background: white;
        transition: border-color 0.2s;
    }

    .notif-item.is-unread {
        border-color: #9edbb2;
        background: #f4fbf6;
    }

    .notif-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: var(--primary);
        margin-right: 6px;
        vertical-align: middle;
    }

    .notif-actions {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-shrink: 0;
        flex-wrap: wrap;
    }

    @media (max-width: 680px) {
        .notif-item {
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 900px;">
        <div class="section-heading" style="margin-bottom: 22px;">
            <div>
                <p class="eyebrow">Pusat Pemberitahuan</p>
                <h2>Notifikasi Saya</h2>
                <p class="muted">
                    @if($unreadCount > 0)
                        Anda memiliki <strong>{{ $unreadCount }}</strong> notifikasi yang belum dibaca.
                    @else
                        Semua notifikasi Anda sudah dibaca.
                    @endif
                </p>
            </div>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="button button-outline" style="min-height: 40px; padding: 8px 16px; font-size: 0.86rem;">
                        Tandai Semua Dibaca
                    </button>
                </form>
            @endif
        </div>

        @if(session('success'))
            <div style="background: #d1fae5; color: #065f46; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ session('success') }}
            </div>
        @endif

        <div class="notif-filters">
            <div class="notif-pills">
                <a href="{{ route('notifications.index', ['status' => 'all', 'type' => $selectedType ?: null]) }}"
                   class="notif-pill {{ $selectedStatus === 'all' ? 'is-active' : '' }}">Semua</a>
                <a href="{{ route('notifications.index', ['status' => 'unread', 'type' => $selectedType ?: null]) }}"
                   class="notif-pill {{ $selectedStatus === 'unread' ? 'is-active' : '' }}">Belum Dibaca ({{ $unreadCount }})</a>
                <a href="{{ route('notifications.index', ['status' => 'read', 'type' => $selectedType ?: null]) }}"
                   class="notif-pill {{ $selectedStatus === 'read' ? 'is-active' : '' }}">Sudah Dibaca</a>
            </div>

            <form method="GET" action="{{ route('notifications.index') }}" style="display: flex; gap: 8px; align-items: center;">
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
                <select name="type" onchange="this.form.submit()" aria-label="Filter tipe notifikasi" style="min-height: 40px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; background: white; font: inherit; font-size: 0.86rem;">
                    <option value="">Semua Tipe</option>
                    @foreach($typeLabels as $typeCode => $typeText)
                        <option value="{{ $typeCode }}" {{ $selectedType === $typeCode ? 'selected' : '' }}>
                            {{ $typeText }}
                        </option>
                    @endforeach
                </select>
                @if($selectedType || $selectedStatus !== 'all')
                    <a href="{{ route('notifications.index') }}" class="button button-outline" style="min-height: 40px; padding: 8px 12px; font-size: 0.84rem;">Reset</a>
                @endif
            </form>
        </div>

        <div class="notif-list">
            @forelse($notifications as $notification)
                @php
                    $isUnread = ! $notification->isRead();
                @endphp
                <article class="notif-item {{ $isUnread ? 'is-unread' : '' }}">
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                            <span class="tag {{ in_array($notification->type, ['JOIN_REQUEST', 'SCHEDULE_REMINDER'], true) ? 'tag-warn' : '' }}">
                                {{ $notification->typeLabel() }}
                            </span>
                            <span class="muted" style="font-size: 0.78rem;">
                                {{ $notification->created_at?->format('d M Y, H:i') }} WIB ({{ $notification->created_at?->diffForHumans() }})
                            </span>
                        </div>
                        <h3 style="font-size: 1rem; margin: 0 0 4px;">
                            @if($isUnread)<span class="notif-dot" aria-label="Belum dibaca"></span>@endif
                            {{ $notification->title ?: $notification->typeLabel() }}
                        </h3>
                        <p class="muted" style="margin: 0; font-size: 0.9rem; color: var(--ink);">{{ $notification->body }}</p>
                    </div>

                    <div class="notif-actions">
                        @if($notification->ref_id && $notification->ref_type)
                            <a href="{{ route('notifications.open', $notification) }}" class="button" style="min-height: 36px; padding: 6px 14px; font-size: 0.82rem;">
                                Buka
                            </a>
                        @endif
                        @if($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="button button-outline" style="min-height: 36px; padding: 6px 12px; font-size: 0.82rem;">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @else
                            <span class="muted" style="font-size: 0.78rem;">Dibaca</span>
                        @endif
                    </div>
                </article>
            @empty
                <div style="text-align: center; padding: 56px 20px; background: white; border-radius: 18px; border: 1px solid var(--border);">
                    <h3>Belum ada notifikasi</h3>
                    <p class="muted">Notifikasi terkait request join, pesan chat room, dan pengingat jadwal main akan muncul di sini.</p>
                    <a href="{{ route('rooms.index') }}" class="button" style="margin-top: 10px;">Jelajahi Open Room</a>
                </div>
            @endforelse
        </div>

        <div style="margin-top: 28px;">
            {{ $notifications->links() }}
        </div>
    </div>
</section>
@endsection

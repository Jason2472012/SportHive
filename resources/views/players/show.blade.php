@extends('layouts.template-home')

@section('title', 'Profil Pemain · ' . $player->name . ' · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 780px;">
        <div style="margin-bottom: 20px;">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('rooms.index') }}" style="color: var(--muted); font-size: 0.88rem;">
                &larr; Kembali
            </a>
        </div>

        <div class="card" style="padding: 28px; border-radius: 18px; background: white; margin-bottom: 22px;">
            <div style="display: flex; align-items: center; gap: 18px; flex-wrap: wrap;">
                <div style="width: 68px; height: 68px; border-radius: 999px; background: var(--soft); color: var(--primary); font-size: 1.7rem; font-weight: 800; display: grid; place-items: center; flex-shrink: 0;">
                    {{ strtoupper(mb_substr($player->name ?: 'P', 0, 1)) }}
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <p class="eyebrow" style="margin-bottom: 4px;">Profil Pemain</p>
                    <h1 style="font-size: 1.6rem; margin: 0 0 6px;">{{ $player->name }}</h1>
                    <p class="muted" style="margin: 0; font-size: 0.88rem;">
                        Bergabung sejak {{ $player->created_at?->format('M Y') ?? '-' }} · {{ $joinedRoomsCount }} sesi Open Room diikuti
                    </p>
                </div>
                <div style="padding: 14px 18px; border-radius: 14px; background: var(--soft); text-align: center; min-width: 130px;">
                    <div style="font-size: 1.35rem; font-weight: 800; color: var(--primary);">★ {{ number_format((float) ($player->rating_avg ?? 0), 1) }}</div>
                    <div class="muted" style="font-size: 0.8rem;">{{ (int) ($player->rating_count ?? 0) }} ulasan</div>
                </div>
            </div>
        </div>

        <div class="card" style="padding: 24px; border-radius: 18px; background: white; margin-bottom: 22px;">
            <h2 style="font-size: 1.1rem; margin: 0 0 14px;">Cabang Olahraga &amp; Skill Level</h2>
            @if($player->sportProfiles->isNotEmpty())
                <div style="display: grid; gap: 10px;">
                    @foreach($player->sportProfiles as $profile)
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; border: 1px solid var(--border); border-radius: 12px;">
                            <div>
                                <strong>{{ $profile->sport?->name ?? 'Olahraga' }}</strong>
                                @if($profile->is_favorite)
                                    <span class="tag" style="margin-left: 8px;">Favorit</span>
                                @endif
                            </div>
                            <span class="tag tag-warn">{{ $profile->skillLevel?->name ?? 'Belum diatur' }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="muted" style="margin: 0;">Pemain ini belum mengatur profil cabang olahraga dan skill level.</p>
            @endif
        </div>

        <div class="card" style="padding: 24px; border-radius: 18px; background: white;">
            <h2 style="font-size: 1.1rem; margin: 0 0 14px;">Ulasan Pasca-Pertandingan Terbaru</h2>
            @forelse($player->ratingsReceived as $rating)
                <div style="padding: 14px 0; border-bottom: 1px solid var(--border);">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 4px;">
                        <strong>{{ $rating->rater?->name ?? 'Pemain' }}</strong>
                        <span style="font-weight: 700; color: #b45309;">★ {{ $rating->stars }}/5</span>
                    </div>
                    <p class="muted" style="margin: 0 0 4px; font-size: 0.8rem;">
                        {{ $rating->room?->title ?? 'Sesi Bermain' }} · {{ $rating->created_at?->format('d M Y') ?? '-' }}
                    </p>
                    @if($rating->comment)
                        <p style="margin: 0; font-size: 0.9rem;">{{ $rating->comment }}</p>
                    @endif
                </div>
            @empty
                <p class="muted" style="margin: 0;">Belum ada ulasan dari pemain lain.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection

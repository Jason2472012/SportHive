@extends('layouts.template-home')

@section('title', 'Daftar Lapangan & Arena Olahraga · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container">
        <div class="section-heading" style="margin-bottom: 24px;">
            <div>
                <p class="eyebrow">Jelajahi Fasilitas</p>
                <h2>Pilih Lapangan Olahraga</h2>
                <p class="muted">Temukan lapangan terbaik dan pesan jadwal bermain secara langsung.</p>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="padding: 20px 24px; margin-bottom: 32px; border-radius: 16px;">
            <form action="{{ route('courts.index') }}" method="GET" style="display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end;">
                <div style="flex: 1; min-width: 200px;">
                    <label style="display: block; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Cabang Olahraga</label>
                    <select name="sport_id" style="width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; font: inherit;">
                        <option value="">Semua Olahraga</option>
                        @foreach($sports as $sport)
                            <option value="{{ $sport->id }}" {{ (string)$selectedSportId === (string)$sport->id ? 'selected' : '' }}>
                                {{ $sport->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="flex: 1; min-width: 200px;">
                    <label style="display: block; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Kota / Lokasi</label>
                    <input type="text" name="city" value="{{ $selectedCity }}" placeholder="Contoh: Bandung, Jakarta..." style="width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; font: inherit;">
                </div>

                <div>
                    <button type="submit" class="button" style="min-height: 44px; padding: 10px 24px;">Cari Lapangan</button>
                    @if($selectedSportId || $selectedCity)
                        <a href="{{ route('courts.index') }}" class="button button-outline" style="min-height: 44px; margin-left: 8px;">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Grid Lapangan -->
        <div class="card-grid">
            @forelse($courts as $court)
                <article class="card">
                    <div class="card-image" style="background: linear-gradient(135deg, #16834a, #0f5f37); color: white; min-height: 140px; display: grid; place-items: center; font-size: 1.25rem; font-weight: 800;">
                        {{ $court->sport->name ?? 'Sport' }}
                    </div>
                    <div class="card-body">
                        <div>
                            <span class="tag">{{ $court->sport->name ?? 'Olahraga' }}</span>
                        </div>
                        <h3 style="font-size: 1.15rem; font-weight: 700; margin: 4px 0;">{{ $court->name }}</h3>
                        <p class="meta" style="color: var(--muted); font-size: 0.85rem;">
                            <strong>{{ $court->venue->name ?? 'Venue' }}</strong> · {{ $court->venue->city ?? $court->venue->address ?? 'Kota' }}
                        </p>
                        <p class="meta" style="font-size: 0.8rem; margin: 4px 0 12px; color: var(--muted);">
                            Jam Operasional: {{ substr((string)$court->open_time, 0, 5) }} - {{ substr((string)$court->close_time, 0, 5) }} WIB
                        </p>
                        <div class="card-row">
                            <span class="price">Rp {{ number_format($court->hourly_rate > 0 ? $court->hourly_rate : 100000, 0, ',', '.') }} <small>/ jam</small></span>
                            <a class="button" href="{{ route('courts.show', $court->id) }}">Pesan Jadwal</a>
                        </div>
                    </div>
                </article>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; background: white; border-radius: 18px; border: 1px solid var(--border);">
                    <h3>Tidak ada lapangan yang sesuai filter</h3>
                    <p class="muted">Silakan pilih cabang olahraga atau kota lain.</p>
                </div>
            @endforelse
        </div>

        <div style="margin-top: 32px;">
            {{ $courts->links() }}
        </div>
    </div>
</section>
@endsection

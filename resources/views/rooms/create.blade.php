@extends('layouts.template-home')

@section('title', 'Buka Open Room · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section section-soft" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 760px;">
        <div style="margin-bottom: 20px;">
            <a href="{{ route('bookings.show', $booking) }}" style="color: var(--muted); font-size: 0.88rem; text-decoration: none;">&larr; Kembali ke Detail E-Tiket</a>
            <h1 style="font-size: 1.75rem; font-weight: 800; margin-top: 8px; margin-bottom: 4px;">Buka Open Room</h1>
            <p class="muted" style="margin: 0;">Ajak pemain lain bergabung ke jadwal lapangan yang sudah Anda pesan.</p>
        </div>

        <!-- Ringkasan Booking -->
        <div class="card" style="padding: 20px 24px; border-radius: 16px; margin-bottom: 24px; background: white;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
                <div>
                    <span class="tag">{{ $sport->name ?? 'Olahraga' }}</span>
                    <h2 style="font-size: 1.15rem; font-weight: 800; margin: 8px 0 4px;">{{ $court->venue->name ?? 'Venue' }} — {{ $court->name ?? 'Lapangan' }}</h2>
                    <p class="muted" style="margin: 0; font-size: 0.88rem;">
                        {{ $booking->booking_date ? $booking->booking_date->format('d M Y') : ($booking->slot?->start_at ? $booking->slot->start_at->format('d M Y') : '-') }}
                        ·
                        {{ $booking->start_time && $booking->end_time ? substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5) : ($booking->slot?->start_at ? $booking->slot->start_at->format('H:i') . ' - ' . $booking->slot->end_at->format('H:i') : '-') }} WIB
                    </p>
                </div>
                <div style="text-align: right;">
                    <span class="muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; display: block;">Kode Booking</span>
                    <strong style="font-family: monospace; color: var(--primary);">{{ $booking->booking_code ?? $booking->e_ticket_code ?? ('SH-' . $booking->id) }}</strong>
                </div>
            </div>
        </div>

        @if(session('error'))
            <div style="background: #fee2e2; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ session('error') }}
            </div>
        @endif

        <!-- Form Pembuatan Open Room -->
        <div class="card" style="padding: 28px; border-radius: 18px; background: white;">
            <form action="{{ route('rooms.store', $booking) }}" method="POST" style="display: grid; gap: 20px;">
                @csrf

                <div>
                    <label for="title" style="display: block; font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Judul Open Room *</label>
                    <input
                        id="title"
                        type="text"
                        name="title"
                        value="{{ old('title') }}"
                        placeholder="Contoh: Futsal Santai Malam Minggu"
                        required
                        maxlength="150"
                        style="width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; font: inherit;"
                    >
                    @error('title')
                        <p style="color: #dc2626; font-size: 0.82rem; margin: 6px 0 0;">{{ $message }}</p>
                    @enderror
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                    <div>
                        <label for="type" style="display: block; font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Tipe Permainan *</label>
                        <select
                            id="type"
                            name="type"
                            required
                            style="width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; font: inherit; background: white;"
                        >
                            <option value="FUN" {{ in_array(old('type', 'FUN'), ['FUN', 'FUN_MATCH']) ? 'selected' : '' }}>Fun Match (Santai)</option>
                            <option value="TOURNAMENT" {{ old('type') === 'TOURNAMENT' ? 'selected' : '' }}>Tournament (Kompetitif)</option>
                        </select>
                        @error('type')
                            <p style="color: #dc2626; font-size: 0.82rem; margin: 6px 0 0;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="additional_players" style="display: block; font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Kebutuhan Pemain Tambahan *</label>
                        <input
                            id="additional_players"
                            type="number"
                            name="additional_players"
                            value="{{ old('additional_players', 4) }}"
                            min="1"
                            max="50"
                            required
                            style="width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; font: inherit;"
                        >
                        <span class="muted" style="font-size: 0.78rem; display: block; margin-top: 4px;">Tidak termasuk Anda sebagai Organizer.</span>
                        @error('additional_players')
                            <p style="color: #dc2626; font-size: 0.82rem; margin: 6px 0 0;">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                    <div>
                        <label for="fee_per_person" style="display: block; font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Estimasi Patungan / Orang (Rp)</label>
                        <input
                            id="fee_per_person"
                            type="number"
                            name="fee_per_person"
                            value="{{ old('fee_per_person', 0) }}"
                            min="0"
                            step="1000"
                            placeholder="0"
                            style="width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; font: inherit;"
                        >
                        <span class="muted" style="font-size: 0.78rem; display: block; margin-top: 4px;">
                            Hanya bersifat informasi. Pembayaran patungan dilakukan <strong>di luar aplikasi</strong> (tunai/transfer langsung).
                        </span>
                        @error('fee_per_person')
                            <p style="color: #dc2626; font-size: 0.82rem; margin: 6px 0 0;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="skill_target_id" style="display: block; font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Target Skill Level</label>
                        <select
                            id="skill_target_id"
                            name="skill_target_id"
                            style="width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; font: inherit; background: white;"
                        >
                            <option value="">Semua Level (Bebas)</option>
                            @foreach($skillLevels as $level)
                                <option value="{{ $level->id }}" {{ (string) old('skill_target_id') === (string) $level->id ? 'selected' : '' }}>
                                    {{ $level->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('skill_target_id')
                            <p style="color: #dc2626; font-size: 0.82rem; margin: 6px 0 0;">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="description" style="display: block; font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 6px;">Catatan Teknis & Deskripsi</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        maxlength="2000"
                        placeholder="Contoh: Bawa jersey gelap & terang, datang 15 menit sebelum mulai, patungan dibayar cash di lokasi."
                        style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; font: inherit; resize: vertical;"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p style="color: #dc2626; font-size: 0.82rem; margin: 6px 0 0;">{{ $message }}</p>
                    @enderror
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; padding-top: 8px; border-top: 1px solid var(--border);">
                    <a href="{{ route('bookings.show', $booking) }}" class="button button-outline">Batal</a>
                    <button type="submit" class="button">Terbitkan Open Room</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

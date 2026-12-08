@extends('layouts.template-home')

@section('title', 'Detail Pemesanan ' . ($booking->e_ticket_code ?? $booking->booking_code) . ' · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 680px;">
        <div style="margin-bottom: 20px;">
            <a href="{{ route('bookings.index') }}" style="color: var(--muted); font-size: 0.88rem; text-decoration: none;">&larr; Kembali ke Pemesanan Saya</a>
            <h1 style="font-size: 1.75rem; font-weight: 800; margin-top: 8px; margin-bottom: 4px;">Detail E-Tiket Lapangan</h1>
        </div>

        @if(session('error'))
            <div style="background: #fee2e2; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ session('error') }}
            </div>
        @endif

        <div class="card" style="padding: 32px; border-radius: 20px; margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px dashed var(--border); padding-bottom: 20px; margin-bottom: 24px;">
                <div>
                    <span class="tag">{{ $booking->slot->court->sport->name ?? 'Olahraga' }}</span>
                    <h2 style="font-size: 1.4rem; font-weight: 800; margin: 8px 0 4px;">{{ $booking->slot->court->venue->name ?? 'Venue' }}</h2>
                    <p class="muted" style="margin: 0; font-size: 0.88rem;">{{ $booking->slot->court->name ?? 'Lapangan' }} · {{ $booking->slot->court->venue->address ?? '' }}</p>
                </div>
                <div style="text-align: right;">
                    <div class="muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Kode Tiket</div>
                    <div style="font-family: monospace; font-size: 1.1rem; font-weight: 800; color: var(--primary);">
                        {{ $booking->e_ticket_code ?? $booking->booking_code ?? ('SH-' . $booking->id) }}
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 24px;">
                <div>
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Tanggal Main</span>
                    <strong style="font-size: 1rem;">{{ $booking->booking_date ? $booking->booking_date->format('d M Y') : ($booking->slot?->start_at ? $booking->slot->start_at->format('d M Y') : '-') }}</strong>
                </div>
                <div>
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Waktu Bermain</span>
                    <strong style="font-size: 1rem;">
                        {{ $booking->start_time && $booking->end_time ? substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5) : ($booking->slot?->start_at && $booking->slot?->end_at ? $booking->slot->start_at->format('H:i') . ' - ' . $booking->slot->end_at->format('H:i') : '-') }} WIB
                    </strong>
                </div>
                <div>
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Nama Pemesan</span>
                    <strong>{{ $booking->user->name ?? 'Pelanggan' }}</strong>
                </div>
                <div>
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Status</span>
                    @if(in_array(strtolower($booking->status), ['paid', 'confirmed', 'completed']))
                        <span class="tag" style="background-color: #d1fae5; color: #065f46; font-weight: 700;">Terkonfirmasi (Lunas)</span>
                    @elseif(in_array(strtolower($booking->status), ['pending', 'pending_payment']))
                        <span class="tag tag-warn">Menunggu Pembayaran</span>
                    @else
                        <span class="tag">{{ strtoupper($booking->status) }}</span>
                    @endif
                </div>
            </div>

            <div style="background-color: var(--soft); border-radius: 12px; padding: 18px 20px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700;">Total Biaya Sewa</span>
                    <div style="font-size: 1.35rem; font-weight: 800; color: var(--primary);">
                        Rp {{ number_format($booking->gross_amount > 0 ? $booking->gross_amount : $booking->total_price, 0, ',', '.') }}
                    </div>
                </div>
                <div>
                    <span class="muted" style="font-size: 0.78rem;">Metode: {{ strtoupper($booking->payment_type ?? 'Midtrans') }}</span>
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
            <a href="{{ route('bookings.index') }}" class="button button-outline">Kembali ke Daftar Pemesanan</a>
            @if($booking->openRoom)
                <a href="{{ route('rooms.show', $booking->openRoom) }}" class="button">Lihat Open Room</a>
            @elseif(auth()->check() && (int) $booking->user_id === (int) auth()->id() && $booking->canOpenRoom())
                <a href="{{ route('rooms.create', $booking) }}" class="button">Buka Open Room</a>
            @endif
        </div>
    </div>
</section>
@endsection

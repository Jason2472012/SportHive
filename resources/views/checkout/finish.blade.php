@extends('layouts.template-home')

@section('title', 'Status Pembayaran · ' . config('app.name', 'SportHive'))

@section('content')
<div class="section" style="padding: 60px 0 100px;">
    <div class="container" style="max-width: 620px; text-align: center;">
        <div class="card" style="padding: 40px 32px; border-radius: 20px;">
            @if($booking->status === 'PAID' || request()->query('status') === 'success')
                <div style="width: 64px; height: 64px; border-radius: 50%; background-color: #d1fae5; color: #059669; display: grid; place-items: center; margin: 0 auto 20px; font-size: 1.8rem; font-weight: 800;">
                    ✓
                </div>
                <h1 style="font-size: 1.6rem; font-weight: 800; margin-bottom: 8px;">Pembayaran Berhasil!</h1>
                <p class="muted" style="margin-bottom: 24px;">Pemesanan lapangan Anda telah terkonfirmasi. Silakan tunjukkan e-tiket kepada pengelola venue saat jadwal bermain.</p>

                <div style="background-color: var(--soft); border-radius: 14px; padding: 20px; text-align: left; margin-bottom: 28px; font-size: 0.88rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span class="muted">Kode E-Tiket</span>
                        <strong style="font-family: monospace; font-size: 1rem; color: var(--primary);">{{ $booking->e_ticket_code ?? ('SH-' . $booking->id) }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span class="muted">Venue & Lapangan</span>
                        <strong>{{ $booking->slot->court->venue->name ?? 'Venue' }} - {{ $booking->slot->court->name ?? 'Lapangan' }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span class="muted">Jadwal</span>
                        <strong>{{ $booking->slot->start_at ? $booking->slot->start_at->format('d M Y H:i') : '-' }} WIB</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span class="muted">Total Bayar</span>
                        <strong style="color: var(--primary);">Rp {{ number_format($booking->gross_amount > 0 ? $booking->gross_amount : $booking->total_price, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; justify-content: center;">
                    <a href="{{ route('home') }}" class="button button-outline">Kembali ke Beranda</a>
                    <a href="{{ route('dashboard') }}" class="button">Dashboard Saya</a>
                </div>
            @else
                <div style="width: 64px; height: 64px; border-radius: 50%; background-color: #fef3c7; color: #d97706; display: grid; place-items: center; margin: 0 auto 20px; font-size: 1.6rem; font-weight: 800;">
                    !
                </div>
                <h1 style="font-size: 1.6rem; font-weight: 800; margin-bottom: 8px;">Menunggu Pembayaran</h1>
                <p class="muted" style="margin-bottom: 24px;">Silakan selesaikan pembayaran Anda melalui metode yang telah dipilih di Midtrans.</p>
                <div style="display: flex; gap: 12px; justify-content: center;">
                    <a href="{{ route('checkout.show', $booking->id) }}" class="button">Coba Bayar Lagi</a>
                    <a href="{{ route('home') }}" class="button button-outline">Kembali ke Beranda</a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

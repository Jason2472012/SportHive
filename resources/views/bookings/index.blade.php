@extends('layouts.template-home')

@section('title', 'Pemesanan Saya · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 960px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; flex-wrap: wrap; gap: 16px;">
            <div>
                <p class="eyebrow">Aktivitas Saya</p>
                <h1 style="font-size: 1.85rem; font-weight: 800; margin: 4px 0;">Riwayat & Jadwal Sewa Lapangan</h1>
                <p class="muted" style="margin: 0; font-size: 0.9rem;">Kelola tiket jadwal bermain dan status pembayaran sewa lapangan Anda.</p>
            </div>
            <a href="{{ route('courts.index') }}" class="button">+ Pesan Lapangan Baru</a>
        </div>

        @if(session('success'))
            <div style="background-color: #d1fae5; border: 1px solid #a7f3d0; color: #065f46; padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; font-size: 0.9rem;">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div style="background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; font-size: 0.9rem;">
                {{ session('error') }}
            </div>
        @endif

        <!-- Upcoming / Active Bookings -->
        <div style="margin-bottom: 40px;">
            <h2 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 16px;">Jadwal Aktif & Mendatang</h2>

            @forelse($upcomingBookings as $b)
                <div class="card" style="padding: 22px 26px; border-radius: 16px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                            <span class="tag">{{ $b->slot->court->sport->name ?? 'Sport' }}</span>
                            @if(in_array(strtolower($b->status), ['paid', 'confirmed', 'completed']))
                                <span class="tag" style="background-color: #d1fae5; color: #065f46;">Terkonfirmasi</span>
                            @elseif(in_array(strtolower($b->status), ['pending', 'pending_payment']))
                                <span class="tag tag-warn">Menunggu Pembayaran</span>
                            @endif
                            <span style="font-family: monospace; font-size: 0.8rem; color: var(--muted); font-weight: 700;">
                                {{ $b->booking_code ?? $b->order_number ?? ('SH-' . $b->id) }}
                            </span>
                        </div>

                        <h3 style="font-size: 1.15rem; font-weight: 700; margin: 4px 0 2px;">
                            {{ $b->slot->court->venue->name ?? 'Venue' }} - {{ $b->slot->court->name ?? 'Lapangan' }}
                        </h3>

                        <p class="meta" style="color: var(--muted); font-size: 0.85rem; margin: 0;">
                            Jadwal: <strong>{{ $b->booking_date ? $b->booking_date->format('d M Y') : ($b->slot?->start_at ? $b->slot->start_at->format('d M Y') : '-') }}</strong>
                            ({{ $b->start_time && $b->end_time ? substr($b->start_time, 0, 5) . ' - ' . substr($b->end_time, 0, 5) : ($b->slot?->start_at ? $b->slot->start_at->format('H:i') . ' - ' . $b->slot->end_at->format('H:i') : '') }} WIB)
                        </p>
                    </div>

                    <div style="text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                        <div style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">
                            Rp {{ number_format($b->gross_amount > 0 ? $b->gross_amount : $b->total_price, 0, ',', '.') }}
                        </div>

                        <div style="display: flex; gap: 8px;">
                            @if(in_array(strtolower($b->status), ['pending', 'pending_payment']))
                                <a href="{{ route('checkout.show', $b->booking_code ?? $b->id) }}" class="button" style="padding: 8px 18px; font-size: 0.85rem;">
                                    Bayar Sekarang
                                </a>
                                <form method="POST" action="{{ route('bookings.cancel', $b->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                                    @csrf
                                    <button type="submit" class="button button-outline" style="padding: 8px 14px; font-size: 0.85rem; color: #dc2626; border-color: #fca5a5;">
                                        Batalkan
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('bookings.show', $b->id) }}" class="button button-outline" style="padding: 8px 18px; font-size: 0.85rem;">
                                    Lihat E-Tiket
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="card" style="padding: 32px; text-align: center; border-radius: 16px; color: var(--muted);">
                    <p style="margin: 0;">Belum ada jadwal bermain aktif atau mendatang.</p>
                </div>
            @endforelse
        </div>

        <!-- Past / Cancelled Bookings -->
        <div>
            <h2 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 16px; color: var(--muted);">Riwayat Pemesanan Selesai / Dibatalkan</h2>

            @forelse($pastBookings as $b)
                <div class="card" style="padding: 16px 20px; border-radius: 14px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; opacity: 0.85; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                            <span class="tag">{{ $b->slot->court->sport->name ?? 'Sport' }}</span>
                            @if(strtolower($b->status) === 'cancelled')
                                <span class="tag" style="background-color: #fee2e2; color: #991b1b;">Dibatalkan</span>
                            @elseif(strtolower($b->status) === 'expired')
                                <span class="tag" style="background-color: #f1f5f9; color: #64748b;">Kadaluwarsa</span>
                            @else
                                <span class="tag" style="background-color: #f1f5f9; color: #334155;">Selesai</span>
                            @endif
                            <span style="font-size: 0.75rem; color: var(--muted);">{{ $b->booking_code ?? $b->order_number ?? ('SH-' . $b->id) }}</span>
                        </div>
                        <div style="font-weight: 700; font-size: 0.95rem;">
                            {{ $b->slot->court->venue->name ?? 'Venue' }} - {{ $b->slot->court->name ?? 'Lapangan' }}
                        </div>
                        <div class="muted" style="font-size: 0.8rem;">
                            {{ $b->booking_date ? $b->booking_date->format('d M Y') : ($b->slot?->start_at ? $b->slot->start_at->format('d M Y') : '-') }}
                        </div>
                    </div>
                    <div>
                        <span style="font-weight: 700; font-size: 0.95rem;">Rp {{ number_format($b->gross_amount > 0 ? $b->gross_amount : $b->total_price, 0, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <div class="card" style="padding: 24px; text-align: center; border-radius: 14px; color: var(--muted); font-size: 0.85rem;">
                    Belum ada riwayat pemesanan lama.
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection

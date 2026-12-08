@extends('layouts.template-home')

@section('title', 'Pembayaran Sewa Lapangan · ' . config('app.name', 'SportHive'))

@section('content')
<div class="section" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 760px;">
        <div style="margin-bottom: 24px;">
            <a href="{{ route('bookings.index') }}" style="color: var(--muted); font-size: 0.88rem; text-decoration: none;">&larr; Kembali ke Pemesanan Saya</a>
            <h1 style="font-size: 1.85rem; font-weight: 800; margin-top: 10px; margin-bottom: 4px;">Selesaikan Pembayaran</h1>
            <p class="muted" style="font-size: 0.95rem;">Lakukan pembayaran aman melalui Midtrans Snap Gateway.</p>
        </div>

        @if($errorMessage)
            <div style="background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                <strong>Perhatian:</strong> {{ $errorMessage }}
            </div>
        @endif

        <div class="card" style="padding: 28px; border-radius: 18px; margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid var(--border); padding-bottom: 18px; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <span class="tag">{{ $booking->slot->court->sport->name ?? 'Olahraga' }}</span>
                    <h2 style="font-size: 1.35rem; font-weight: 800; margin: 8px 0 4px;">{{ $booking->slot->court->venue->name ?? 'Venue SportHive' }}</h2>
                    <p class="muted" style="font-size: 0.85rem; margin: 0;">{{ $booking->slot->court->name ?? 'Lapangan' }} · {{ $booking->slot->court->venue->city ?? $booking->slot->court->venue->address ?? 'Kota' }}</p>
                </div>
                <div style="text-align: right;">
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em;">Nomor Booking</span>
                    <div style="font-family: monospace; font-size: 1rem; font-weight: 800; color: var(--primary);">
                        {{ $booking->booking_code ?? $booking->order_number ?? ('SH-' . $booking->id) }}
                    </div>
                </div>
            </div>

            <!-- Countdown Timer & Info -->
            @if(in_array(strtolower($booking->status), ['pending', 'pending_payment']) && $booking->expires_at && ! $booking->isExpired())
                <div style="background-color: #fffbeb; border: 1px solid #fef3c7; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div style="font-size: 0.85rem; color: #92400e; font-weight: 600;">
                        Selesaikan pembayaran sebelum slot dilepas otomatis:
                    </div>
                    <div id="countdown-timer" data-expire="{{ $booking->expires_at->toIso8601String() }}" style="font-family: monospace; font-size: 1.15rem; font-weight: 800; color: #b45309;">
                        --:--
                    </div>
                </div>
            @endif

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; font-size: 0.9rem;">
                <div>
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Jadwal Bermain</span>
                    <strong>{{ $booking->booking_date ? $booking->booking_date->format('d M Y') : ($booking->slot?->start_at ? $booking->slot->start_at->format('d M Y') : '-') }}</strong>
                    <div class="muted">
                        {{ $booking->start_time && $booking->end_time ? substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5) : ($booking->slot?->start_at ? $booking->slot->start_at->format('H:i') . ' - ' . $booking->slot->end_at->format('H:i') : '') }} WIB
                        ({{ $booking->duration_hours ?? 1 }} Jam)
                    </div>
                </div>
                <div>
                    <span class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 4px;">Penyewa</span>
                    <strong>{{ $booking->user->name ?? 'Pelanggan' }}</strong>
                    <div class="muted">{{ $booking->user->email ?? '-' }} · {{ $booking->user->phone ?? '-' }}</div>
                </div>
            </div>

            <div style="background-color: var(--soft); border-radius: 12px; padding: 18px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <div>
                    <span class="muted" style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700;">Total Biaya Sewa</span>
                    <div style="font-size: 1.6rem; font-weight: 800; color: var(--primary);">
                        Rp {{ number_format($booking->gross_amount > 0 ? $booking->gross_amount : $booking->total_price, 0, ',', '.') }}
                    </div>
                </div>
                <div>
                    @if(in_array(strtolower($booking->status), ['paid', 'confirmed', 'completed']))
                        <span class="tag" style="background-color: #d1fae5; color: #065f46; font-size: 0.85rem; padding: 8px 18px;">LUNAS / TERKONFIRMASI</span>
                    @elseif($booking->isExpired())
                        <span class="tag" style="background-color: #f1f5f9; color: #64748b; font-size: 0.85rem; padding: 8px 18px;">KADALUWARSA</span>
                    @elseif(strtolower($booking->status) === 'cancelled')
                        <span class="tag tag-warn" style="font-size: 0.85rem; padding: 8px 18px;">DIBATALKAN</span>
                    @else
                        <button type="button" id="pay-button" class="button" style="font-size: 0.95rem; padding: 12px 28px;">
                            Bayar Sekarang (Midtrans)
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="muted" style="font-size: 0.8rem; text-align: center;">
            Pembayaran diamankan secara otomatis oleh <strong>Midtrans Payment Gateway</strong> (QRIS, GoPay, Virtual Account Bank, Kartu Kredit).
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(in_array(strtolower($booking->status), ['pending', 'pending_payment']) && ! $booking->isExpired() && $snapToken)
    <script src="{{ $snapScriptUrl }}" data-client-key="{{ $clientKey }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const payButton = document.getElementById('pay-button');
            const snapToken = "{{ $snapToken }}";
            const bookingCode = "{{ $booking->booking_code ?? $booking->id }}";
            const finishUrl = "{{ route('checkout.finish', $booking->booking_code ?? $booking->id) }}";
            const detailUrl = "{{ route('bookings.show', $booking->id) }}";

            function triggerSnap() {
                if (!snapToken) return;
                window.snap.pay(snapToken, {
                    onSuccess: function (result) {
                        window.location.href = finishUrl + '?status=success&order_id=' + (result.order_id || bookingCode);
                    },
                    onPending: function (result) {
                        window.location.href = finishUrl + '?status=pending&order_id=' + (result.order_id || bookingCode);
                    },
                    onError: function (result) {
                        alert('Pembayaran gagal atau dibatalkan.');
                        window.location.reload();
                    },
                    onClose: function () {
                        // Keep on page with Pay button available
                    }
                });
            }

            if (payButton && snapToken) {
                payButton.addEventListener('click', triggerSnap);

                // Auto-trigger on initial page load for smooth UX
                @if(request()->query('auto') !== '0')
                    setTimeout(triggerSnap, 600);
                @endif
            }

            // Countdown timer
            const timerEl = document.getElementById('countdown-timer');
            if (timerEl) {
                const expireTime = new Date(timerEl.dataset.expire).getTime();
                const interval = setInterval(function () {
                    const now = new Date().getTime();
                    const distance = expireTime - now;

                    if (distance <= 0) {
                        clearInterval(interval);
                        timerEl.innerText = 'Waktu Habis';
                        window.location.reload();
                    } else {
                        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                        timerEl.innerText = (minutes < 10 ? '0' : '') + minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
                    }
                }, 1000);
            }
        });
    </script>
@endif
@endpush

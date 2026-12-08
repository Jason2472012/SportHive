@extends('layouts.template-home')

@section('title', 'Jadwal ' . $court->name . ' · ' . config('app.name', 'SportHive'))

@section('content')
<section class="section" style="padding: 40px 0 80px;">
    <div class="container" style="max-width: 980px;">
        <div style="margin-bottom: 24px;">
            <a href="{{ route('courts.index') }}" style="color: var(--muted); text-decoration: none; font-size: 0.88rem;">&larr; Kembali ke Daftar Lapangan</a>
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-top: 10px; flex-wrap: wrap; gap: 16px;">
                <div>
                    <span class="tag">{{ $court->sport->name ?? 'Olahraga' }}</span>
                    <h1 style="font-size: 2rem; font-weight: 800; margin: 8px 0 4px;">{{ $court->name }}</h1>
                    <p class="muted" style="font-size: 0.95rem;">
                        <strong>{{ $court->venue->name ?? 'Venue' }}</strong> · {{ $court->venue->address ?? '' }} ({{ $court->venue->city ?? '' }})
                    </p>
                </div>
                <div style="text-align: right;">
                    <span class="muted" style="font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Tarif Sewa</span>
                    <div style="font-size: 1.6rem; font-weight: 800; color: var(--primary);">
                        Rp {{ number_format($court->hourly_rate > 0 ? $court->hourly_rate : 100000, 0, ',', '.') }} <small style="font-size: 0.85rem; color: var(--muted); font-weight: 500;">/ jam</small>
                    </div>
                </div>
            </div>
        </div>

        @if(session('error'))
            <div style="background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem;">
                {{ session('error') }}
            </div>
        @endif

        <div style="display: grid; grid-template-columns: 2fr 1.2fr; gap: 28px; align-items: start;">
            <!-- Left: Schedule & Slot Selector -->
            <div class="card" style="padding: 24px; border-radius: 18px;">
                <!-- Date Selector -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 2px;">Pilih Tanggal Bermain</h3>
                        <p class="muted" style="font-size: 0.8rem; margin: 0;">Pilih hari untuk memuat jadwal slot per jam</p>
                    </div>
                    <form method="GET" action="{{ route('courts.show', $court->id) }}">
                        <input type="date" name="date" value="{{ $selectedDate }}" min="{{ date('Y-m-d') }}" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; font: inherit; font-size: 0.9rem; font-weight: 600;">
                    </form>
                </div>

                <!-- Legend -->
                <div style="display: flex; gap: 16px; margin-bottom: 20px; font-size: 0.78rem; font-weight: 600; color: var(--muted);">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 14px; height: 14px; border-radius: 4px; background-color: #e1f4e7; border: 1px solid #bbf7d0; display: inline-block;"></span>
                        Tersedia
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 14px; height: 14px; border-radius: 4px; background-color: var(--primary); display: inline-block;"></span>
                        Dipilih
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="width: 14px; height: 14px; border-radius: 4px; background-color: #f1f5f9; border: 1px solid #cbd5e1; display: inline-block;"></span>
                        Terisi / Lewat
                    </div>
                </div>

                <!-- Slots Grid -->
                <form id="booking-form" method="POST" action="{{ route('bookings.store') }}">
                    @csrf
                    <input type="hidden" name="court_id" value="{{ $court->id }}">
                    <input type="hidden" name="booking_date" value="{{ $selectedDate }}">

                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; margin-bottom: 24px;">
                        @foreach($slots as $slot)
                            @if($slot['is_available'])
                                <label class="slot-item" style="cursor: pointer; display: flex; flex-direction: column; padding: 12px; border: 1px solid #bbf7d0; background-color: #f0fdf4; border-radius: 12px; transition: all 0.15s ease;">
                                    <input type="checkbox" name="slots[]" value="{{ $slot['start_time'] }}" data-price="{{ $slot['price'] }}" data-time="{{ $slot['start_time'] }}-{{ $slot['end_time'] }}" style="display: none;" onchange="updateSelection()">
                                    <span style="font-size: 0.95rem; font-weight: 800; color: var(--ink);">{{ $slot['start_time'] }} - {{ $slot['end_time'] }}</span>
                                    <span style="font-size: 0.75rem; color: var(--primary-dark); font-weight: 700; margin-top: 4px;">Rp {{ number_format($slot['price'], 0, ',', '.') }}</span>
                                </label>
                            @else
                                <div style="display: flex; flex-direction: column; padding: 12px; border: 1px solid #e2e8f0; background-color: #f8fafc; border-radius: 12px; opacity: 0.65;">
                                    <span style="font-size: 0.95rem; font-weight: 700; color: #94a3b8;">{{ $slot['start_time'] }} - {{ $slot['end_time'] }}</span>
                                    <span style="font-size: 0.72rem; color: #ef4444; font-weight: 600; margin-top: 4px;">{{ $slot['reason'] ?? 'Tidak Tersedia' }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <!-- Action triggered from Summary Sidebar -->
                </form>
            </div>

            <!-- Right: Live Booking Summary -->
            <div class="card" style="padding: 24px; border-radius: 18px; position: sticky; top: 90px;">
                <h3 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 14px;">Ringkasan Pesanan</h3>

                <div style="font-size: 0.88rem; margin-bottom: 18px; border-bottom: 1px solid var(--border); padding-bottom: 14px;">
                    <div class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; margin-bottom: 2px;">Tanggal</div>
                    <strong>{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('l, d F Y') }}</strong>
                </div>

                <div style="font-size: 0.88rem; margin-bottom: 18px; border-bottom: 1px solid var(--border); padding-bottom: 14px;">
                    <div class="muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; margin-bottom: 2px;">Slot Jam Dipilih</div>
                    <div id="selected-slots-display" style="font-weight: 700; color: var(--primary); margin-top: 4px;">
                        Belum ada slot dipilih
                    </div>
                    <div id="selection-warning" style="font-size: 0.75rem; color: #dc2626; margin-top: 4px; display: none;">
                        Perhatian: Slot harus berurutan.
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 6px;">
                        <span class="muted">Durasi</span>
                        <span id="duration-display">0 Jam</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 1.1rem; font-weight: 800;">
                        <span>Total Tagihan</span>
                        <span id="total-price-display" style="color: var(--primary);">Rp 0</span>
                    </div>
                </div>

                @auth
                    <button type="button" id="submit-booking-btn" class="button" style="width: 100%;" disabled onclick="document.getElementById('booking-form').submit()">
                        Lanjut ke Pembayaran
                    </button>
                @else
                    <a href="{{ route('login') }}" class="button" style="width: 100%; text-align: center;">
                        Masuk untuk Memesan
                    </a>
                    <p class="muted" style="font-size: 0.75rem; text-align: center; margin-top: 8px;">Silakan login terlebih dahulu untuk checkout.</p>
                @endauth
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    function updateSelection() {
        const checkboxes = Array.from(document.querySelectorAll('input[name="slots[]"]:checked'));
        const labels = document.querySelectorAll('.slot-item');

        labels.forEach(label => {
            const cb = label.querySelector('input[type="checkbox"]');
            if (cb.checked) {
                label.style.backgroundColor = 'var(--primary)';
                label.style.borderColor = 'var(--primary-dark)';
                label.querySelector('span:first-of-type').style.color = '#ffffff';
                label.querySelector('span:last-of-type').style.color = '#dcfce7';
            } else {
                label.style.backgroundColor = '#f0fdf4';
                label.style.borderColor = '#bbf7d0';
                label.querySelector('span:first-of-type').style.color = 'var(--ink)';
                label.querySelector('span:last-of-type').style.color = 'var(--primary-dark)';
            }
        });

        const selectedHours = checkboxes.map(cb => parseInt(cb.value.split(':')[0])).sort((a,b) => a - b);
        let isContiguous = true;
        for (let i = 0; i < selectedHours.length - 1; i++) {
            if (selectedHours[i + 1] !== selectedHours[i] + 1) {
                isContiguous = false;
                break;
            }
        }

        const count = checkboxes.length;
        let totalPrice = 0;
        checkboxes.forEach(cb => {
            totalPrice += parseFloat(cb.dataset.price);
        });

        const displayEl = document.getElementById('selected-slots-display');
        const durationEl = document.getElementById('duration-display');
        const priceEl = document.getElementById('total-price-display');
        const btn = document.getElementById('submit-booking-btn');
        const warn = document.getElementById('selection-warning');

        if (count === 0) {
            displayEl.innerText = 'Belum ada slot dipilih';
            durationEl.innerText = '0 Jam';
            priceEl.innerText = 'Rp 0';
            if (btn) btn.disabled = true;
            warn.style.display = 'none';
        } else {
            const firstHour = selectedHours[0];
            const lastHour = selectedHours[selectedHours.length - 1] + 1;
            const rangeStr = (firstHour < 10 ? '0' + firstHour : firstHour) + ':00 - ' + (lastHour < 10 ? '0' + lastHour : lastHour) + ':00 WIB';

            displayEl.innerText = rangeStr + ' (' + count + ' jam)';
            durationEl.innerText = count + ' Jam';
            priceEl.innerText = 'Rp ' + totalPrice.toLocaleString('id-ID');

            if (!isContiguous) {
                warn.style.display = 'block';
                if (btn) btn.disabled = true;
            } else {
                warn.style.display = 'none';
                if (btn) btn.disabled = false;
            }
        }
    }
</script>
@endpush
@endsection

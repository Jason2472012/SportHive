@extends('layouts.auth', ['title' => 'Registrasi Berhasil'])

@section('content')
    <style>
        .success-card {
            width: min(100%, 520px);
            text-align: center;
        }
        .success-icon {
            display: grid;
            place-items: center;
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: linear-gradient(135deg, #d7f3e1, #b7ebc9);
            color: #156e45;
            box-shadow: 0 12px 28px rgb(24 116 77 / 18%);
            animation: popIn .35s cubic-bezier(.16, 1, .3, 1);
        }
        .success-summary {
            margin: 22px 0;
            padding: 16px 18px;
            border: 1px solid #dfeae2;
            border-radius: 14px;
            background: #f8fbf9;
            text-align: left;
        }
        .summary-label {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #5d6e64;
            margin-bottom: 10px;
        }
        .skill-chip-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .skill-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #e2f3e8;
            color: #176242;
            font-size: 12.5px;
            font-weight: 700;
        }
        .action-row {
            display: grid;
            gap: 10px;
            margin-top: 8px;
        }
        .btn-secondary-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            border: 1px solid #d9e1da;
            border-radius: 11px;
            background: #fff;
            color: #35443b;
            font-size: 13.5px;
            font-weight: 650;
            text-decoration: none;
        }
        .btn-secondary-link:hover {
            background: #f6faf7;
            text-decoration: none;
        }
        @keyframes popIn {
            from {
                opacity: 0;
                transform: scale(.75);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
    </style>

    <section class="card success-card" aria-labelledby="page-title">
        <div class="brand" style="justify-content: center; margin-bottom: 22px;">
            <span class="brand-mark">S</span>{{ config('app.name', 'Sports Booking') }}
        </div>

        <div class="success-icon" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>

        <h1 id="page-title">Akun berhasil dibuat!</h1>
        <p class="intro" style="margin-bottom: 0;">
            Selamat datang, <strong>{{ $user->name }}</strong>. Akun pemain Anda (<strong>{{ $user->email }}</strong>) sudah aktif dan siap digunakan.
        </p>

        @if($user->sportProfiles->isNotEmpty())
            <div class="success-summary">
                <div class="summary-label">Cabang Olahraga &amp; Skill Level Tersimpan</div>
                <div class="skill-chip-list">
                    @foreach($user->sportProfiles as $sp)
                        <span class="skill-chip">
                            {{ $sp->sport->name ?? 'Olahraga' }} · {{ $sp->skillLevel->name ?? '-' }}
                            @if($sp->is_favorite) ★ @endif
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="action-row">
            <a href="{{ route('dashboard') }}" class="button" style="display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">
                Lanjut ke Dashboard &rarr;
            </a>
            <a href="{{ route('home') }}" class="btn-secondary-link">
                Jelajahi Beranda SportHive
            </a>
        </div>
    </section>
@endsection

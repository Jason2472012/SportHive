@extends('layouts.auth', ['title' => 'Dashboard'])

@section('content')
    <section class="card dashboard" aria-labelledby="page-title">
        <div class="dashboard-head">
            <div>
                <div class="brand"><span class="brand-mark">S</span>{{ config('app.name', 'Sports Booking') }}</div>
                <h1 id="page-title">Halo, {{ auth()->user()->name }}</h1>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout" type="submit">Keluar</button>
            </form>
        </div>
        <p>Anda berhasil masuk ke akun.</p>
        <span class="role">{{ str_replace('_', ' ', strtolower(auth()->user()->role)) }}</span>
        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px;">
            <a href="{{ route('courts.index') }}" style="padding: 10px 16px; border-radius: 10px; background: #16834a; color: white; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Cari Lapangan</a>
            <a href="{{ route('bookings.index') }}" style="padding: 10px 16px; border-radius: 10px; border: 1px solid #d1d5db; color: #14251c; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Pemesanan Saya</a>
            <a href="{{ route('rooms.index') }}" style="padding: 10px 16px; border-radius: 10px; border: 1px solid #d1d5db; color: #14251c; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Jelajahi Open Room</a>
            <a href="{{ route('notifications.index') }}" style="padding: 10px 16px; border-radius: 10px; border: 1px solid #d1d5db; color: #14251c; text-decoration: none; font-weight: 600; font-size: 0.9rem;">
                Notifikasi
                @if(($navUnreadNotificationsCount ?? 0) > 0)
                    <span style="display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 999px; background: #dc2626; color: white; font-size: 0.75rem;">{{ $navUnreadNotificationsCount }}</span>
                @endif
            </a>
        </div>
    </section>
@endsection

@extends('layouts.template-home')

@section('title', 'Kelola Profil Pemain · ' . config('app.name', 'SportHive'))

@push('styles')
<style>
    .profile-wrap {
        padding: 40px 0 80px;
    }
    .profile-header-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        padding: 26px 28px;
        margin-bottom: 24px;
        border: 1px solid var(--border);
        border-radius: 20px;
        background: linear-gradient(135deg, #f3faf5, #ffffff);
        box-shadow: var(--shadow);
    }
    .profile-identity {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }
    .avatar-circle {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #b9e4c9;
        background: #e1f4e7;
        color: var(--primary-dark);
        display: grid;
        place-items: center;
        font-size: 1.6rem;
        font-weight: 800;
        flex-shrink: 0;
    }
    .profile-grid {
        display: grid;
        grid-template-columns: 1.05fr 1fr;
        gap: 24px;
        align-items: start;
    }
    .panel-card {
        padding: 26px 28px;
        border: 1px solid var(--border);
        border-radius: 20px;
        background: #ffffff;
        box-shadow: var(--shadow);
    }
    .panel-card h2 {
        font-size: 1.25rem;
        margin-bottom: 4px;
    }
    .form-stack {
        display: grid;
        gap: 15px;
        margin-top: 18px;
    }
    .form-field label {
        display: block;
        margin-bottom: 6px;
        font-size: 0.82rem;
        font-weight: 750;
        color: var(--ink);
    }
    .form-field input[type="text"],
    .form-field input[type="email"],
    .form-field input[type="password"],
    .form-field input[type="file"] {
        width: 100%;
        min-height: 44px;
        padding: 9px 12px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: #fff;
        color: var(--ink);
        font: inherit;
        font-size: 0.92rem;
    }
    .form-field input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgb(22 131 74 / 12%);
    }
    .divider-title {
        margin-top: 8px;
        padding-top: 16px;
        border-top: 1px solid var(--border);
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--ink);
    }
    .skill-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        padding: 15px 16px;
        border: 1.5px solid var(--border);
        border-radius: 14px;
        background: #fafcfa;
    }
    .skill-item + .skill-item {
        margin-top: 12px;
    }
    .skill-item-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .sport-badge-icon {
        display: grid;
        place-items: center;
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: #e1f4e7;
        color: var(--primary-dark);
        font-weight: 850;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .skill-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .btn-sm {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 36px;
        padding: 6px 14px;
        border-radius: 10px;
        border: 1px solid transparent;
        font: inherit;
        font-size: 0.84rem;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s, border-color .15s;
    }
    .btn-edit-skill {
        background: #eef8f1;
        border-color: #bfe4cb;
        color: var(--primary-dark);
    }
    .btn-edit-skill:hover {
        background: #dcf2e3;
    }
    .btn-delete {
        background: #fff4f2;
        border-color: #f3c5c0;
        color: #b42318;
    }
    .btn-delete:hover {
        background: #fee4e2;
    }
    .add-sport-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        margin-top: 12px;
    }
    .btn-add-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 38px;
        padding: 7px 14px;
        border: 1.5px dashed #8bc7a3;
        border-radius: 999px;
        background: #f5fbf7;
        color: var(--primary-dark);
        font: inherit;
        font-size: 0.86rem;
        font-weight: 750;
        cursor: pointer;
        transition: background .15s, border-color .15s, transform .15s;
    }
    .btn-add-chip:hover {
        background: #e3f5e9;
        border-style: solid;
        border-color: var(--primary);
        transform: translateY(-1px);
    }
    .alert-success {
        background: #d1fae5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        padding: 13px 18px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-size: 0.92rem;
    }
    .alert-error {
        background: #fee2e2;
        border: 1px solid #fca5a5;
        color: #991b1b;
        padding: 13px 18px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-size: 0.92rem;
    }

    /* Custom Pop-up Modals */
    .sh-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: grid;
        place-items: center;
        padding: 18px;
        background: rgb(15 32 22 / 55%);
        backdrop-filter: blur(5px);
        opacity: 0;
        pointer-events: none;
        transition: opacity .2s ease;
    }
    .sh-modal-overlay.is-open {
        opacity: 1;
        pointer-events: auto;
    }
    .sh-modal-box {
        width: min(100%, 440px);
        border: 1px solid var(--border);
        border-radius: 22px;
        background: #fff;
        box-shadow: 0 28px 80px rgb(10 28 18 / 28%);
        overflow: hidden;
        transform: translateY(10px) scale(.97);
        transition: transform .22s cubic-bezier(.16, 1, .3, 1);
    }
    .sh-modal-overlay.is-open .sh-modal-box {
        transform: translateY(0) scale(1);
    }
    .sh-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 15px;
        border-bottom: 1px solid #edf2ee;
        background: linear-gradient(135deg, #f3faf5, #ffffff);
    }
    .sh-modal-close {
        display: grid;
        place-items: center;
        width: 32px;
        height: 32px;
        border: 1px solid #dfe7e0;
        border-radius: 50%;
        background: #fff;
        color: #4b5b52;
        font-size: 18px;
        cursor: pointer;
    }
    .sh-modal-close:hover {
        background: #f2f5f2;
    }
    .sh-modal-body {
        padding: 20px 22px;
    }
    .sh-modal-foot {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 14px 22px 20px;
        border-top: 1px solid #edf2ee;
    }
    .level-options {
        display: grid;
        gap: 10px;
    }
    .level-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        padding: 13px 15px;
        border: 1.5px solid #dce5dd;
        border-radius: 14px;
        background: #fafcfa;
        text-align: left;
        font: inherit;
        cursor: pointer;
        transition: border-color .15s, background .15s;
    }
    .level-card:hover {
        border-color: #79bc98;
        background: #f4faf6;
    }
    .level-card.is-selected {
        border-color: var(--primary);
        background: #eaf7ef;
        box-shadow: 0 0 0 3px rgb(22 131 74 / 12%);
    }
    .level-name {
        font-size: 0.95rem;
        font-weight: 750;
        color: var(--ink);
    }
    .level-desc {
        font-size: 0.78rem;
        color: var(--muted);
        margin-top: 2px;
    }
    .level-stars {
        font-size: 0.85rem;
        color: #d97706;
        font-weight: 700;
        letter-spacing: 1px;
        white-space: nowrap;
    }
    .fav-toggle-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 14px;
        padding: 12px 14px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: #f9fbf9;
        cursor: pointer;
    }
    .danger-circle {
        display: grid;
        place-items: center;
        width: 56px;
        height: 56px;
        margin: 0 auto 14px;
        border-radius: 50%;
        background: #fee4e2;
        color: #b42318;
    }
    .btn-modal-ghost {
        min-height: 42px;
        padding: 0 18px;
        border: 1px solid #d9e1da;
        border-radius: 11px;
        background: #fff;
        color: #35443b;
        font: inherit;
        font-size: 0.9rem;
        font-weight: 650;
        cursor: pointer;
    }
    .btn-modal-primary {
        min-height: 42px;
        padding: 0 20px;
        border: 0;
        border-radius: 11px;
        background: var(--primary);
        color: #fff;
        font: inherit;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-modal-primary:hover {
        background: var(--primary-dark);
    }
    .btn-modal-danger {
        min-height: 42px;
        padding: 0 20px;
        border: 0;
        border-radius: 11px;
        background: #d92d20;
        color: #fff;
        font: inherit;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-modal-danger:hover {
        background: #b42318;
    }
    @media (max-width: 900px) {
        .profile-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<section class="profile-wrap">
    <div class="container" style="max-width: 1060px;">
        <div class="profile-header-card">
            <div class="profile-identity">
                @if($user->photo_url)
                    <img src="{{ $user->photo_url }}" alt="Foto {{ $user->name }}" class="avatar-circle">
                @else
                    <div class="avatar-circle">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                @endif

                <div>
                    <p class="eyebrow" style="margin-bottom: 2px;">Kelola Profil Pemain</p>
                    <h1 style="font-size: 1.65rem; font-weight: 850; margin: 0 0 4px;">{{ $user->name }}</h1>
                    <p class="meta" style="margin: 0 0 8px;">{{ $user->email }} @if($user->phone) · {{ $user->phone }} @endif</p>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <span class="tag">{{ str_replace('_', ' ', $user->role) }}</span>
                        <span class="tag tag-warn">
                            ★ {{ number_format((float) $user->rating_avg, 2) }} ({{ $user->rating_count }} ulasan)
                        </span>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="{{ route('dashboard') }}" class="button button-outline" style="min-height: 40px; padding: 8px 16px;">Dashboard</a>
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn-sm btn-delete" style="min-height: 40px; border-radius: 999px; padding: 8px 18px;">Logout</button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert-error" role="alert">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="profile-grid">
            <!-- Form Profil Pemain -->
            <div class="panel-card">
                <h2>Informasi Akun &amp; Keamanan</h2>
                <p class="muted" style="font-size: 0.88rem; margin-bottom: 0;">Perbarui data diri, foto profil, atau ubah password akun Anda.</p>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="form-stack">
                    @csrf
                    @method('PUT')

                    <div class="form-field">
                        <label for="name">Nama Lengkap *</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
                        @error('name') <small style="color: #b42318;">{{ $message }}</small> @enderror
                    </div>

                    <div class="form-field">
                        <label for="email">Email *</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            maxlength="150"
                            pattern="^[^\s@]+@([A-Za-z0-9-]+\.)+[A-Za-z]{2,}$"
                            required
                        >
                        <small id="email-live-error" style="color: #b42318; display: none; margin-top: 4px;"></small>
                        @error('email') <small style="color: #b42318;">{{ $message }}</small> @enderror
                    </div>

                    <div class="form-field">
                        <label for="phone">Nomor Telepon / WhatsApp</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20" placeholder="081234567890">
                        @error('phone') <small style="color: #b42318;">{{ $message }}</small> @enderror
                    </div>

                    <div class="form-field">
                        <label for="photo">Foto Profil (JPG, PNG, WEBP · maks 3 MB)</label>
                        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                        @error('photo') <small style="color: #b42318;">{{ $message }}</small> @enderror

                        @if($user->photo_url)
                            <label style="display: inline-flex; align-items: center; gap: 7px; margin-top: 8px; font-weight: 600; font-size: 0.84rem; color: #69786f; cursor: pointer;">
                                <input type="checkbox" name="remove_photo" value="1">
                                Hapus foto profil saat ini
                            </label>
                        @endif
                    </div>

                    <div class="divider-title">Ubah Password (Opsional)</div>

                    <div class="form-field">
                        <label for="current_password">Password Saat Ini</label>
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" placeholder="Isi hanya jika ingin ganti password">
                        @error('current_password') <small style="color: #b42318;">{{ $message }}</small> @enderror
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div class="form-field">
                            <label for="password">Password Baru</label>
                            <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" placeholder="Min. 8 karakter">
                            @error('password') <small style="color: #b42318;">{{ $message }}</small> @enderror
                        </div>
                        <div class="form-field">
                            <label for="password_confirmation">Konfirmasi Password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" placeholder="Ulangi password baru">
                        </div>
                    </div>

                    <button type="submit" class="button" style="width: 100%; margin-top: 6px;">Simpan Perubahan Profil</button>
                </form>
            </div>

            <!-- Kelola Skill Level Olahraga -->
            <div class="panel-card">
                <h2>Skill Level Olahraga (Self-Rating)</h2>
                <p class="muted" style="font-size: 0.88rem; margin-bottom: 16px;">Klik <strong>Ubah Skill</strong> untuk memilih level lewat pop-up interaktif, atau hapus cabang olahraga yang tidak diikuti.</p>

                @forelse($sportProfiles as $profile)
                    @php
                        $sportLevels = ($profile->sport?->skillLevels ?? collect())->map(fn ($l) => [
                            'id' => $l->id,
                            'name' => $l->name,
                            'order' => $l->level_order,
                        ])->values();
                    @endphp
                    <div class="skill-item">
                        <div class="skill-item-left">
                            <div class="sport-badge-icon">{{ strtoupper(mb_substr($profile->sport->name ?? 'S', 0, 1)) }}</div>
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <strong style="font-size: 1rem;">{{ $profile->sport->name ?? 'Olahraga' }}</strong>
                                    @if($profile->is_favorite)
                                        <span class="tag">★ Favorit</span>
                                    @endif
                                </div>
                                <div style="margin-top: 4px;">
                                    <span class="tag tag-warn">{{ $profile->skillLevel->name ?? 'Belum diatur' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="skill-actions">
                            <button
                                type="button"
                                class="btn-sm btn-edit-skill"
                                data-open-skill-modal
                                data-mode="edit"
                                data-action="{{ route('profile.sports.update', $profile->sport_id) }}"
                                data-sport-id="{{ $profile->sport_id }}"
                                data-sport-name="{{ $profile->sport->name ?? 'Olahraga' }}"
                                data-current-level-id="{{ $profile->skill_level_id }}"
                                data-is-favorite="{{ $profile->is_favorite ? '1' : '0' }}"
                                data-levels='@json($sportLevels)'
                            >
                                Ubah Skill
                            </button>

                            <button
                                type="button"
                                class="btn-sm btn-delete"
                                data-open-delete-modal
                                data-action="{{ route('profile.sports.destroy', $profile->sport_id) }}"
                                data-sport-name="{{ $profile->sport->name ?? 'Olahraga' }}"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                @empty
                    <div style="padding: 20px; border: 1px dashed var(--border); border-radius: 12px; text-align: center; color: var(--muted); font-size: 0.9rem;">
                        Belum ada cabang olahraga di profil Anda. Tambahkan cabang olahraga di bawah ini.
                    </div>
                @endforelse

                @if($availableSports->isNotEmpty())
                    <div class="divider-title" style="margin-top: 22px;">Tambah Cabang Olahraga Baru</div>
                    <p class="muted" style="font-size: 0.85rem; margin: 4px 0 0;">Pilih cabang olahraga di bawah untuk mengatur skill level awal Anda:</p>

                    <div class="add-sport-chips">
                        @foreach($availableSports as $sport)
                            @php
                                $addLevels = $sport->skillLevels->map(fn ($l) => [
                                    'id' => $l->id,
                                    'name' => $l->name,
                                    'order' => $l->level_order,
                                ])->values();
                            @endphp
                            <button
                                type="button"
                                class="btn-add-chip"
                                data-open-skill-modal
                                data-mode="add"
                                data-action="{{ route('profile.sports.store') }}"
                                data-sport-id="{{ $sport->id }}"
                                data-sport-name="{{ $sport->name }}"
                                data-current-level-id="{{ $sport->skillLevels->first()?->id }}"
                                data-is-favorite="0"
                                data-levels='@json($addLevels)'
                            >
                                + {{ $sport->name }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<!-- Pop-up Custom: Ubah / Tambah Skill Level -->
<div class="sh-modal-overlay" id="profileSkillModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="skillModalTitle">
    <div class="sh-modal-box">
        <div class="sh-modal-head">
            <div style="display: flex; align-items: center; gap: 11px;">
                <span class="sport-badge-icon" id="skillModalInitial" style="background: var(--primary); color: #fff;">S</span>
                <div>
                    <div id="skillModalSubtitle" style="font-size: 0.74rem; font-weight: 800; color: var(--primary); text-transform: uppercase; letter-spacing: .05em;">Ubah Skill Level</div>
                    <div id="skillModalTitle" style="font-size: 1.1rem; font-weight: 850; color: var(--ink);">Olahraga</div>
                </div>
            </div>
            <button type="button" class="sh-modal-close" data-close-modal="profileSkillModal" aria-label="Tutup">&times;</button>
        </div>

        <form id="profileSkillForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="skillFormMethod" value="PUT">
            <input type="hidden" name="sport_id" id="skillFormSportId" value="">
            <input type="hidden" name="skill_level_id" id="skillFormLevelId" value="">

            <div class="sh-modal-body">
                <p style="margin: 0 0 12px; font-size: 0.86rem; color: var(--muted);">
                    Pilih level kemampuan Anda saat ini untuk cabang olahraga ini:
                </p>

                <div class="level-options" id="profileSkillLevelOptions"></div>

                <label class="fav-toggle-box" for="skillFormFavorite">
                    <div>
                        <div style="font-size: 0.88rem; font-weight: 750; color: var(--ink);">★ Jadikan Olahraga Favorit</div>
                        <div style="font-size: 0.76rem; color: var(--muted);">Tampilkan di prioritas profil pemain</div>
                    </div>
                    <input type="checkbox" id="skillFormFavorite" name="is_favorite" value="1" style="width: 18px; height: 18px; accent-color: var(--primary);">
                </label>
            </div>

            <div class="sh-modal-foot">
                <button type="button" class="btn-modal-ghost" data-close-modal="profileSkillModal">Batal</button>
                <button type="submit" class="btn-modal-primary" id="skillModalSubmitBtn">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Pop-up Custom: Konfirmasi Hapus Skill Level -->
<div class="sh-modal-overlay" id="deleteSkillModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="sh-modal-box" style="width: min(100%, 400px);">
        <form id="deleteSkillForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="sh-modal-body" style="padding: 28px 24px 20px; text-align: center;">
                <div class="danger-circle" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                        <path d="M10 11v6"></path>
                        <path d="M14 11v6"></path>
                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                    </svg>
                </div>
                <h3 id="deleteModalTitle" style="font-size: 1.2rem; font-weight: 850; margin: 0 0 8px;">Hapus Skill Level?</h3>
                <p style="margin: 0; font-size: 0.9rem; color: var(--muted); line-height: 1.55;">
                    Skill level untuk cabang olahraga <strong id="deleteSportName" style="color: var(--ink);">ini</strong> akan dihapus dari profil Anda. Anda bisa menambahkannya lagi kapan saja.
                </p>
            </div>
            <div class="sh-modal-foot" style="justify-content: center; padding-top: 12px;">
                <button type="button" class="btn-modal-ghost" style="flex: 1;" data-close-modal="deleteSkillModal">Batal</button>
                <button type="submit" class="btn-modal-danger" style="flex: 1;">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const emailInput = document.getElementById('email');
        const emailLiveError = document.getElementById('email-live-error');
        const typoSuggestions = @json(\App\Rules\ValidEmailDomain::typoSuggestions());
        const emailRegex = /^[^\s@]+@([a-z0-9-]+\.)+[a-z]{2,}$/i;

        function validateEmailField() {
            if (!emailInput) {
                return;
            }
            const value = emailInput.value.trim().toLowerCase();
            let message = '';

            if (value !== '') {
                if (!emailRegex.test(value)) {
                    message = 'Format email tidak valid. Contoh: nama@gmail.com';
                } else {
                    const domain = value.split('@')[1];
                    if (typoSuggestions[domain]) {
                        message = `Domain '@${domain}' sepertinya typo. Maksud Anda '@${typoSuggestions[domain]}'?`;
                    }
                }
            }

            emailInput.setCustomValidity(message);
            if (emailLiveError) {
                emailLiveError.textContent = message;
                emailLiveError.style.display = message ? 'block' : 'none';
            }
        }

        emailInput?.addEventListener('input', validateEmailField);
        emailInput?.addEventListener('blur', validateEmailField);
    })();

    (function () {
        const skillModal = document.getElementById('profileSkillModal');
        const skillForm = document.getElementById('profileSkillForm');
        const skillMethod = document.getElementById('skillFormMethod');
        const skillSportIdInput = document.getElementById('skillFormSportId');
        const skillLevelIdInput = document.getElementById('skillFormLevelId');
        const skillFavInput = document.getElementById('skillFormFavorite');
        const skillTitle = document.getElementById('skillModalTitle');
        const skillSubtitle = document.getElementById('skillModalSubtitle');
        const skillInitial = document.getElementById('skillModalInitial');
        const skillSubmitBtn = document.getElementById('skillModalSubmitBtn');
        const levelOptionsWrap = document.getElementById('profileSkillLevelOptions');

        const deleteModal = document.getElementById('deleteSkillModal');
        const deleteForm = document.getElementById('deleteSkillForm');
        const deleteSportName = document.getElementById('deleteSportName');

        function levelDesc(order, name) {
            const lower = (name || '').toLowerCase();
            if (order === 1 || lower.includes('beginner') || lower.includes('pemula')) {
                return 'Baru mulai belajar atau bermain santai bersama teman';
            }
            if (order === 2 || lower.includes('intermediate') || lower.includes('menengah')) {
                return 'Sudah rutin bermain dan memahami teknik dasar';
            }
            return 'Berpengalaman tinggi, tempo cepat, siap kompetitif';
        }

        function levelStars(order) {
            const count = Math.max(1, Math.min(3, Number(order) || 1));
            return '★'.repeat(count) + '☆'.repeat(3 - count);
        }

        function openOverlay(overlay) {
            overlay.classList.add('is-open');
            overlay.setAttribute('aria-hidden', 'false');
        }

        function closeOverlay(overlay) {
            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
        }

        document.querySelectorAll('[data-open-skill-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.mode;
                const sportName = btn.dataset.sportName || 'Olahraga';
                const levels = JSON.parse(btn.dataset.levels || '[]');
                let selectedId = Number(btn.dataset.currentLevelId || (levels[0]?.id ?? 0));

                skillForm.action = btn.dataset.action;
                skillSportIdInput.value = btn.dataset.sportId || '';
                skillLevelIdInput.value = String(selectedId);
                skillFavInput.checked = btn.dataset.isFavorite === '1';

                if (mode === 'add') {
                    skillMethod.disabled = true;
                    skillSubtitle.textContent = 'Tambah Cabang Olahraga';
                    skillSubmitBtn.textContent = 'Tambahkan ke Profil';
                } else {
                    skillMethod.disabled = false;
                    skillMethod.value = 'PUT';
                    skillSubtitle.textContent = 'Ubah Skill Level';
                    skillSubmitBtn.textContent = 'Simpan Perubahan';
                }

                skillTitle.textContent = sportName;
                skillInitial.textContent = sportName.charAt(0).toUpperCase();

                levelOptionsWrap.innerHTML = '';
                levels.forEach((lvl) => {
                    const card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'level-card' + (Number(lvl.id) === selectedId ? ' is-selected' : '');
                    card.innerHTML = `
                        <div>
                            <div class="level-name">${lvl.name}</div>
                            <div class="level-desc">${levelDesc(lvl.order, lvl.name)}</div>
                        </div>
                        <span class="level-stars">${levelStars(lvl.order)}</span>
                    `;
                    card.addEventListener('click', () => {
                        selectedId = Number(lvl.id);
                        skillLevelIdInput.value = String(selectedId);
                        levelOptionsWrap.querySelectorAll('.level-card').forEach((el) => el.classList.remove('is-selected'));
                        card.classList.add('is-selected');
                    });
                    levelOptionsWrap.appendChild(card);
                });

                openOverlay(skillModal);
            });
        });

        document.querySelectorAll('[data-open-delete-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                deleteForm.action = btn.dataset.action;
                deleteSportName.textContent = btn.dataset.sportName || 'olahraga ini';
                openOverlay(deleteModal);
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.dataset.closeModal);
                if (target) {
                    closeOverlay(target);
                }
            });
        });

        [skillModal, deleteModal].forEach((overlay) => {
            overlay?.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    closeOverlay(overlay);
                }
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                [skillModal, deleteModal].forEach((overlay) => {
                    if (overlay?.classList.contains('is-open')) {
                        closeOverlay(overlay);
                    }
                });
            }
        });
    })();
</script>
@endpush

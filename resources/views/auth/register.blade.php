@extends('layouts.auth', ['title' => 'Daftar'])

@section('content')
    <style>
        .card.register-card {
            width: min(100%, 620px);
        }
        .sport-picker {
            display: grid;
            gap: 10px;
            margin-top: 6px;
        }
        .sport-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 15px;
            border: 1.5px solid #dce5dd;
            border-radius: 14px;
            background: #fafcfa;
            cursor: pointer;
            transition: border-color .18s, background .18s, box-shadow .18s, transform .15s;
        }
        .sport-row:hover {
            border-color: #88c5a3;
            background: #f5fbf7;
            transform: translateY(-1px);
        }
        .sport-row.is-active {
            border-color: #18744d;
            background: #eff9f3;
            box-shadow: 0 6px 18px rgb(24 116 77 / 10%);
        }
        .sport-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .sport-avatar {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: #e5efe8;
            color: #1d6b4b;
            font-size: 15px;
            font-weight: 800;
            flex-shrink: 0;
        }
        .sport-row.is-active .sport-avatar {
            background: #18744d;
            color: #fff;
        }
        .sport-title {
            font-size: 14.5px;
            font-weight: 750;
            color: #17231f;
        }
        .sport-sub {
            font-size: 12px;
            color: #68766e;
            margin-top: 2px;
        }
        .sport-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .pill-choose {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid #d5e0d7;
            background: #fff;
            color: #35443b;
            font-size: 12px;
            font-weight: 700;
        }
        .pill-level {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #18744d;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
        }
        .pill-fav {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 11.5px;
            font-weight: 750;
        }
        .btn-remove-sport {
            display: inline-grid;
            place-items: center;
            width: 28px;
            height: 28px;
            border: 1px solid #f1c7c3;
            border-radius: 50%;
            background: #fff4f2;
            color: #b42318;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            line-height: 1;
        }
        .btn-remove-sport:hover {
            background: #fee2e2;
        }
        .helper-text {
            margin: 2px 0 8px;
            color: #68766e;
            font-size: 12.5px;
            line-height: 1.45;
        }

        /* Custom Modal Pop-up */
        .modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 60;
            display: grid;
            place-items: center;
            padding: 18px;
            background: rgb(15 32 22 / 55%);
            backdrop-filter: blur(5px);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
        }
        .modal-overlay.is-open {
            opacity: 1;
            pointer-events: auto;
        }
        .modal-box {
            width: min(100%, 450px);
            border: 1px solid #dfeae2;
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 28px 80px rgb(10 28 18 / 28%);
            overflow: hidden;
            transform: translateY(10px) scale(.97);
            transition: transform .22s cubic-bezier(.16, 1, .3, 1);
        }
        .modal-overlay.is-open .modal-box {
            transform: translateY(0) scale(1);
        }
        .modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 20px 22px 16px;
            border-bottom: 1px solid #edf2ee;
            background: linear-gradient(135deg, #f3faf5, #ffffff);
        }
        .modal-head-title {
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .modal-close {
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
        .modal-close:hover {
            background: #f2f5f2;
        }
        .modal-body {
            padding: 18px 22px;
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
            padding: 13px 15px;
            border: 1.5px solid #dce5dd;
            border-radius: 14px;
            background: #fafcfa;
            cursor: pointer;
            text-align: left;
            width: 100%;
            font: inherit;
            transition: border-color .15s, background .15s, transform .12s;
        }
        .level-card:hover {
            border-color: #79bc98;
            background: #f4faf6;
        }
        .level-card.is-selected {
            border-color: #18744d;
            background: #eaf7ef;
            box-shadow: 0 0 0 3px rgb(24 116 77 / 12%);
        }
        .level-name {
            font-size: 14.5px;
            font-weight: 750;
            color: #17231f;
        }
        .level-desc {
            font-size: 12px;
            color: #627268;
            margin-top: 2px;
        }
        .level-stars {
            font-size: 13px;
            color: #d97706;
            letter-spacing: 1px;
            font-weight: 700;
            white-space: nowrap;
        }
        .fav-toggle-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 14px;
            padding: 12px 14px;
            border: 1px solid #e1e8e1;
            border-radius: 12px;
            background: #f9fbf9;
            cursor: pointer;
        }
        .fav-toggle-box input {
            width: 18px;
            height: 18px;
            min-height: auto;
            accent-color: #18744d;
            cursor: pointer;
        }
        .modal-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 22px 20px;
            border-top: 1px solid #edf2ee;
        }
        .btn-modal-ghost {
            min-height: 42px;
            padding: 0 16px;
            border: 1px solid #d9e1da;
            border-radius: 11px;
            background: #fff;
            color: #35443b;
            font: inherit;
            font-size: 13.5px;
            font-weight: 650;
            cursor: pointer;
        }
        .btn-modal-primary {
            flex: 1;
            min-height: 42px;
            padding: 0 18px;
            border: 0;
            border-radius: 11px;
            background: #18744d;
            color: #fff;
            font: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-modal-primary:hover {
            background: #115c3c;
        }
        @media (max-width: 560px) {
            .two-col {
                grid-template-columns: 1fr !important;
            }
            .sport-row {
                flex-direction: column;
                align-items: flex-start;
            }
            .sport-right {
                width: 100%;
                justify-content: flex-end;
            }
        }
    </style>

    <section class="card register-card" aria-labelledby="page-title">
        <div class="brand"><span class="brand-mark">S</span>{{ config('app.name', 'Sports Booking') }}</div>
        <h1 id="page-title">Buat akun pemain</h1>
        <p class="intro">Daftar sebagai pemain, lalu pilih cabang olahraga dan skill level (self-rating) Anda agar mudah menemukan teman bermain yang cocok.</p>

        @if ($errors->any())
            <div class="alert" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="fields" id="registerForm">
            @csrf
            <div>
                <label for="name">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="100" required autofocus placeholder="Contoh: Andi Pratama">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="two-col" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div>
                    <label for="email">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        maxlength="150"
                        pattern="^[^\s@]+@([A-Za-z0-9-]+\.)+[A-Za-z]{2,}$"
                        required
                        placeholder="nama@gmail.com"
                    >
                    <p id="email-live-error" class="field-error" hidden></p>
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone">No. HP / WhatsApp <span style="font-weight: 400; color: #68766e;">(Opsional)</span></label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" autocomplete="tel" maxlength="20" placeholder="08123456789">
                    @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="two-col" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required placeholder="Min. 8 karakter">
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation">Ulangi Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required placeholder="Ulangi password">
                </div>
            </div>

            @if(isset($sports) && $sports->isNotEmpty())
                <div>
                    <label style="margin-bottom: 2px;">Pilih Cabang Olahraga &amp; Skill Level (Self-Rating) *</label>
                    <p class="helper-text">Klik cabang olahraga di bawah untuk memilih tingkat kemampuan (skill level) Anda lewat pop-up interaktif.</p>

                    <div class="sport-picker">
                        @foreach($sports as $sport)
                            @if($sport->skillLevels->isNotEmpty())
                                @php
                                    $oldEntry = old("sports.{$sport->id}", []);
                                    $isChecked = ! empty($oldEntry['selected']);
                                    $selectedLevelId = $oldEntry['skill_level_id'] ?? '';
                                    $selectedLevelModel = $sport->skillLevels->firstWhere('id', (int) $selectedLevelId);
                                    $isFavorite = ! empty($oldEntry['is_favorite']);
                                    $levelsJson = $sport->skillLevels->map(fn ($l) => [
                                        'id' => $l->id,
                                        'name' => $l->name,
                                        'order' => $l->level_order,
                                    ])->values();
                                @endphp
                                <div
                                    class="sport-row {{ $isChecked ? 'is-active' : '' }}"
                                    data-sport-card
                                    data-sport-id="{{ $sport->id }}"
                                    data-sport-name="{{ $sport->name }}"
                                    data-levels='@json($levelsJson)'
                                    role="button"
                                    tabindex="0"
                                >
                                    <input type="hidden" name="sports[{{ $sport->id }}][selected]" value="{{ $isChecked ? '1' : '' }}" data-input-selected>
                                    <input type="hidden" name="sports[{{ $sport->id }}][skill_level_id]" value="{{ $isChecked ? $selectedLevelId : '' }}" data-input-level>
                                    <input type="hidden" name="sports[{{ $sport->id }}][is_favorite]" value="{{ $isChecked && $isFavorite ? '1' : '' }}" data-input-favorite>

                                    <div class="sport-left">
                                        <span class="sport-avatar">{{ strtoupper(mb_substr($sport->name, 0, 1)) }}</span>
                                        <div>
                                            <div class="sport-title">{{ $sport->name }}</div>
                                            <div class="sport-sub" data-sport-subtitle>
                                                {{ $isChecked && $selectedLevelModel ? 'Self-rating dipilih: ' . $selectedLevelModel->name : 'Klik untuk pilih skill level' }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="sport-right" data-sport-badges>
                                        @if($isChecked && $selectedLevelModel)
                                            @if($isFavorite)
                                                <span class="pill-fav">★ Favorit</span>
                                            @endif
                                            <span class="pill-level">{{ $selectedLevelModel->name }}</span>
                                            <button type="button" class="btn-remove-sport" title="Hapus pilihan" data-remove-sport>&times;</button>
                                        @else
                                            <span class="pill-choose">Pilih Skill &rarr;</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    @error('sports') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            @endif

            <button class="button" type="submit">Daftar &amp; Simpan Skill Level</button>
        </form>

        <p class="foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </section>

    <!-- Custom Pop-up Modal Pilih Skill Level -->
    <div class="modal-overlay" id="registerSkillModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modalSportTitle">
        <div class="modal-box">
            <div class="modal-head">
                <div class="modal-head-title">
                    <span class="sport-avatar" id="modalSportInitial" style="background: #18744d; color: #fff;">S</span>
                    <div>
                        <div style="font-size: 11.5px; font-weight: 700; color: #18744d; text-transform: uppercase; letter-spacing: .05em;">Self-Rating Olahraga</div>
                        <div id="modalSportTitle" style="font-size: 17px; font-weight: 800; color: #17231f;">Pilih Skill Level</div>
                    </div>
                </div>
                <button type="button" class="modal-close" id="closeSkillModal" aria-label="Tutup">&times;</button>
            </div>

            <div class="modal-body">
                <p style="margin: 0 0 12px; font-size: 13px; color: #627268;">
                    Pilih tingkat kemampuan Anda saat ini agar sistem dapat mencocokkan lawan/teman main yang seimbang.
                </p>

                <div class="level-options" id="modalLevelOptions"></div>

                <label class="fav-toggle-box" for="modalFavoriteCheck">
                    <div>
                        <div style="font-size: 13.5px; font-weight: 750; color: #17231f;">★ Jadikan Olahraga Favorit</div>
                        <div style="font-size: 12px; color: #627268;">Tampilkan sebagai olahraga utama di profil Anda</div>
                    </div>
                    <input type="checkbox" id="modalFavoriteCheck">
                </label>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn-modal-ghost" id="btnRemoveFromModal" hidden>Hapus Pilihan</button>
                <button type="button" class="btn-modal-ghost" id="btnCancelSkillModal">Batal</button>
                <button type="button" class="btn-modal-primary" id="btnSaveSkillModal">Simpan Pilihan</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const emailInput = document.getElementById('email');
            const emailLiveError = document.getElementById('email-live-error');
            const typoSuggestions = @json(\App\Rules\ValidEmailDomain::typoSuggestions());
            const emailRegex = /^[^\s@]+@([a-z0-9-]+\.)+[a-z]{2,}$/i;

            function validateEmailField(showError) {
                if (!emailInput) {
                    return true;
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
                    emailLiveError.hidden = !showError || message === '';
                }

                return message === '';
            }

            emailInput?.addEventListener('input', () => validateEmailField(true));
            emailInput?.addEventListener('blur', () => validateEmailField(true));
        })();

        (function () {
            const modal = document.getElementById('registerSkillModal');
            const modalTitle = document.getElementById('modalSportTitle');
            const modalInitial = document.getElementById('modalSportInitial');
            const modalLevelsWrap = document.getElementById('modalLevelOptions');
            const modalFavCheck = document.getElementById('modalFavoriteCheck');
            const btnSave = document.getElementById('btnSaveSkillModal');
            const btnCancel = document.getElementById('btnCancelSkillModal');
            const btnClose = document.getElementById('closeSkillModal');
            const btnRemove = document.getElementById('btnRemoveFromModal');

            let activeCard = null;
            let activeLevels = [];
            let chosenLevelId = null;

            function getLevelDescription(order, name) {
                const lower = (name || '').toLowerCase();
                if (order === 1 || lower.includes('beginner') || lower.includes('pemula')) {
                    return 'Baru mulai belajar atau bermain santai bersama teman';
                }
                if (order === 2 || lower.includes('intermediate') || lower.includes('menengah')) {
                    return 'Sudah rutin bermain dan memahami teknik dasar';
                }
                return 'Berpengalaman tinggi, tempo cepat, siap kompetitif';
            }

            function getStars(order) {
                const count = Math.max(1, Math.min(3, Number(order) || 1));
                return '★'.repeat(count) + '☆'.repeat(3 - count);
            }

            function renderCardState(card, levelObj, isFav) {
                const selectedInput = card.querySelector('[data-input-selected]');
                const levelInput = card.querySelector('[data-input-level]');
                const favInput = card.querySelector('[data-input-favorite]');
                const subtitle = card.querySelector('[data-sport-subtitle]');
                const badges = card.querySelector('[data-sport-badges]');

                if (levelObj) {
                    card.classList.add('is-active');
                    selectedInput.value = '1';
                    levelInput.value = String(levelObj.id);
                    favInput.value = isFav ? '1' : '';
                    subtitle.textContent = `Self-rating dipilih: ${levelObj.name}`;
                    badges.innerHTML =
                        (isFav ? '<span class="pill-fav">★ Favorit</span>' : '') +
                        `<span class="pill-level">${levelObj.name}</span>` +
                        '<button type="button" class="btn-remove-sport" title="Hapus pilihan" data-remove-sport>&times;</button>';
                } else {
                    card.classList.remove('is-active');
                    selectedInput.value = '';
                    levelInput.value = '';
                    favInput.value = '';
                    subtitle.textContent = 'Klik untuk pilih skill level';
                    badges.innerHTML = '<span class="pill-choose">Pilih Skill &rarr;</span>';
                }
            }

            function openModalForCard(card) {
                activeCard = card;
                const sportName = card.dataset.sportName || 'Olahraga';
                activeLevels = JSON.parse(card.dataset.levels || '[]');

                const currentSelected = card.querySelector('[data-input-selected]')?.value === '1';
                const currentLevelId = card.querySelector('[data-input-level]')?.value;
                const currentFav = card.querySelector('[data-input-favorite]')?.value === '1';

                chosenLevelId = currentLevelId ? Number(currentLevelId) : (activeLevels[0]?.id ?? null);
                modalTitle.textContent = sportName;
                modalInitial.textContent = sportName.charAt(0).toUpperCase();
                modalFavCheck.checked = currentFav;
                btnRemove.hidden = !currentSelected;

                modalLevelsWrap.innerHTML = '';
                activeLevels.forEach((lvl) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'level-card' + (Number(lvl.id) === Number(chosenLevelId) ? ' is-selected' : '');
                    btn.innerHTML = `
                        <div>
                            <div class="level-name">${lvl.name}</div>
                            <div class="level-desc">${getLevelDescription(lvl.order, lvl.name)}</div>
                        </div>
                        <span class="level-stars">${getStars(lvl.order)}</span>
                    `;
                    btn.addEventListener('click', () => {
                        chosenLevelId = Number(lvl.id);
                        modalLevelsWrap.querySelectorAll('.level-card').forEach((el) => el.classList.remove('is-selected'));
                        btn.classList.add('is-selected');
                    });
                    modalLevelsWrap.appendChild(btn);
                });

                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
            }

            function closeModal() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                activeCard = null;
            }

            document.querySelectorAll('[data-sport-card]').forEach((card) => {
                card.addEventListener('click', (e) => {
                    if (e.target.closest('[data-remove-sport]')) {
                        e.stopPropagation();
                        renderCardState(card, null, false);
                        return;
                    }
                    openModalForCard(card);
                });

                card.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openModalForCard(card);
                    }
                });
            });

            btnSave?.addEventListener('click', () => {
                if (!activeCard) {
                    return;
                }
                const levelObj = activeLevels.find((l) => Number(l.id) === Number(chosenLevelId)) || activeLevels[0];
                renderCardState(activeCard, levelObj, modalFavCheck.checked);
                closeModal();
            });

            btnRemove?.addEventListener('click', () => {
                if (activeCard) {
                    renderCardState(activeCard, null, false);
                }
                closeModal();
            });

            btnCancel?.addEventListener('click', closeModal);
            btnClose?.addEventListener('click', closeModal);
            modal?.addEventListener('click', (e) => {
                if (e.target === modal) {
                    closeModal();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal?.classList.contains('is-open')) {
                    closeModal();
                }
            });
        })();
    </script>
@endsection

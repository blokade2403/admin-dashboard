<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Masuk ke Sistem · Si-Penguin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v=3">
    <style>
        .auth-year-select{position:relative;z-index:30;overflow:visible}
        .auth-year-select>input[type="search"]{flex:1;min-width:0;width:100%;padding-left:42px;padding-right:42px}
        .auth-year-select>input[type="hidden"],.auth-year-select>#tahun_anggaran_data[hidden]{display:none!important}
        .auth-year-select .field-icon{z-index:3}
        .auth-year-options{position:absolute;display:none;top:calc(100% + 7px);left:0;right:0;z-index:999;max-height:210px;overflow:auto;padding:5px;border:1px solid #d8e2f0;border-radius:11px;background:#fff;box-shadow:0 16px 36px -6px rgba(15,23,42,.18)}
        .auth-year-select.is-open .auth-year-options{display:grid;gap:2px}
        .auth-year-option{display:block;width:100%;padding:10px 12px;border:0;border-radius:7px;background:#fff;color:#526783;text-align:left;font:500 12px Inter,system-ui;cursor:pointer;transition:background-color .15s ease,color .15s ease}
        .auth-year-option:hover,.auth-year-option:focus,.auth-year-option[aria-selected="true"]{background:#eff6ff;color:#1d4ed8;outline:0}
        .auth-year-option[aria-selected="true"]{font-weight:700}
        .auth-year-empty{padding:10px 12px;color:#7b8da6;font-size:11px}
        .auth-field{position:relative;z-index:1}
        .auth-field:has(.auth-year-select.is-open),.auth-field:focus-within{z-index:50}
        .auth-submit,.auth-security{position:relative;z-index:1}
        .auth-hero-vanta{position:absolute;inset:0;z-index:0;opacity:.92}
        .auth-hero-vanta canvas{display:block;width:100%!important;height:100%!important}
        .auth-hero-scrim{position:absolute;inset:0;z-index:0;pointer-events:none;background:linear-gradient(135deg,rgba(6,18,38,.52) 0%,rgba(10,28,58,.28) 55%,rgba(30,64,175,.38) 100%)}
        .auth-hero .hero-top,.auth-hero .hero-message,.auth-hero .hero-footer{position:relative;z-index:2}

        /* Form Entrance Animations (GPU-composited 60fps) */
        .auth-form-wrap{animation:none!important}
        @keyframes authSlideFadeUp{
            0%{opacity:0;transform:translate3d(0,14px,0)}
            100%{opacity:1;transform:translate3d(0,0,0)}
        }
        @keyframes animateFloat{
            0%,100%{transform:translate3d(0,0,0)}
            50%{transform:translate3d(0,-5px,0)}
        }
        @keyframes animateShake{
            0%,100%{transform:translate3d(0,0,0)}
            18%{transform:translate3d(-5px,0,0)}
            36%{transform:translate3d(5px,0,0)}
            54%{transform:translate3d(-3px,0,0)}
            72%{transform:translate3d(3px,0,0)}
            88%{transform:translate3d(-1px,0,0)}
        }
        @keyframes authSpinnerRotate{
            from{transform:rotate(0deg)}
            to{transform:rotate(360deg)}
        }
        .auth-stagger{
            opacity:0;
            backface-visibility:hidden;
            animation:authSlideFadeUp .7s cubic-bezier(.22,1,.36,1) both
        }
        .auth-stagger.is-entered{
            opacity:1;
            transform:none;
            animation:none
        }
        .delay-100{animation-delay:.08s}
        .delay-200{animation-delay:.16s}
        .delay-300{animation-delay:.24s}
        .delay-400{animation-delay:.32s}
        .delay-500{animation-delay:.40s}
        .delay-600{animation-delay:.48s}
        .delay-700{animation-delay:.56s}

        .animate-float{
            animation:animateFloat 4.8s cubic-bezier(.45,.05,.55,.95) infinite;
            will-change:transform;
            backface-visibility:hidden
        }
        .animate-shake{animation:animateShake .55s cubic-bezier(.22,1,.36,1) both}

        /* Micro-interactions (transform/opacity only for smooth motion) */
        .auth-input-wrap{
            border-radius:10px;
            backface-visibility:hidden;
            transition:transform .3s cubic-bezier(.22,1,.36,1),box-shadow .32s cubic-bezier(.22,1,.36,1)
        }
        .auth-input-wrap:focus-within{
            transform:translate3d(0,-2px,0);
            box-shadow:0 12px 26px -12px rgba(37,99,235,.26),0 4px 12px -4px rgba(15,23,42,.08)
        }
        .auth-input-wrap .field-icon{transition:stroke .28s cubic-bezier(.22,1,.36,1)}
        .auth-input-wrap:focus-within .field-icon{stroke:#2563eb}

        .auth-submit{
            position:relative;
            overflow:hidden;
            backface-visibility:hidden;
            transition:transform .24s cubic-bezier(.22,1,.36,1),filter .26s ease,box-shadow .3s cubic-bezier(.22,1,.36,1)
        }
        .auth-submit::after{
            content:"";
            position:absolute;
            top:-50%;
            left:0;
            width:55%;
            height:200%;
            background:linear-gradient(120deg,rgba(255,255,255,0) 0%,rgba(255,255,255,.3) 50%,rgba(255,255,255,0) 100%);
            transform:translate3d(-160%,0,0) skewX(-22deg);
            pointer-events:none;
            transition:transform .85s cubic-bezier(.22,1,.36,1)
        }
        .auth-submit:hover:not(:disabled)::after{transform:translate3d(260%,0,0) skewX(-22deg)}
        .auth-submit:active:not(:disabled){transform:translate3d(0,0,0) scale(.985)}
        .auth-submit #submitBtnArrow{transition:transform .28s cubic-bezier(.22,1,.36,1)}
        .auth-submit:hover:not(:disabled):not(.is-loading) #submitBtnArrow{transform:translate3d(4px,0,0)}
        .auth-submit.is-loading #submitBtnArrow{animation:authSpinnerRotate .95s linear infinite}

        @media(prefers-reduced-motion:reduce){
            .auth-stagger,.animate-float,.animate-shake,.auth-submit.is-loading #submitBtnArrow{
                animation:none!important;
                opacity:1!important;
                transform:none!important
            }
            .auth-input-wrap,.auth-submit,.auth-submit::after,.auth-submit #submitBtnArrow{
                transition:none!important
            }
        }
    </style>
    @if (is_file(public_path('css/card-hover.css')))
        <link rel="stylesheet" href="{{ asset('css/card-hover.css') }}">
    @endif
</head>
<body class="auth-page">
<svg class="icon-library" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="icon-user" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
    <symbol id="icon-lock" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
    <symbol id="icon-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="icon-eye-off" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.2 0 2.3-.3 3.3-.7"/></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></symbol>
    <symbol id="icon-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-7-7 7 7-7 7"/></symbol>
    <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="icon-clipboard" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M9 9h6m-6 4h6m-6 4h4"/></symbol>
    <symbol id="icon-bag" viewBox="0 0 24 24"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></symbol>
    <symbol id="icon-wallet" viewBox="0 0 24 24"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H20v16H6a3 3 0 0 1-3-3V6.5Z"/><path d="M3 8h17m-4 5h4"/><circle cx="16" cy="13" r=".7"/></symbol>
    <symbol id="icon-alert" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></symbol>
    <symbol id="icon-loader" viewBox="0 0 24 24"><path d="M12 2v4m0 12v4m10-10h-4M6 12H2m17.1 7.1-2.8-2.8M7.7 7.7 4.9 4.9m14.2 0-2.8 2.8M7.7 16.3l-2.8 2.8"/></symbol>
</svg>

<main class="auth-layout">
    <section class="auth-hero" aria-labelledby="hero-title">
        <div id="authHeroVanta" class="auth-hero-vanta" aria-hidden="true"></div>
        <div class="auth-hero-scrim" aria-hidden="true"></div>
        <div class="hero-art" aria-hidden="true">
            <span class="hero-glow hero-glow-top"></span><span class="hero-glow hero-glow-bottom"></span>
            <svg class="hero-rings" viewBox="0 0 440 440" fill="none"><circle cx="220" cy="220" r="110"/><circle cx="220" cy="220" r="165" stroke-dasharray="6 6"/><circle cx="220" cy="220" r="218"/></svg>
            <svg class="hero-dots" viewBox="0 0 100 100" fill="currentColor"><circle cx="10" cy="10" r="1.5"/><circle cx="30" cy="10" r="1.5"/><circle cx="50" cy="10" r="1.5"/><circle cx="70" cy="10" r="1.5"/><circle cx="90" cy="10" r="1.5"/><circle cx="10" cy="30" r="1.5"/><circle cx="30" cy="30" r="1.5"/><circle cx="50" cy="30" r="1.5"/><circle cx="70" cy="30" r="1.5"/><circle cx="90" cy="30" r="1.5"/><circle cx="10" cy="50" r="1.5"/><circle cx="30" cy="50" r="1.5"/><circle cx="50" cy="50" r="1.5"/><circle cx="70" cy="50" r="1.5"/><circle cx="90" cy="50" r="1.5"/><circle cx="10" cy="70" r="1.5"/><circle cx="30" cy="70" r="1.5"/><circle cx="50" cy="70" r="1.5"/><circle cx="70" cy="70" r="1.5"/><circle cx="90" cy="70" r="1.5"/></svg>
        </div>
        <header class="hero-top">
            <p>Sistem Perencanaan Pengadaan dan Keuangan Terintegrasi</p>
            <span class="integrated-pill"><i></i>Terintegrasi</span>
        </header>
        <div class="hero-message">
            <span class="hero-badge"><i></i>Ruang Kerja Perencanaan</span>
            <h1 id="hero-title">Rencanakan kebutuhan. Kelola anggaran dengan lebih terarah.</h1>
            <p class="hero-description">Platform terpadu untuk mendukung proses perencanaan kebutuhan barang dan jasa secara tertib, transparan, dan akuntabel.</p>
            <div class="workflow-highlight">
                <p>Alur Kerja Terpadu</p>
                <div class="workflow-steps">
                    <span><svg><use href="#icon-clipboard"/></svg>Perencanaan</span><svg class="step-arrow"><use href="#icon-arrow"/></svg>
                    <span><svg><use href="#icon-bag"/></svg>Pengadaan</span><svg class="step-arrow"><use href="#icon-arrow"/></svg>
                    <span><svg><use href="#icon-wallet"/></svg>Keuangan</span>
                </div>
            </div>
        </div>
        <footer class="hero-footer"><p>Perencanaan yang lebih baik, dimulai di sini.</p><div class="mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div></footer>
    </section>

    <section class="auth-main" aria-labelledby="login-title">
        <div class="auth-main-spacer" aria-hidden="true"></div>
        <div class="auth-form-wrap">
            <a class="penguin-brand auth-stagger delay-100" href="{{ route('login.form') }}" aria-label="Si-Penguin">
                <span class="penguin-logo animate-float" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="48" rx="12" fill="#0A1C3A"/><path d="M24 9c-5.5 0-9 4.4-9 10.5 0 3.3-1.5 6.3-2.8 8.7-.8 1.5.3 3.3 2 3.3h2.3c1.1 3.9 4 6.5 7.5 6.5s6.4-2.6 7.5-6.5h2.3c1.7 0 2.8-1.8 2-3.3C34.5 25.8 33 22.8 33 19.5 33 13.4 29.5 9 24 9Z" fill="#fff"/><path d="M24 14.5c-3.4 0-5.8 3-5.8 7.3v6.7c0 3.6 2.6 6.3 5.8 6.3s5.8-2.7 5.8-6.3v-6.7c0-4.3-2.4-7.3-5.8-7.3Z" fill="#EFF6FF"/><circle cx="20.5" cy="16.5" r="1.4" fill="#0A1C3A"/><circle cx="27.5" cy="16.5" r="1.4" fill="#0A1C3A"/><path d="m22 19.2 2 2.8 2-2.8h-4Z" fill="#F59E0B"/><path d="M18.5 38.2h3.7m3.6 0h3.7" stroke="#F59E0B" stroke-width="2.4" stroke-linecap="round"/></svg></span>
                <span class="brand-copy"><span class="brand-name-row"><strong>Si-Penguin</strong><small>SIPENGUIN</small></span><span class="brand-subtitle">Sistem Perencanaan Pengadaan dan Keuangan Terintegrasi</span></span>
            </a>

            <div class="auth-heading auth-stagger delay-200"><p>Selamat datang kembali</p><h2 id="login-title">Masuk ke akun Anda</h2><span>Gunakan akun yang terdaftar untuk melanjutkan.</span></div>

            @if(session('error'))
                <div class="auth-feedback auth-feedback-error animate-shake" role="alert"><svg><use href="#icon-alert"/></svg><span>{{ session('error') }}</span></div>
            @endif
            @if($errors->any())
                <div class="auth-feedback auth-feedback-error animate-shake" role="alert"><svg><use href="#icon-alert"/></svg><span>Mohon periksa username, password, dan tahun anggaran yang dipilih.</span></div>
            @endif
            @if($tahun->isEmpty())
                <div class="auth-feedback auth-feedback-error" role="status"><svg><use href="#icon-alert"/></svg><span>Belum ada tahun anggaran aktif. Hubungi administrator untuk mengaktifkan tahun anggaran.</span></div>
            @endif

            <form id="loginForm" method="post" action="{{ route('login.process') }}" class="auth-form">
                @csrf
                <div class="auth-field auth-stagger delay-300">
                    <label for="username">Username</label>
                    <div class="auth-input-wrap"><svg class="field-icon"><use href="#icon-user"/></svg><input id="username" name="username" type="text" autocomplete="username" maxlength="100" required placeholder="Masukkan username" value="{{ old('username') }}" @disabled($tahun->isEmpty())></div>
                    @error('username')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="auth-field auth-stagger delay-400">
                    <label for="password">Password</label>
                    <div class="auth-input-wrap"><svg class="field-icon"><use href="#icon-lock"/></svg><input id="password" name="password" type="password" autocomplete="current-password" maxlength="255" required placeholder="Masukkan password" @disabled($tahun->isEmpty())><button class="password-toggle" type="button" id="togglePasswordBtn" aria-label="Lihat password" aria-pressed="false"><svg class="eye-show"><use href="#icon-eye"/></svg><svg class="eye-hide" hidden><use href="#icon-eye-off"/></svg></button></div>
                    @error('password')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="auth-field auth-stagger delay-500">
                    <label for="tahun_anggaran_search">Tahun anggaran</label>
                    <div class="auth-input-wrap select-wrap auth-year-select"><svg class="field-icon"><use href="#icon-calendar"/></svg><input id="tahun_anggaran_search" type="search" role="combobox" aria-autocomplete="list" aria-controls="tahun_anggaran_options" aria-expanded="false" autocomplete="off" placeholder="Pilih tahun anggaran" required @disabled($tahun->isEmpty())><input type="hidden" id="tahun_anggaran_id" name="tahun_anggaran_id" value="{{ old('tahun_anggaran_id') }}" @disabled($tahun->isEmpty())><div id="tahun_anggaran_data" hidden>@foreach($tahun as $item)<span data-value="{{ $item->id }}">{{ $item->nama_tahun_anggaran }}</span>@endforeach</div><div class="auth-year-options" id="tahun_anggaran_options" role="listbox"></div><svg class="select-chevron"><use href="#icon-chevron"/></svg></div>
                    @error('tahun_anggaran_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <button id="submitBtn" class="auth-submit auth-stagger delay-600" type="submit" @disabled($tahun->isEmpty())><span id="submitBtnText">Masuk ke Sistem</span><svg id="submitBtnArrow"><use href="#icon-arrow"/></svg></button>
            </form>

            <div class="auth-security auth-stagger delay-700"><svg><use href="#icon-shield"/></svg><p>Akses Anda terlindungi dan hanya untuk pengguna terdaftar. Pastikan Anda memilih tahun anggaran yang sesuai sebelum masuk.</p></div>
        </div>
        <footer class="auth-footer"><span>© {{ now()->year }} Sistem RKBU</span><span>Perencanaan kebutuhan barang dan jasa</span></footer>
    </section>
</main>
<script src="{{ asset('js/login.js') }}?v=3" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/vanta@0.5.24/dist/vanta.net.min.js" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const staggerEls = document.querySelectorAll('.auth-stagger');
        staggerEls.forEach((el) => {
            el.addEventListener('animationend', () => {
                el.classList.add('is-entered');
            }, { once: true });
        });

        const form = document.getElementById('loginForm');
        if (form) {
            let shakeTimer = null;
            form.addEventListener('invalid', (event) => {
                const wrap = event.target?.closest('.auth-input-wrap');
                if (!wrap) return;
                wrap.classList.remove('animate-shake');
                void wrap.offsetWidth;
                wrap.classList.add('animate-shake');
                window.clearTimeout(shakeTimer);
                shakeTimer = window.setTimeout(() => wrap.classList.remove('animate-shake'), 520);
            }, true);
        }

        const target = document.getElementById('authHeroVanta');
        if (!target || !window.VANTA || !window.VANTA.NET) return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        try {
            const vantaEffect = window.VANTA.NET({
                el: target,
                mouseControls: true,
                touchControls: true,
                gyroControls: false,
                minHeight: 200.0,
                minWidth: 200.0,
                scale: 1.0,
                scaleMobile: 1.0,
                color: 0x60a5fa,
                backgroundColor: 0x0a1c3a,
                points: 9.0,
                maxDistance: 21.0,
                spacing: 19.0,
                showDots: true
            });
            window.addEventListener('beforeunload', () => {
                if (vantaEffect && typeof vantaEffect.destroy === 'function') vantaEffect.destroy();
            });
        } catch (_) {
            // Fallback tetap menggunakan gradient CSS bawaan .auth-hero
        }
    });
</script>
</body>
</html>

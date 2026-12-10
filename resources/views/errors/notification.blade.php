<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $statusCode }} · {{ $title }} — Si-Penguin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/error-notification.css') }}?v={{ filemtime(public_path('css/error-notification.css')) }}">
    @if (is_file(public_path('css/card-hover.css')))
        <link rel="stylesheet" href="{{ asset('css/card-hover.css') }}?v={{ filemtime(public_path('css/card-hover.css')) }}">
    @endif
</head>
<body>
    <main class="error-page">
        <a class="error-brand" href="{{ $homeUrl }}"><span class="brand-mark">S</span><strong>Si-Penguin</strong></a>
        <section class="error-card" aria-labelledby="errorTitle">
            <div class="error-icon" aria-hidden="true">
                @if($icon === 'shield')<svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="M12 8v4m0 4h.01"/></svg>
                @elseif($icon === 'search')<svg viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="7.2"/><path d="m16 16 5 5M10.8 7v4m0 4h.01"/></svg>
                @elseif($icon === 'clock')<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.5"/><path d="M12 6v6l4 2"/></svg>
                @else<svg viewBox="0 0 24 24"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>@endif
            </div>
            <div class="error-code-badge">ERROR CODE <strong>{{ $statusCode }}</strong></div>
            <span class="error-kicker">NOTIFIKASI SISTEM <i></i></span>
            <h1 id="errorTitle">{{ $title }}</h1>
            <p class="error-message">{{ $message }}</p>
            <div class="error-reference"><span>KODE REFERENSI</span><strong>{{ $reference }}</strong><small>Catat kode ini jika Anda menghubungi administrator.</small></div>
            <div class="error-actions"><a class="error-primary" href="{{ $homeUrl }}">Kembali ke halaman utama</a><button type="button" onclick="window.location.reload()">Coba muat ulang</button></div>
            <p class="error-time">Terjadi pada {{ $occurredAt->timezone(config('app.timezone'))->format('d M Y, H:i:s') }}</p>
        </section>
        <footer>Si-Penguin · Sistem Perencanaan Kebutuhan BLUD</footer>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Antrian</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo Instansi" id="display-logo">
            <h1 id="instansi-nama">{{ config('antrian.institution') }}</h1>
        </div>
        <div class="date-time">
            <div id="current-time"></div>
            <div id="current-date"></div>
        </div>
    </header>

    <main class="main-container">
        <section class="left-section">
            <div class="slideshow-container">
                <div class="slideshow-wrapper" id="slideshow"></div>
                <div class="dots-container" id="dots-container"></div>
            </div>
            <div class="running-text-container">
                <marquee id="running-text">{{ config('antrian.running_text') }}</marquee>
            </div>
        </section>

        <section class="right-section">
            <div class="current-queue">
                <h2>Antrian Sekarang</h2>
                <div class="queue-number" id="current-queue-number">-</div>
                <div class="queue-note" id="queue-note">{{ config('antrian.queue_note') }}</div>
                <div id="queue-sync-status" role="status" aria-live="polite"></div>
            </div>
            <div class="queue-list" id="queue-list" hidden>
                <h2>Daftar Antrian</h2>
                <div class="queue-grid">
                    @for ($index = 1; $index <= 8; $index++)
                        <div class="queue-item" id="queue-next-{{ $index }}" hidden></div>
                    @endfor
                </div>
            </div>
        </section>
    </main>
    <script src="{{ asset('display.js') }}"></script>
</body>
</html>

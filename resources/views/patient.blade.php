<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pasien - Sistem Antrian</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo Instansi" id="pasien-logo">
            <h1 id="pasien-instansi-nama">{{ config('antrian.institution') }}</h1>
        </div>
        <div class="date-time">
            <div id="pasien-current-time"></div>
            <div id="pasien-current-date"></div>
        </div>
    </header>

    <main class="pasien-container">
        <section class="take-number-container">
            <h2>Pendaftaran Antrian</h2>
            <p>Silakan tekan tombol di bawah untuk mendapatkan nomor antrian</p>
            <button id="take-number-btn" class="primary-btn" type="button">Ambil Nomor Antrian</button>
            <p id="take-number-error" class="error-message" role="alert"></p>
        </section>
        <section id="queue-result" class="hidden">
            <div class="queue-result-content">
                <h2>Nomor Antrian Anda</h2>
                <div class="result-number" id="result-number"></div>
                <p>Mohon menunggu hingga nomor Anda dipanggil. Terima kasih.</p>
                <button id="close-result-btn" class="secondary-btn" type="button">Tutup</button>
                <button id="print-ticket-btn" class="primary-btn" type="button">Cetak Tiket</button>
            </div>
        </section>
    </main>
    <script src="{{ asset('pasien.js') }}"></script>
</body>
</html>

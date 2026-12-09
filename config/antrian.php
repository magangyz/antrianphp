<?php

return [
    'admin_password' => env('ANTRIAN_ADMIN_PASSWORD', 'admin123'),
    'institution' => env('ANTRIAN_DEFAULT_INSTITUTION', 'RSU PKU Muhammadiyah Delanggu'),
    'running_text' => env('ANTRIAN_DEFAULT_RUNNING_TEXT', 'Selamat datang di RSU PKU Muhammadiyah Delanggu. Untuk pendaftaran pasien baru, silakan hubungi petugas administrasi.'),
    'queue_note' => 'Silakan menunggu nomor antrian Anda dipanggil',
    'logo_path' => 'assets/logo.png',
    'slides' => [
        ['src' => 'assets/slide1.png'],
        ['src' => 'assets/slide2.jpg'],
        ['src' => 'assets/slide3.png'],
    ],
];

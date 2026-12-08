<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
app_start_session();
$isAdmin = !empty($_SESSION['admin_logged_in']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <title>Admin - Sistem Antrian</title>
    <link rel="stylesheet" href="style.css?v=<?= (string) filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<?php if (!$isAdmin): ?>
    <main class="login-container">
        <section class="login-box">
            <img src="assets/logo.png" alt="Logo" class="login-logo">
            <h2>Login Admin</h2>
            <form id="login-form">
                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" autocomplete="current-password" placeholder="Masukkan password" required>
                </div>
                <button id="login-btn" class="primary-btn" type="submit">Login</button>
                <div id="login-error" class="error-message" role="alert"></div>
            </form>
        </section>
    </main>
<?php else: ?>
    <div id="admin-app">
        <header>
            <div class="logo-container">
                <img src="assets/logo.png" alt="Logo Instansi" id="admin-logo">
                <h1 id="admin-instansi-nama"><?= htmlspecialchars(APP_DEFAULT_INSTITUTION, ENT_QUOTES, 'UTF-8') ?></h1>
            </div>
            <div class="date-time">
                <div id="admin-current-time"></div>
                <div id="admin-current-date"></div>
            </div>
        </header>
        <div class="admin-container">
            <nav class="sidebar" aria-label="Navigasi admin">
                <button class="sidebar-btn active" data-target="queue-management" type="button">Manajemen Antrian</button>
                <button class="sidebar-btn" data-target="display-settings" type="button">Pengaturan Tampilan</button>
                <button class="sidebar-btn" data-target="system-settings" type="button">Pengaturan Sistem</button>
                <button id="logout-btn" class="logout-btn" type="button">Logout</button>
            </nav>
            <main class="admin-content">
                <div id="admin-notice" class="admin-toast" role="status" aria-live="polite" hidden></div>
                <section id="queue-management" class="admin-section active">
                    <h2>Manajemen Antrian</h2>
                    <div class="queue-controls">
                        <div class="current-queue-display">
                            <h3>Antrian Saat Ini</h3>
                            <div class="admin-queue-number" id="admin-current-number">-</div>
                        </div>
                        <div class="queue-actions">
                            <button id="call-next-btn" class="primary-btn" type="button">Panggil Berikutnya</button>
                            <button id="reset-queue-btn" class="danger-btn" type="button">Reset Antrian</button>
                            <button id="recall-queue-btn" class="secondary-btn" type="button">Panggil Ulang (Recall)</button>
                        </div>
                        <div class="queue-note-section">
                            <h3>Catatan Antrian</h3>
                            <textarea id="queue-note-input" placeholder="Masukkan catatan untuk ditampilkan..."></textarea>
                            <button id="update-note-btn" class="primary-btn" type="button">Perbarui Catatan</button>
                        </div>
                    </div>
                    <div id="admin-queue-sync-status" role="status" aria-live="polite"></div>
                    <div class="queue-status">
                        <h3>Status Antrian</h3>
                        <div class="status-grid">
                            <div class="status-item"><span>Total Antrian:</span><span id="total-queue">0</span></div>
                            <div class="status-item"><span>Antrian Tersisa:</span><span id="remaining-queue">0</span></div>
                            <div class="status-item"><span>Antrian Terlewati:</span><span id="processed-queue">0</span></div>
                        </div>
                    </div>
                    <div class="queue-status call-history-section">
                        <h3>Riwayat Panggilan</h3>
                        <div id="call-history-list" class="call-history-list" role="list" aria-live="polite">
                            <p>Memuat riwayat panggilan...</p>
                        </div>
                    </div>
                </section>

                <section id="display-settings" class="admin-section">
                    <h2>Pengaturan Tampilan</h2>
                    <div class="settings-section">
                        <h3>Identitas Instansi</h3>
                        <div class="settings-group">
                            <div class="input-group">
                                <label for="instansi-name-input">Nama Instansi</label>
                                <input type="text" id="instansi-name-input" maxlength="180">
                            </div>
                            <div class="input-group">
                                <label for="logo-upload">Logo Instansi</label>
                                <div class="logo-upload">
                                    <img id="logo-preview" src="assets/logo.png" alt="Pratinjau logo">
                                    <input type="file" id="logo-upload" accept="image/png,image/jpeg,image/webp,image/gif">
                                </div>
                            </div>
                            <div class="input-group">
                                <label for="running-text-input">Running Text</label>
                                <textarea id="running-text-input" maxlength="1000"></textarea>
                            </div>
                        </div>
                        <div class="settings-actions">
                            <button id="save-display-settings" class="primary-btn" type="button">Simpan Identitas</button>
                        </div>
                    </div>
                    <div class="settings-section">
                        <h3>Pengaturan Slideshow</h3>
                        <div class="slideshow-settings">
                            <div class="slideshow-list" id="slideshow-list"></div>
                            <div class="slideshow-controls">
                                <input type="url" id="slide-url-input" placeholder="https://contoh.com/gambar.jpg">
                                <button id="add-slide-url-btn" class="secondary-btn" type="button">Tambah URL</button>
                                <label class="secondary-btn" for="slide-file-input">Unggah Gambar</label>
                                <input type="file" id="slide-file-input" accept="image/png,image/jpeg,image/webp,image/gif" hidden>
                            </div>
                            <div class="settings-actions">
                                <button id="save-slides-btn" class="primary-btn" type="button">Simpan Slide</button>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="system-settings" class="admin-section">
                    <h2>Pengaturan Sistem</h2>
                    <div class="settings-section">
                        <h3>Keamanan</h3>
                        <div class="input-group">
                            <label for="current-password">Password Saat Ini</label>
                            <input type="password" id="current-password" autocomplete="current-password">
                        </div>
                        <div class="input-group">
                            <label for="new-password">Password Baru</label>
                            <input type="password" id="new-password" autocomplete="new-password">
                        </div>
                        <div class="input-group">
                            <label for="confirm-password">Konfirmasi Password</label>
                            <input type="password" id="confirm-password" autocomplete="new-password">
                        </div>
                        <button id="change-password-btn" class="primary-btn" type="button">Ubah Password</button>
                    </div>
                </section>
            </main>
        </div>
        <dialog id="reset-confirm-dialog" class="notice-modal" aria-labelledby="reset-confirm-title" aria-describedby="reset-confirm-message">
            <section class="notice-card">
                <div class="notice-icon warning" aria-hidden="true">!</div>
                <h2 id="reset-confirm-title">Reset antrean?</h2>
                <p id="reset-confirm-message">Nomor antrean dan daftar antrean aktif akan dihapus. Riwayat panggilan tetap tersimpan.</p>
                <form method="dialog" class="notice-actions">
                    <button class="secondary-btn" type="submit" value="cancel" autofocus>Batalkan</button>
                    <button class="danger-btn" type="submit" value="confirm">Ya, Reset</button>
                </form>
            </section>
        </dialog>
    </div>
<?php endif; ?>
<script src="admin.js?v=<?= (string) filemtime(__DIR__ . '/admin.js') ?>"></script>
</body>
</html>

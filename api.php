<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
app_start_session();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = app_pdo();

    if ($method === 'GET' && $action === 'state') {
        app_json_response(app_queue_state($pdo));
    }

    if ($method === 'GET' && $action === 'settings') {
        app_json_response(app_public_settings($pdo));
    }

    if ($method !== 'POST') {
        app_json_response(['error' => 'Metode permintaan tidak didukung.'], 405);
    }

    if ($action === 'ticket') {
        $pdo->beginTransaction();
        $state = $pdo->query('SELECT next_number FROM queue_state WHERE id = 1 FOR UPDATE')->fetch();
        if (!$state) {
            $pdo->rollBack();
            app_json_response(['error' => 'Database antrean belum disiapkan. Jalankan install.php.'], 503);
        }

        $ticketNumber = str_pad((string) $state['next_number'], 3, '0', STR_PAD_LEFT);
        $insert = $pdo->prepare('INSERT INTO tickets (ticket_number, status) VALUES (?, \'waiting\')');
        $insert->execute([$ticketNumber]);
        $update = $pdo->prepare(
            'UPDATE queue_state
             SET next_number = next_number + 1,
                 total_queue = total_queue + 1,
                 remaining_queue = remaining_queue + 1
             WHERE id = 1'
        );
        $update->execute();
        $pdo->commit();

        app_json_response(['ticketNumber' => $ticketNumber]);
    }

    if ($action === 'login') {
        $data = app_read_json();
        $passwordHash = app_setting($pdo, 'admin_password_hash');
        if ($passwordHash === null || !password_verify((string) ($data['password'] ?? ''), $passwordHash)) {
            app_json_response(['error' => 'Password tidak valid.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        app_json_response(['authenticated' => true, 'csrfToken' => $_SESSION['csrf_token']]);
    }

    app_require_admin();

    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        app_json_response(['loggedOut' => true]);
    }

    if ($action === 'call-next') {
        $pdo->beginTransaction();
        $pdo->query('SELECT id FROM queue_state WHERE id = 1 FOR UPDATE')->fetch();
        $ticket = $pdo->query(
            "SELECT id, ticket_number FROM tickets
             WHERE status = 'waiting' ORDER BY id LIMIT 1 FOR UPDATE"
        )->fetch();
        if (!$ticket) {
            $pdo->rollBack();
            app_json_response(['error' => 'Tidak ada antrian berikutnya.'], 409);
        }

        $updateTicket = $pdo->prepare(
            "UPDATE tickets SET status = 'called', called_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        $updateTicket->execute([$ticket['id']]);
        $updateState = $pdo->prepare(
            'UPDATE queue_state
             SET current_queue = ?,
                 processed_queue = processed_queue + 1,
                 remaining_queue = GREATEST(remaining_queue - 1, 0)
             WHERE id = 1'
        );
        $updateState->execute([$ticket['ticket_number']]);
        $event = $pdo->prepare('INSERT INTO call_events (queue_number) VALUES (?)');
        $event->execute([$ticket['ticket_number']]);
        $pdo->commit();
        app_json_response(['state' => app_queue_state($pdo)]);
    }

    if ($action === 'recall') {
        $pdo->beginTransaction();
        $state = $pdo->query('SELECT current_queue FROM queue_state WHERE id = 1 FOR UPDATE')->fetch();
        if (!$state || $state['current_queue'] === '-') {
            $pdo->rollBack();
            app_json_response(['error' => 'Belum ada nomor antrian yang dipanggil.'], 409);
        }
        $event = $pdo->prepare('INSERT INTO call_events (queue_number) VALUES (?)');
        $event->execute([$state['current_queue']]);
        $pdo->commit();
        app_json_response(['state' => app_queue_state($pdo)]);
    }

    if ($action === 'recall-history') {
        $data = app_read_json();
        $number = trim((string) ($data['number'] ?? ''));
        if (preg_match('/^[0-9]{1,32}$/', $number) !== 1) {
            app_json_response(['error' => 'Nomor antrean tidak valid.'], 400);
        }

        $exists = $pdo->prepare('SELECT id FROM call_events WHERE queue_number = ? LIMIT 1');
        $exists->execute([$number]);
        if (!$exists->fetch()) {
            app_json_response(['error' => 'Nomor tersebut tidak ada di riwayat panggilan.'], 404);
        }

        $event = $pdo->prepare('INSERT INTO call_events (queue_number) VALUES (?)');
        $event->execute([$number]);
        app_json_response(['state' => app_queue_state($pdo)]);
    }

    if ($action === 'reset') {
        $pdo->beginTransaction();
        $pdo->query('SELECT id FROM queue_state WHERE id = 1 FOR UPDATE')->fetch();
        $pdo->exec('DELETE FROM tickets');
        $pdo->exec('DELETE FROM call_events');
        $pdo->exec(
            "UPDATE queue_state
             SET current_queue = '-', next_number = 1, total_queue = 0,
                 processed_queue = 0, remaining_queue = 0
             WHERE id = 1"
        );
        $pdo->commit();
        app_json_response(['state' => app_queue_state($pdo)]);
    }

    if ($action === 'note') {
        $data = app_read_json();
        $note = trim((string) ($data['note'] ?? ''));
        if (mb_strlen($note) > 2000) {
            app_json_response(['error' => 'Catatan maksimal 2.000 karakter.'], 400);
        }
        $statement = $pdo->prepare('UPDATE queue_state SET queue_note = ? WHERE id = 1');
        $statement->execute([$note]);
        app_json_response(['state' => app_queue_state($pdo)]);
    }

    if ($action === 'save-settings') {
        $data = app_read_json();
        $institution = trim((string) ($data['instansiNama'] ?? ''));
        $runningText = trim((string) ($data['runningText'] ?? ''));
        if ($institution === '' || mb_strlen($institution) > 180) {
            app_json_response(['error' => 'Nama instansi wajib diisi dan maksimal 180 karakter.'], 400);
        }
        if (mb_strlen($runningText) > 1000) {
            app_json_response(['error' => 'Running text maksimal 1.000 karakter.'], 400);
        }

        $pdo->beginTransaction();
        app_set_setting($pdo, 'instansi_name', $institution);
        app_set_setting($pdo, 'running_text', $runningText);
        $pdo->commit();
        app_json_response(['settings' => app_public_settings($pdo)]);
    }

    if ($action === 'save-slides') {
        $data = app_read_json();
        $slides = $data['slides'] ?? null;
        if (!is_array($slides) || count($slides) > 20) {
            app_json_response(['error' => 'Daftar slide tidak valid atau melebihi 20 gambar.'], 400);
        }

        $cleanSlides = [];
        foreach ($slides as $slide) {
            $src = trim((string) (is_array($slide) ? ($slide['src'] ?? '') : ''));
            if ($src === '' || mb_strlen($src) > 2048) {
                app_json_response(['error' => 'Alamat gambar slide tidak valid.'], 400);
            }
            $isWebUrl = filter_var($src, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($src, PHP_URL_SCHEME)), ['http', 'https'], true);
            $isLocalImage = preg_match('~^(?:\.\./)?(?:assets|uploads)/[A-Za-z0-9._/-]+\.(?:png|jpe?g|webp|gif)$~i', $src) === 1;
            if (!$isWebUrl && !$isLocalImage) {
                app_json_response(['error' => 'Slide harus memakai URL HTTP(S) atau file gambar lokal.'], 400);
            }
            $cleanSlides[] = ['src' => $src];
        }

        $encoded = json_encode($cleanSlides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            app_json_response(['error' => 'Daftar slide tidak dapat disimpan.'], 500);
        }
        app_set_setting($pdo, 'slides', $encoded);
        app_json_response(['settings' => app_public_settings($pdo)]);
    }

    if ($action === 'upload-image') {
        if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
            app_json_response(['error' => 'Pilih file gambar terlebih dahulu.'], 400);
        }
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            app_json_response(['error' => 'Upload gambar gagal atau ukuran file melebihi 5 MB.'], 400);
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!is_string($mime) || !isset($extensions[$mime])) {
            app_json_response(['error' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.'], 400);
        }

        $uploadDirectory = __DIR__ . '/uploads';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            app_json_response(['error' => 'Folder upload tidak dapat dibuat.'], 500);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $filename)) {
            app_json_response(['error' => 'Gambar gagal disimpan di server.'], 500);
        }

        $path = 'uploads/' . $filename;
        $type = ($_POST['type'] ?? '') === 'logo' ? 'logo' : 'slide';
        if ($type === 'logo') {
            app_set_setting($pdo, 'logo_path', $path);
        } else {
            $settings = app_public_settings($pdo);
            $settings['slides'][] = ['src' => $path];
            $encoded = json_encode($settings['slides'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                app_json_response(['error' => 'Daftar slide tidak dapat disimpan.'], 500);
            }
            app_set_setting($pdo, 'slides', $encoded);
        }
        app_json_response(['settings' => app_public_settings($pdo)]);
    }

    if ($action === 'change-password') {
        $data = app_read_json();
        $current = (string) ($data['currentPassword'] ?? '');
        $newPassword = (string) ($data['newPassword'] ?? '');
        $confirm = (string) ($data['confirmPassword'] ?? '');
        $storedHash = app_setting($pdo, 'admin_password_hash');
        if ($storedHash === null || !password_verify($current, $storedHash)) {
            app_json_response(['error' => 'Password saat ini tidak valid.'], 400);
        }
        if ($newPassword !== $confirm) {
            app_json_response(['error' => 'Password baru dan konfirmasi tidak cocok.'], 400);
        }
        if (strlen($newPassword) < 6) {
            app_json_response(['error' => 'Password baru minimal 6 karakter.'], 400);
        }
        app_set_setting($pdo, 'admin_password_hash', password_hash($newPassword, PASSWORD_DEFAULT));
        app_json_response(['message' => 'Password berhasil diubah.']);
    }

    app_json_response(['error' => 'Aksi tidak ditemukan.'], 404);
} catch (PDOException $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($error->getMessage());
    app_json_response(['error' => 'Terjadi kesalahan database. Periksa koneksi MySQL dan tabel aplikasi.'], 500);
}

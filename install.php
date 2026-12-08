<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Jalankan installer dari terminal: php install.php\n");
}

require __DIR__ . '/config.php';

try {
    $databaseName = app_db_name();
    $server = app_pdo(true);
    $server->exec(
        'CREATE DATABASE IF NOT EXISTS `' . $databaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $pdo = app_pdo();

    $statements = [
        "CREATE TABLE IF NOT EXISTS queue_state (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            current_queue VARCHAR(32) NOT NULL DEFAULT '-',
            next_number INT UNSIGNED NOT NULL DEFAULT 1,
            total_queue INT UNSIGNED NOT NULL DEFAULT 0,
            processed_queue INT UNSIGNED NOT NULL DEFAULT 0,
            remaining_queue INT UNSIGNED NOT NULL DEFAULT 0,
            queue_note TEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS tickets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ticket_number VARCHAR(32) NOT NULL,
            status ENUM('waiting', 'called') NOT NULL DEFAULT 'waiting',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            called_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_tickets_status_id (status, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS call_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            queue_number VARCHAR(32) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS app_settings (
            setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
            setting_value LONGTEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }

    $statement = $pdo->prepare(
        'INSERT IGNORE INTO queue_state
            (id, current_queue, next_number, total_queue, processed_queue, remaining_queue, queue_note)
         VALUES (1, \'-\', 1, 0, 0, 0, ?)'
    );
    $statement->execute([APP_DEFAULT_QUEUE_NOTE]);

    $defaultSettings = [
        'instansi_name' => APP_DEFAULT_INSTITUTION,
        'running_text' => APP_DEFAULT_RUNNING_TEXT,
        'logo_path' => 'assets/logo.png',
        'slides' => json_encode([
            ['src' => 'assets/slide1.png'],
            ['src' => 'assets/slide2.jpg'],
            ['src' => 'assets/slide3.png'],
        ], JSON_UNESCAPED_SLASHES),
        'admin_password_hash' => password_hash(APP_DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT),
    ];
    $insertSetting = $pdo->prepare(
        'INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (?, ?)'
    );
    foreach ($defaultSettings as $key => $value) {
        $insertSetting->execute([$key, $value]);
    }

    echo "Instalasi selesai. Database: {$databaseName}\n";
    echo "Password admin awal: " . APP_DEFAULT_ADMIN_PASSWORD . "\n";
    echo "Buka /antrian_php/ untuk display, /antrian_php/pasien.php untuk pasien, dan /antrian_php/admin.php untuk admin.\n";
} catch (PDOException $error) {
    fwrite(STDERR, "Koneksi/instalasi MySQL gagal: " . $error->getMessage() . "\n");
    exit(1);
}

<?php
declare(strict_types=1);

const APP_DEFAULT_ADMIN_PASSWORD = 'admin123';
const APP_DEFAULT_INSTITUTION = 'RSU PKU Muhammadiyah Delanggu';
const APP_DEFAULT_RUNNING_TEXT = 'Selamat datang di RSU PKU Muhammadiyah Delanggu. Untuk pendaftaran pasien baru, silakan hubungi petugas administrasi.';
const APP_DEFAULT_QUEUE_NOTE = 'Silakan menunggu nomor antrian Anda dipanggil';

function app_config(string $name, string $default): string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

function app_db_name(): string
{
    $name = app_config('ANTRIAN_DB_NAME', 'antrian');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new RuntimeException('Nama database hanya boleh berisi huruf, angka, dan garis bawah.');
    }

    return $name;
}

function app_pdo(bool $withoutDatabase = false): PDO
{
    static $connections = [];
    $key = $withoutDatabase ? 'server' : 'database';
    if (isset($connections[$key])) {
        return $connections[$key];
    }

    $host = app_config('ANTRIAN_DB_HOST', '127.0.0.1');
    $port = app_config('ANTRIAN_DB_PORT', '3306');
    $database = $withoutDatabase ? '' : ';dbname=' . app_db_name();
    $dsn = "mysql:host={$host};port={$port}{$database};charset=utf8mb4";

    $connections[$key] = new PDO(
        $dsn,
        app_config('ANTRIAN_DB_USER', 'root'),
        app_config('ANTRIAN_DB_PASSWORD', ''),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $connections[$key];
}

function app_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function app_setting(PDO $pdo, string $key, ?string $default = null): ?string
{
    $statement = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ?');
    $statement->execute([$key]);
    $value = $statement->fetchColumn();

    return $value === false ? $default : (string) $value;
}

function app_set_setting(PDO $pdo, string $key, string $value): void
{
    $statement = $pdo->prepare(
        'INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $statement->execute([$key, $value]);
}

function app_read_json(): array
{
    $raw = file_get_contents('php://input');
    try {
        $data = json_decode($raw === false ? '' : $raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        app_json_response(['error' => 'Format JSON tidak valid.'], 400);
    }

    if (!is_array($data)) {
        app_json_response(['error' => 'Isi permintaan tidak valid.'], 400);
    }

    return $data;
}

function app_json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function app_require_admin(): void
{
    if (empty($_SESSION['admin_logged_in'])) {
        app_json_response(['error' => 'Silakan login sebagai admin terlebih dahulu.'], 401);
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
        app_json_response(['error' => 'Sesi keamanan tidak valid. Muat ulang halaman admin.'], 403);
    }
}

function app_public_settings(PDO $pdo): array
{
    $slidesJson = app_setting(
        $pdo,
        'slides',
        json_encode([
            ['src' => 'assets/slide1.png'],
            ['src' => 'assets/slide2.jpg'],
            ['src' => 'assets/slide3.png'],
        ], JSON_UNESCAPED_SLASHES)
    );
    $slides = json_decode((string) $slidesJson, true);
    if (is_array($slides)) {
        foreach ($slides as &$slide) {
            if (is_array($slide) && isset($slide['src']) && str_starts_with((string) $slide['src'], '../assets/')) {
                $slide['src'] = substr((string) $slide['src'], 3);
            }
        }
        unset($slide);
    }

    $logoPath = app_setting($pdo, 'logo_path', 'assets/logo.png');
    if (is_string($logoPath) && str_starts_with($logoPath, '../assets/')) {
        $logoPath = substr($logoPath, 3);
    }

    return [
        'instansiNama' => app_setting($pdo, 'instansi_name', APP_DEFAULT_INSTITUTION),
        'runningText' => app_setting($pdo, 'running_text', APP_DEFAULT_RUNNING_TEXT),
        'logoPath' => $logoPath,
        'slides' => is_array($slides) ? $slides : [],
    ];
}

function app_queue_state(PDO $pdo): array
{
    $state = $pdo->query(
        'SELECT current_queue, total_queue, processed_queue, remaining_queue, queue_note
         FROM queue_state WHERE id = 1'
    )->fetch();

    if (!$state) {
        throw new RuntimeException('Data antrean belum disiapkan. Jalankan install.php terlebih dahulu.');
    }

    $queueList = $pdo->query(
        "SELECT ticket_number FROM tickets WHERE status = 'waiting' ORDER BY id"
    )->fetchAll(PDO::FETCH_COLUMN);

    $events = $pdo->query(
        'SELECT id, queue_number AS number, created_at
         FROM call_events ORDER BY id DESC LIMIT 50'
    )->fetchAll();
    $events = array_reverse($events);

    $lastEventId = $pdo->query('SELECT COALESCE(MAX(id), 0) FROM call_events')->fetchColumn();

    return [
        'queueList' => $queueList,
        'currentQueue' => (string) $state['current_queue'],
        'totalQueue' => (int) $state['total_queue'],
        'processedQueue' => (int) $state['processed_queue'],
        'remainingQueue' => (int) $state['remaining_queue'],
        'queueNote' => (string) $state['queue_note'],
        'callEventId' => (int) $lastEventId,
        'callEvents' => array_map(
            static fn(array $event): array => [
                'id' => (int) $event['id'],
                'number' => (string) $event['number'],
                'createdAt' => (string) $event['created_at'],
            ],
            $events
        ),
    ];
}

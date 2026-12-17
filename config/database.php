
<?php

// ---------- Környezeti változók ----------
require_once dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$getEnv = static function ($key, $default = null) {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    return ($value === false || $value === null) ? $default : $value;
};

// ---------- Alapbeállítások ----------
define('BASE_URL', $getEnv('APP_BASE_URL', '/schoolhub'));

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------- Supabase PostgreSQL kapcsolat ----------
try {
    $host = $getEnv('DB_HOST');
    $port = $getEnv('DB_PORT', '5432');
    $name = $getEnv('DB_NAME', 'postgres');
    $user = $getEnv('DB_USER');
    $pass = $getEnv('DB_PASSWORD');
    $sslmode = $getEnv('DB_SSLMODE', 'require');

    if (!$host || !$user || !$pass) {
        throw new RuntimeException('Hiányzó adatbázis-konfiguráció.');
    }

    $dsn = "pgsql:host=$host;port=$port;dbname=$name;sslmode=$sslmode";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

} catch (Throwable $e) {
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(500);
    die('Nem sikerült csatlakozni az adatbázishoz.');
}

// ---------- Segédfüggvények ----------

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function require_login() {
    if (empty($_SESSION['user_id'])) {
        redirect('/login.php');
    }
}

function flash($message, $type = 'success') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }

    return null;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check() {
    $sent = $_POST['csrf'] ?? '';

    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        die('Érvénytelen kérés. Térj vissza az előző oldalra, és próbáld újra.');
    }
}

function format_date($date) {
    return date('Y.m.d.', strtotime($date));
}

function valid_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);

    return $d && $d->format('Y-m-d') === $date;
}

function role_label($role) {
    $labels = [
        'diak' => 'Diák',
        'tanar' => 'Tanár',
        'admin' => 'Admin'
    ];

    return $labels[$role] ?? $role;
}

function require_role($roles) {
    require_login();

    if (!in_array($_SESSION['role'] ?? '', (array)$roles, true)) {
        http_response_code(403);
        die('Nincs jogosultságod ehhez az oldalhoz.');
    }
}

function home_path() {
    switch ($_SESSION['role'] ?? '') {
        case 'admin':
            return '/pages/classes.php';
        case 'tanar':
            return '/pages/subjects.php';
        default:
            return '/pages/dashboard.php';
    }
}

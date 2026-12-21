<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| CHANGE BASE_URL IF YOUR FOLDER NAME IS DIFFERENT
| Example: if your URL is http://localhost/quiz_app/
| keep it as /quiz_app
| If you put files directly in htdocs, set it to ''
|--------------------------------------------------------------------------
*/
$scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// If running from /quiz_app/student/dashboard.php or /quiz_app/admin/dashboard.php, go one level up
if (basename($scriptName) === 'student' || basename($scriptName) === 'admin') {
    $scriptName = dirname($scriptName);
}

$scriptName = rtrim($scriptName, '/');
define('BASE_URL', $scriptName === '/' ? '' : $scriptName);

/*$DB_HOST = 'localhost';
$DB_NAME = 'quiz_app';
$DB_USER = 'root';
$DB_PASS = '';*/
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'quiz_app';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
];

if (getenv('DB_HOST')) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
}

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

try {
    $db = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . h($e->getMessage()));
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf() {
    if (
        empty($_POST['csrf']) ||
        empty($_SESSION['csrf']) ||
        !hash_equals($_SESSION['csrf'], $_POST['csrf'])
    ) {
        http_response_code(419);
        die('Invalid CSRF token.');
    }
}

function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        echo '<div class="alert alert-' . h($flash['type']) . ' alert-dismissible fade show" role="alert">';
        echo h($flash['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
    }
}

function is_logged() {
    return !empty($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged()) {
        set_flash('warning', 'Please login first.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        set_flash('danger', 'Admin access only.');
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

function require_student() {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'student') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    }
}
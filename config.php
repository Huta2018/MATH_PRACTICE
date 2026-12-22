<?php

// ==========================================
// 1. APPLICATION CONFIGURATION
// ==========================================

define('BASE_URL', '');

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// ==========================================
// 2. SESSION MANAGEMENT
// ==========================================

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (
            getenv('RENDER') === 'true' ||
            (!empty($_SERVER['HTTPS']) &&
             $_SERVER['HTTPS'] !== 'off')
        ),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// ==========================================
// 3. DATABASE CONFIGURATION
// ==========================================

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'quiz_app';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS');

if ($password === false) {
    $password = '';
}

// ==========================================
// 4. DATABASE CONNECTION
// ==========================================

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => true,
    PDO::ATTR_TIMEOUT => 15
];

// Enable SSL for TiDB Cloud
if (getenv('DB_HOST')) {

    $options[PDO::MYSQL_ATTR_SSL_CA] =
        '/etc/ssl/certs/ca-certificates.crt';

    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
}

try {

    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

    $db = new PDO(
        $dsn,
        $username,
        $password,
        $options
    );

    // Compatibility with both variable names
    $pdo = $db;

} catch (PDOException $e) {

    error_log(
        'Database connection failed: ' . $e->getMessage()
    );

    http_response_code(503);

    exit('Database connection failed. Please try again later.');
}

// ==========================================
// 5. HTML ESCAPING
// ==========================================

function h($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// ==========================================
// 6. CHECK LOGIN STATUS
// ==========================================

function is_logged(): bool
{
    return isset($_SESSION['user_id'])
        && (int) $_SESSION['user_id'] > 0
        && in_array(
            $_SESSION['role'] ?? '',
            ['admin', 'student'],
            true
        );
}

// ==========================================
// 7. REQUIRE LOGIN
// ==========================================

function require_login(): void
{
    if (!is_logged()) {

        set_flash(
            'warning',
            'Please log in to continue.'
        );

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

// ==========================================
// 8. ADMIN AUTHENTICATION
// ==========================================

function require_admin(): void
{
    require_login();

    if (($_SESSION['role'] ?? '') !== 'admin') {

        set_flash(
            'danger',
            'You are not authorized to access this page.'
        );

        header(
            'Location: ' . BASE_URL . '/student/dashboard.php'
        );

        exit;
    }
}

// ==========================================
// 9. STUDENT AUTHENTICATION
// ==========================================

function require_student(): void
{
    require_login();

    if (($_SESSION['role'] ?? '') !== 'student') {

        set_flash(
            'danger',
            'This page is for students only.'
        );

        header(
            'Location: ' . BASE_URL . '/admin/dashboard.php'
        );

        exit;
    }
}

// ==========================================
// 10. GENERATE CSRF TOKEN
// ==========================================

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// ==========================================
// 11. VERIFY CSRF TOKEN
// ==========================================

function verify_csrf(): void
{
    $submittedToken = $_POST['csrf'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $submittedToken)
    ) {

        http_response_code(403);

        exit(
            'Invalid or expired request. ' .
            'Please refresh the page and try again.'
        );
    }
}

// ==========================================
// 12. SET FLASH MESSAGE
// ==========================================

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

// ==========================================
// 13. DISPLAY FLASH MESSAGE
// ==========================================

function show_flash(): void
{
    if (!isset($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];

    unset($_SESSION['flash']);

    $allowedTypes = [
        'success',
        'danger',
        'warning',
        'info',
        'primary',
        'secondary'
    ];

    $type = in_array(
        $flash['type'] ?? '',
        $allowedTypes,
        true
    ) ? $flash['type'] : 'info';

    $message = h($flash['message'] ?? '');

    echo '<div class="alert alert-' . h($type) .
         ' alert-dismissible fade show" role="alert">';

    echo $message;

    echo '<button type="button"
                  class="btn-close"
                  data-bs-dismiss="alert"
                  aria-label="Close"></button>';

    echo '</div>';
}

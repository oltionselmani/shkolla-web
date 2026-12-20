<?php
/**
 * Bootstrap i aplikacionit: konfigurimi, sesioni, autorizimi, CSRF dhe ngarkimi i sigurt i fotove.
 *
 * Përfshihet automatikisht nga config/config.php dhe classes/Database.php,
 * prandaj çdo faqe që përdor header-in ose ndonjë klasë e merr vetvetiu.
 *
 * Të dhënat sekrete (databaza, email-i) NUK ruhen këtu. Ato lexohen nga:
 *   1. config/config.local.php  (nuk ruhet në git; shih config/config.example.php)
 *   2. variablat e mjedisit (DB_HOST, DB_USER, DB_PASS, DB_NAME, BASE_URL, MAIL_USER, MAIL_PASS ...)
 *   3. vlerat e paracaktuara për XAMPP (root pa fjalëkalim, databaza "kuvendi-lezhes")
 */

if (defined('APP_BOOTSTRAPPED')) {
    return;
}
define('APP_BOOTSTRAPPED', true);

define('APP_ROOT', dirname(__DIR__));

/* ---------------------------------------------------------------
 * Konfigurimi
 * ------------------------------------------------------------- */

$__app_local = [];
if (is_file(__DIR__ . '/config.local.php')) {
    $__app_local = require __DIR__ . '/config.local.php';
    if (!is_array($__app_local)) {
        $__app_local = [];
    }
}

/**
 * Kthen vlerën e një çelësi konfigurimi: config.local.php -> variabël mjedisi -> vlera e paracaktuar.
 */
function app_config(string $key, $default = null)
{
    global $__app_local;
    if (array_key_exists($key, $__app_local)) {
        return $__app_local[$key];
    }
    $env = getenv($key);
    if ($env !== false && $env !== '') {
        return $env;
    }
    return $default;
}

if (!defined('BASE_URL')) {
    $base = (string) app_config('BASE_URL', 'http://localhost/kuvendi-lezhes/');
    define('BASE_URL', rtrim($base, '/') . '/');
}

define('APP_DEBUG', filter_var(app_config('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN));

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

/* ---------------------------------------------------------------
 * Output buffering: disa faqe shkruajnë HTML para se të bëjnë header('Location: ...').
 * XAMPP e lejon këtë (output_buffering=4096); këtu e sigurojmë edhe në hostet ku është i fikur.
 * ------------------------------------------------------------- */
if (PHP_SAPI !== 'cli' && ob_get_level() === 0) {
    ob_start();
}

/* ---------------------------------------------------------------
 * Sesioni (cookie HttpOnly + SameSite=Lax, Secure kur faqja është në HTTPS)
 * ------------------------------------------------------------- */

function app_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return strncmp(BASE_URL, 'https://', 8) === 0;
}

function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (headers_sent()) {
        // Nuk mund të nisim sesionin pas daljes; mos e prish faqen.
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => app_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

app_session_start();

/* ---------------------------------------------------------------
 * Autorizimi
 * ------------------------------------------------------------- */

/** Rolet e lejuara dhe flamuri i sesionit që vendoset gjatë login-it. */
const APP_ROLE_FLAGS = [
    'admin'     => 'is_admin',
    'prof'      => 'is_prof',
    'prind'     => 'is_prind',
    'publisher' => 'is_publisher',
    'member'    => 'is_member',
];

function current_user_id(): int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}

function user_has_role(string $role): bool
{
    $flag = APP_ROLE_FLAGS[$role] ?? null;
    return $flag !== null && !empty($_SESSION[$flag]) && current_user_id() > 0;
}

/**
 * Ndalon faqen nëse përdoruesi nuk është i kyçur me njërin nga rolet e dhëna.
 * Përdorim: require_role('admin');  ose  require_role('prof', 'admin');
 */
function require_role(string ...$roles): void
{
    foreach ($roles as $role) {
        if (user_has_role($role)) {
            return;
        }
    }
    if (!headers_sent()) {
        header('Location: ' . BASE_URL . 'llogaria/login_form.php');
    } else {
        echo '<script>window.location.href=' . json_encode(BASE_URL . 'llogaria/login_form.php') . ';</script>';
    }
    exit;
}

/** Përdoret kur ID-ja ekziston por përdoruesi nuk ka të drejtë ta shohë. */
function deny_access(string $message = 'Nuk keni qasje në këtë faqe.'): void
{
    http_response_code(403);
    echo "<div class='container my-5'><div class='alert alert-danger text-center shadow-sm'>"
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
        . '</div></div>';
    exit;
}

/* ---------------------------------------------------------------
 * CSRF (për veprimet që ndryshojnë të dhëna përmes linkut GET: fshi, aprovo, refuzo)
 * ------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Kthen "&token=..." për t'u shtuar në fund të një linku veprimi. */
function csrf_query(): string
{
    return '&token=' . urlencode(csrf_token());
}

function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? $_GET['token'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(400);
        echo "<div class='container my-5'><div class='alert alert-danger text-center'>"
            . 'Kërkesa nuk është valide (token i pavlefshëm). Kthehuni mbrapa dhe provoni përsëri.'
            . '</div></div>';
        exit;
    }
}

/* ---------------------------------------------------------------
 * Ndihmës të tjerë
 * ------------------------------------------------------------- */

/** Escape për HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Ruaj një foto të ngarkuar në mënyrë të sigurt.
 *
 * - kontrollon llojin real të skedarit (finfo + getimagesize), jo atë që dërgon shfletuesi
 * - lejon vetëm JPG, PNG, GIF, WEBP
 * - i jep emër të rastësishëm me prapashtesën e saktë (asnjëherë .php)
 *
 * @return array{0: ?string, 1: ?string} [emri i skedarit ose null, mesazhi i gabimit ose null]
 */
function save_uploaded_image(array $file, string $destDir, string $prefix = '', int $maxBytes = 5242880): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return [null, 'Skedari nuk u ngarkua.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'Skedari është shumë i madh.'];
        }
        return [null, 'Gabim gjatë ngarkimit të skedarit.'];
    }
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
        return [null, 'Skedari nuk mund të jetë më i madh se ' . round($maxBytes / 1048576, 1) . 'MB.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return [null, 'Skedari nuk është valid.'];
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Lejohen vetëm foto JPG, PNG, GIF ose WEBP.'];
    }

    $destDir = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR;
    if (!is_dir($destDir) && !mkdir($destDir, 0755, true) && !is_dir($destDir)) {
        return [null, 'Dosja e ngarkimeve nuk mund të krijohej.'];
    }

    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
    $name = time() . '_' . ($safePrefix !== '' ? $safePrefix . '_' : '') . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], $destDir . $name)) {
        return [null, 'Gabim gjatë ruajtjes së skedarit.'];
    }
    @chmod($destDir . $name, 0644);

    return [$name, null];
}

/** Kontrollon që një emër skedari i ruajtur në DB nuk përmban shtigje (../). */
function safe_filename(?string $name): ?string
{
    if ($name === null || $name === '') {
        return null;
    }
    $base = basename($name);
    return ($base === $name && $base !== '.' && $base !== '..') ? $base : null;
}

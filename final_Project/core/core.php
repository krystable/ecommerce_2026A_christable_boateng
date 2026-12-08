<?php
/**
 * core.php — included at the top of every view, action and entry script.
 * Starts the session, sets CORS/security headers, registers the error logger
 * and defines small shared helpers. No SQL and no page markup live here.
 */

declare(strict_types=1);

date_default_timezone_set('Africa/Accra');

define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', 'Hisense Ghana Store');
define('CURRENCY', 'GHS');
define('CURRENCY_SYMBOL', 'GH₵');
define('FREE_DELIVERY_THRESHOLD', 3000.00);
define('DELIVERY_FEE', 80.00);
define('PRODUCTS_PER_PAGE', 12);
define('ROLE_ADMIN', 1);
define('LOW_STOCK_LEVEL', 5);
define('ROLE_CUSTOMER', 2);

/* ------------------------------------------------------------------ *
 * Error logger — everything goes to error/error.log, never the screen
 * ------------------------------------------------------------------ */
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/error/error.log');
error_reporting(E_ALL);

function log_error(string $message, array $context = []): void
{
    $line = sprintf(
        "[%s] %s %s%s\n",
        date('Y-m-d H:i:s'),
        $_SERVER['REQUEST_METHOD'] ?? 'CLI',
        $message,
        $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : ''
    );
    @file_put_contents(APP_ROOT . '/error/error.log', $line, FILE_APPEND | LOCK_EX);
}

set_error_handler(function (int $no, string $str, string $file, int $line): bool {
    log_error("PHP error [$no] $str", ['file' => $file, 'line' => $line]);
    return true;
});

set_exception_handler(function (Throwable $e): void {
    log_error(get_class($e) . ': ' . $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!doctype html><meta charset="utf-8"><title>Something went wrong</title>'
       . '<div style="font-family:system-ui;max-width:520px;margin:15vh auto;text-align:center">'
       . '<h1 style="color:#00a3a1">Something went wrong</h1>'
       . '<p>We could not complete your request. Please try again in a moment.</p>'
       . '<p><a href="' . htmlspecialchars(url('index.php')) . '">Back to the store</a></p></div>';
});

/* ------------------------------------------------------------------ *
 * Session
 * ------------------------------------------------------------------ */
/** True on HTTPS, including behind a proxy or load balancer that terminates TLS. */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ]);
    session_name('HISENSESESS');
    session_start();
}

/* ------------------------------------------------------------------ *
 * CORS + security headers (same-origin only; Paystack is whitelisted)
 * ------------------------------------------------------------------ */
if (!headers_sent() && PHP_SAPI !== 'cli') {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $self   = (isset($_SERVER['HTTP_HOST']) ? (is_https() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '');
    if ($origin !== '' && $origin === $self) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST');
        header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    if (is_https()) header('Strict-Transport-Security: max-age=31536000');
}

/* ------------------------------------------------------------------ *
 * URL helpers — work under XAMPP htdocs sub-folders and `php -S`
 * ------------------------------------------------------------------ */
function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(APP_ROOT);
    $base = '';
    if ($docRoot && $appRoot && str_starts_with($appRoot, $docRoot)) {
        $rel = trim(str_replace('\\', '/', substr($appRoot, strlen($docRoot))), '/');
        if ($rel !== '') {
            $base = '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
        }
    }
    return $base;
}

function url(string $path = '', array $query = []): string
{
    $u = base_url() . '/' . ltrim($path, '/');
    if ($query) {
        $query = array_filter($query, fn($v) => $v !== null && $v !== '');
        if ($query) $u .= '?' . http_build_query($query);
    }
    return $u;
}

/** URL for a stored image path (relative to project root) with fallback. */
function image_url(?string $path, string $fallback = 'images/products/placeholder.svg'): string
{
    $path = $path ?: $fallback;
    if (!is_file(APP_ROOT . '/' . $path)) $path = $fallback;
    return url($path);
}

/** Representative product photo for a category tile/menu (matched on name so admin-added categories still get a fallback). */
function category_image(string $catName): string
{
    $map = [
        'laser' => 'laser-100-l9.jpg', 'tele' => 'tv-65-qled.jpg', 'tv' => 'tv-65-qled.jpg',
        'refrig' => 'fridge-528-sbs.jpg', 'fridge' => 'fridge-528-sbs.jpg', 'freez' => 'freezer-198-chest.jpg',
        'air' => 'ac-15-inverter.jpg', 'wash' => 'washer-12-front.jpg', 'laund' => 'washer-12-front.jpg',
        'audio' => 'soundbar-ax3120q.jpg', 'sound' => 'soundbar-ax3120q.jpg', 'kitchen' => 'airfryer-57.jpg',
        'cook' => 'cooker-90-gas.jpg', 'phone' => 'phone-h72pro.jpg',
    ];
    $n = strtolower($catName);
    foreach ($map as $needle => $file) {
        if (str_contains($n, $needle)) return url('images/products/' . $file);
    }
    return url('images/products/placeholder.svg');
}

function redirect(string $path, array $query = []): never
{
    header('Location: ' . url($path, $query));
    exit;
}

/** Redirect back to a same-site page (used by actions); falls back to $default. */
function redirect_back(string $default = 'index.php'): never
{
    $ref = $_POST['return_to'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    $parts = parse_url($ref);
    if ($ref !== '' && (!isset($parts['host']) || $parts['host'] === ($_SERVER['HTTP_HOST'] ?? '') || $parts['host'] . ':' . ($parts['port'] ?? '') === ($_SERVER['HTTP_HOST'] ?? ''))) {
        $target = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        header('Location: ' . $target);
        exit;
    }
    redirect($default);
}

/* ------------------------------------------------------------------ *
 * Output / formatting helpers
 * ------------------------------------------------------------------ */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|int|string $amount): string
{
    return CURRENCY_SYMBOL . ' ' . number_format((float) $amount, 2);
}

function delivery_fee(float $subtotal): float
{
    return ($subtotal <= 0 || $subtotal >= FREE_DELIVERY_THRESHOLD) ? 0.0 : DELIVERY_FEE;
}

/* ------------------------------------------------------------------ *
 * Flash messages + sticky form input
 * ------------------------------------------------------------------ */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function keep_old_input(array $data): void
{
    unset($data['password'], $data['confirm_password'], $data['current_password'], $data['new_password'], $data['csrf_token']);
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function clear_old_input(): void
{
    unset($_SESSION['old']);
}

/* ------------------------------------------------------------------ *
 * CSRF protection
 * ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

/** Use at the top of every POST action. */
function require_post_with_csrf(string $fallback = 'index.php'): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        redirect($fallback);
    }
    if (!verify_csrf()) {
        log_error('CSRF token mismatch', ['uri' => $_SERVER['REQUEST_URI'] ?? '']);
        if (is_ajax()) json_response(['ok' => false, 'message' => 'Your session expired. Refresh the page and try again.'], 419);
        flash('error', 'Your session expired. Please try again.');
        redirect_back($fallback);
    }
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/* ------------------------------------------------------------------ *
 * Auth helpers
 * ------------------------------------------------------------------ */
function is_logged_in(): bool
{
    return !empty($_SESSION['customer_id']);
}

function current_customer_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['customer_id'] : null;
}

function is_admin(): bool
{
    return is_logged_in() && (int) ($_SESSION['user_role'] ?? 0) === ROLE_ADMIN;
}

function require_login(): void
{
    // Drop sessions for accounts that no longer exist (when the customer controller is loaded).
    if (function_exists('ensure_session_customer_ctr')) ensure_session_customer_ctr();
    if (!is_logged_in()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? url('index.php');
        flash('info', 'Please log in to continue.');
        redirect('views/login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for store administrators only.');
        redirect('index.php');
    }
}

/**
 * Guest cart key. The course schema calls this column `ip_add`; a random
 * per-browser key is stored there instead of the raw IP so guests behind the
 * same network don't share a cart.
 */
function guest_key(): string
{
    if (empty($_COOKIE['hs_guest']) || !preg_match('/^[a-f0-9]{32}$/', (string) $_COOKIE['hs_guest'])) {
        $key = bin2hex(random_bytes(16));
        if (!headers_sent()) {
            setcookie('hs_guest', $key, ['expires' => time() + 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        }
        $_COOKIE['hs_guest'] = $key;
    }
    return $_COOKIE['hs_guest'];
}

/* ------------------------------------------------------------------ *
 * File uploads (product + profile images)
 * ------------------------------------------------------------------ */
/**
 * Validate and move an uploaded image. Returns the stored relative path,
 * null if no file was sent, or throws RuntimeException with a user message.
 */
function handle_image_upload(string $field, string $subdir, int $maxBytes = 2_000_000): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('Images must be smaller than ' . round($maxBytes / 1_000_000, 1) . ' MB.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Please upload a JPG, PNG, WEBP or GIF image.');
    }
    $dir = APP_ROOT . '/images/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('The image could not be saved.');
    }
    return 'images/' . $subdir . '/' . $name;
}

/** Delete a previously uploaded image (only inside images/, never seed art). */
function delete_uploaded_image(?string $path): void
{
    if (!$path || !preg_match('#^images/(products|customers)/[a-f0-9]{16}\.(jpg|png|webp|gif)$#', $path)) return;
    $full = APP_ROOT . '/' . $path;
    if (is_file($full)) @unlink($full);
}

/**
 * Validate and store an uploaded PDF (manuals, brochures) in downloads/.
 * Returns [relative path, size]. Throws RuntimeException with a user message.
 */
function handle_pdf_upload(string $field, int $maxBytes = 10_000_000): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Choose a PDF file to upload.');
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('The file could not be uploaded. Please try again.');
    if ($file['size'] > $maxBytes) throw new RuntimeException('PDFs must be smaller than ' . round($maxBytes / 1_000_000) . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
    if ($mime !== 'application/pdf' || $head !== '%PDF-') throw new RuntimeException('Please upload a PDF file.');
    $dir = APP_ROOT . '/downloads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(8)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('The file could not be saved.');
    return ['downloads/' . $name, (int) $file['size']];
}

function delete_uploaded_pdf(?string $path): void
{
    if (!$path || !preg_match('#^downloads/[a-f0-9]{16}\.pdf$#', $path)) return;
    $full = APP_ROOT . '/' . $path;
    if (is_file($full)) @unlink($full);
}

/** Human-readable file size. */
function file_size_label(int $bytes): string
{
    return $bytes >= 1_000_000 ? round($bytes / 1_000_000, 1) . ' MB' : max(1, (int) round($bytes / 1000)) . ' KB';
}

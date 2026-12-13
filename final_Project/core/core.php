<?php
/*
 * AI declaration: Core setup, database connection and security helpers
 *
 * AI Contribution: 30%
 * Independent Contribution: 70%
 *
 * AI-assisted sections:
 * - Security hardening: server-side clean-up of all submitted text, a safe
 *   redirect after login and extra security headers.
 * - Working out the site address on any server (base_url), including
 *   user folders such as /~name/.
 * - Shared pricing and rating queries in db_class.php, used because the
 *   live server does not allow database views.
 * - Error page and error logging.
 *
 * Independently developed:
 * - Sessions, CSRF tokens, flash messages and the helper functions.
 * - Database connection class with PDO and prepared statements.
 * - Settings and private config loading (db_cred.php).
 * - Role checks (require_login, require_admin).
 *
 * This declaration also covers:
 *   core/db_class.php, core/db_cred.php
 */
declare(strict_types=1);

date_default_timezone_set('Africa/Accra');

define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', 'Hisense Ghana Store');
define('APP_CURRENCY', 'GHS');
define('APP_CURRENCY_SYMBOL', 'GH₵');
define('FREE_DELIVERY_THRESHOLD', 3000.00);
define('DELIVERY_FEE', 80.00);
define('PRODUCTS_PER_PAGE', 12);
define('ROLE_ADMIN', 1);
define('LOW_STOCK_LEVEL', 5);
define('ROLE_CUSTOMER', 2);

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

function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;

    $appRoot = realpath(APP_ROOT);
    $base = '';

    // 1. From the running script: strip its path inside the app from its URL path.
    //    Works for sub-folders and for user folders such as /~name/FinalP_Hisense/.
    $script = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
    $url    = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if ($appRoot && $script && str_starts_with($script, $appRoot . DIRECTORY_SEPARATOR) && $url !== '') {
        $inApp = str_replace('\\', '/', substr($script, strlen($appRoot)));   // e.g. /views/login.php
        if (str_ends_with($url, $inApp)) {
            $rel = trim(substr($url, 0, -strlen($inApp)), '/');
            $base = $rel === '' ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
            return $base;
        }
    }

    // 2. Fallback: the app's folder relative to the document root.
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($docRoot && $appRoot && str_starts_with($appRoot, $docRoot)) {
        $rel = trim(str_replace('\\', '/', substr($appRoot, strlen($docRoot))), '/');
        if ($rel !== '') {
            $base = '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
        }
    }
    return $base;
}

// Adds the file's modified time so browsers fetch CSS/JS again after a change.
function asset(string $path): string
{
    $file = __DIR__ . '/../' . ltrim($path, '/');
    return url($path, ['v' => is_file($file) ? filemtime($file) : null]);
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

function image_url(?string $path, string $fallback = 'images/products/placeholder.svg'): string
{
    $path = $path ?: $fallback;
    if (!is_file(APP_ROOT . '/' . $path)) $path = $fallback;
    return url($path);
}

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

function redirect_back(string $default = 'index.php'): never
{
    $ref = $_POST['return_to'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    $parts = parse_url($ref);
    $path  = $parts['path'] ?? '/';
    $local = str_starts_with($path, '/') && !preg_match('#^/[/\\\\]#', $path) && !str_contains($path, '\\');
    if ($ref !== '' && $local && (!isset($parts['host']) || $parts['host'] === ($_SERVER['HTTP_HOST'] ?? '') || $parts['host'] . ':' . ($parts['port'] ?? '') === ($_SERVER['HTTP_HOST'] ?? ''))) {
        $target = $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
        header('Location: ' . $target);
        exit;
    }
    redirect($default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|int|string $amount): string
{
    return APP_CURRENCY_SYMBOL . ' ' . number_format((float) $amount, 2);
}

function delivery_fee(float $subtotal): float
{
    return ($subtotal <= 0 || $subtotal >= FREE_DELIVERY_THRESHOLD) ? 0.0 : DELIVERY_FEE;
}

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

// Server-side clean-up of text: invisible or unusual spaces become normal spaces,
// control characters are removed, repeated spaces collapse and the ends are trimmed.
function clean_text(string $s): string
{
    if (!mb_check_encoding($s, 'UTF-8')) return '';
    $s = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $s);
    $s = preg_replace('/[\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}]/u', ' ', $s);
    $s = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]/u', '', $s);
    $s = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', '', $s);
    $s = preg_replace(['/ {2,}/', '/ *\n */', '/\n{3,}/'], [' ', "\n", "\n\n"], $s);
    return trim($s);
}

// True when the text has at least $min real letters or digits (so "   ", "..." or "- -" fail).
function has_letters(string $s, int $min = 2): bool
{
    return preg_match_all('/[\p{L}\p{N}]/u', $s) >= $min;
}

// Clean every posted value before an action uses it. Passwords stay exactly as typed.
// Only the fields that are meant to be lists may arrive as arrays.
function clean_post_input(): void
{
    $listFields = ['product_ids', 'qty', 'price'];
    foreach ($_POST as $key => $value) {
        if (is_array($value)) {
            $_POST[$key] = in_array($key, $listFields, true)
                ? array_map(fn($v) => is_string($v) ? clean_text($v) : '', array_filter($value, 'is_scalar'))
                : '';
        } elseif ($key !== 'csrf_token' && !str_contains((string) $key, 'password')) {
            $_POST[$key] = clean_text((string) $value);
        }
    }
}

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
    clean_post_input();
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

// Stored in cart.ip_add: a random per-browser key, so guests on one network don't share a cart.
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

function handle_image_upload(string $field, string $subdir, int $maxBytes = 10_000_000): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('That image is larger than this server accepts (' . ini_get('upload_max_filesize') . '). Please use a smaller image.');
    }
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
    shrink_image($dir . '/' . $name, $mime);
    return 'images/' . $subdir . '/' . $name;
}

// Big photos slow the store down, so anything wider or taller than 1600px is scaled down in place.
function shrink_image(string $path, string $mime, int $maxSide = 1600): void
{
    if (!function_exists('imagecreatetruecolor') || $mime === 'image/gif') return;
    [$w, $h] = getimagesize($path) ?: [0, 0];
    if ($w <= $maxSide && $h <= $maxSide) return;
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png'  => @imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default      => false,
    };
    if (!$src) return;
    $scale = $maxSide / max($w, $h);
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    match ($mime) {
        'image/jpeg' => imagejpeg($dst, $path, 85),
        'image/png'  => imagepng($dst, $path, 6),
        'image/webp' => imagewebp($dst, $path, 85),
    };
    imagedestroy($src);
    imagedestroy($dst);
}

function delete_uploaded_image(?string $path): void
{
    if (!$path || !preg_match('#^images/(products|customers)/[a-f0-9]{16}\.(jpg|png|webp|gif)$#', $path)) return;
    $full = APP_ROOT . '/' . $path;
    if (is_file($full)) @unlink($full);
}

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

function file_size_label(int $bytes): string
{
    return $bytes >= 1_000_000 ? round($bytes / 1_000_000, 1) . ' MB' : max(1, (int) round($bytes / 1000)) . ' KB';
}

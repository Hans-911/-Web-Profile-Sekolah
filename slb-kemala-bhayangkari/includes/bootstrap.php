<?php
/**
 * Bootstrap aplikasi — dipanggil paling awal oleh setiap halaman PHP.
 *
 * Tugas: memuat konfigurasi, mengatur penanganan galat, mengirim header keamanan,
 * lalu memuat modul-modul (helper, database, autentikasi, konten, template, layout).
 */
declare(strict_types=1);

if (defined('SLB_BOOTED')) {
    return;
}
define('SLB_BOOTED', true);
define('SLB_APP', true);
define('SLB_ROOT', dirname(__DIR__));

/* ---------- Prasyarat ekstensi PHP ---------- */
foreach (['pdo_mysql', 'mbstring'] as $slbExt) {
    if (!extension_loaded($slbExt)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Ekstensi PHP \"{$slbExt}\" belum aktif. Aktifkan di php.ini (hapus tanda ';' di depan extension={$slbExt}) lalu restart Apache.";
        exit(1);
    }
}

/* ---------- Konfigurasi ---------- */
$GLOBALS['slb_config'] = require SLB_ROOT . '/config/config.php';
// Nilai rahasia (mis. password database hosting) ditaruh di config.local.php yang tidak ikut ke Git.
if (is_file(SLB_ROOT . '/config/config.local.php')) {
    $GLOBALS['slb_config'] = array_replace_recursive($GLOBALS['slb_config'], require SLB_ROOT . '/config/config.local.php');
}

/**
 * Ambil nilai konfigurasi dengan notasi titik, mis. cfg('db.host').
 *
 * @param mixed $default
 * @return mixed
 */
function cfg(string $path, $default = null)
{
    $node = $GLOBALS['slb_config'];
    foreach (explode('.', $path) as $part) {
        if (!is_array($node) || !array_key_exists($part, $node)) {
            return $default;
        }
        $node = $node[$part];
    }
    return $node;
}

date_default_timezone_set((string) cfg('timezone', 'Asia/Jakarta'));
mb_internal_encoding('UTF-8');

/* ---------- Penanganan galat ---------- */
$slbDebug = (bool) cfg('debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $slbDebug ? '1' : '0');
ini_set('display_startup_errors', $slbDebug ? '1' : '0');
ini_set('log_errors', '1');
$slbLogDir = SLB_ROOT . '/storage/logs';
if (is_dir($slbLogDir) && is_writable($slbLogDir)) {
    ini_set('error_log', $slbLogDir . '/php-error.log');
}
unset($slbLogDir);

/* ---------- Modul ---------- */
require SLB_ROOT . '/includes/helpers.php';
require SLB_ROOT . '/includes/db.php';
require SLB_ROOT . '/includes/templates.php';
require SLB_ROOT . '/includes/content.php';
require SLB_ROOT . '/includes/auth.php';
require SLB_ROOT . '/includes/layout.php';
require SLB_ROOT . '/includes/admin.php';

/**
 * Nonce CSP untuk skrip inline (satu nilai per permintaan).
 */
function slb_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }
    return $nonce;
}

/**
 * Header keamanan dasar + Content-Security-Policy.
 * (Peta Google Maps hanya diizinkan bila URL embed di config.php valid.)
 */
function slb_send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    if (!defined('SLB_API')) {
        $mapOrigin = map_embed_origin((string) cfg('map_embed_url', ''));
        $frameSrc = $mapOrigin !== '' ? $mapOrigin : "'none'";
        header(
            "Content-Security-Policy: default-src 'self'; " .
            "script-src 'self' 'nonce-" . slb_nonce() . "'; " .
            "style-src 'self' 'unsafe-inline'; " .
            "img-src 'self' data: blob:; " .
            "font-src 'self'; " .
            "frame-src {$frameSrc}; " .
            "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
        );
    }
}

/**
 * Halaman galat sederhana (dipakai bila ada pengecualian yang tidak tertangkap).
 */
function slb_error_response(int $status, string $message, string $detail = ''): void
{
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . ($detail !== '' ? "\n" . $detail : '') . "\n");
        return;
    }
    if (defined('SLB_API')) {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
        return;
    }
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
    }
    $detailHtml = $detail !== '' ? '<pre style="white-space:pre-wrap;background:#f1f5fb;padding:12px;border-radius:8px;font-size:12px">' . esc($detail) . '</pre>' : '';
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' .
        '<title>SLB Kemala Bhayangkari</title></head>' .
        '<body style="margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#eef6ff;color:#3f4f6b">' .
        '<main style="max-width:560px;margin:12vh auto;padding:32px;background:#fff;border-radius:24px">' .
        '<h1 style="margin:0 0 12px;font-size:22px;color:#0b2a5b">' . esc($message) . '</h1>' .
        '<p style="margin:0 0 12px;line-height:1.7">Silakan coba lagi beberapa saat lagi.</p>' .
        '<p style="margin:0;font-size:13px;line-height:1.7;color:#5b6b85">Untuk administrator: pastikan MySQL aktif, database sudah diimpor, ' .
        'dan pengaturan di <code>config/config.php</code> benar (lihat README.md). ' .
        'Rincian galat dicatat di <code>storage/logs/php-error.log</code>.</p>' . $detailHtml .
        '</main></body></html>';
}

set_exception_handler(static function (Throwable $e): void {
    slb_log(get_class($e) . ': ' . $e->getMessage() . ' di ' . $e->getFile() . ':' . $e->getLine());
    $dbDown = $e instanceof SlbDbException || $e instanceof PDOException;
    $status = $dbDown ? 503 : 500;
    $message = $dbDown ? 'Database belum dapat diakses.' : 'Terjadi kesalahan pada server.';
    $detail = cfg('debug', false) ? get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() : '';
    slb_error_response($status, $message, $detail);
});

slb_send_security_headers();

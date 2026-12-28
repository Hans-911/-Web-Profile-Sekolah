<?php
/**
 * Fungsi bantu umum.
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

/**
 * Escape output HTML. Pemetaan karakter SAMA PERSIS dengan esc() pada templates.js asli
 * (termasuk ' → &#39;) agar HTML yang dihasilkan identik dengan website statis.
 *
 * @param mixed $s
 */
function esc($s): string
{
    return strtr((string) ($s ?? ''), [
        '&' => '&amp;',
        '<' => '&lt;',
        '>' => '&gt;',
        '"' => '&quot;',
        "'" => '&#39;',
    ]);
}

/**
 * Karakter "spasi" menurut ECMAScript (dipakai trim() & \s di JavaScript): TAB, LF, VT, FF, CR, spasi,
 * NBSP, BOM, pemisah baris/paragraf Unicode, dan seluruh kategori Zs. Sengaja eksplisit — \s milik PCRE
 * sedikit berbeda (mis. ikut mencocokkan U+0085) sehingga tidak dipakai agar hasilnya sama dengan situs asli.
 */
const SLB_WS = '\x{0009}-\x{000D}\x{0020}\x{00A0}\x{FEFF}\x{2028}\x{2029}\p{Zs}';

/**
 * Setara String.prototype.trim() di JavaScript.
 */
function js_trim(string $s): string
{
    $out = preg_replace('/^[' . SLB_WS . ']+|[' . SLB_WS . ']+$/u', '', $s);
    return $out === null ? trim($s) : $out;
}

/**
 * Pecah teks menjadi baris-baris tidak kosong (setara lines() pada templates.js).
 *
 * @return string[]
 */
function text_lines(string $text): array
{
    $parts = preg_split('/\r?\n/', $text);
    $out = [];
    foreach ($parts === false ? [] : $parts as $line) {
        $line = js_trim($line);
        if ($line !== '') {
            $out[] = $line;
        }
    }
    return $out;
}

function str_len(string $s): int
{
    return mb_strlen($s, 'UTF-8');
}

/**
 * Nilai POST berupa string (array/nilai aneh → null).
 */
function post_str(string $key): ?string
{
    $v = $_POST[$key] ?? null;
    return is_string($v) ? $v : null;
}

/**
 * Bersihkan teks masukan: samakan baris baru, buang karakter kontrol.
 * $multiline = true mempertahankan baris baru (untuk deskripsi/sambutan/misi).
 * Mengembalikan null bila bukan UTF-8 yang valid.
 */
function clean_text(string $v, bool $multiline): ?string
{
    if (!mb_check_encoding($v, 'UTF-8')) {
        return null;
    }
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v);
    if (!$multiline) {
        $v = (string) preg_replace('/[\n\t]+/', ' ', $v);
    }
    return $v;
}

/**
 * Ubah nilai ukuran php.ini ("8M", "128K", "1G", "-1") menjadi byte. -1 / kosong = tanpa batas.
 */
function ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '' || $value === '-1') {
        return -1;
    }
    $n = (int) $value;
    switch (strtolower(substr($value, -1))) {
        case 'g':
            return $n * 1024 * 1024 * 1024;
        case 'm':
            return $n * 1024 * 1024;
        case 'k':
            return $n * 1024;
        default:
            return $n;
    }
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
}

/**
 * Alamat web folder proyek, mis. "/slb-kemala-bhayangkari/" atau "/" (bila di root domain).
 * Dihitung dari lokasi skrip yang sedang berjalan sehingga bekerja di subfolder XAMPP maupun
 * virtual host Laragon tanpa konfigurasi tambahan.
 */
function slb_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $web = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $file = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
    $real = $file !== '' ? realpath($file) : false;
    $real = str_replace('\\', '/', $real !== false ? $real : $file);
    $root = str_replace('\\', '/', SLB_ROOT);

    if ($real !== '' && strncasecmp($real, $root . '/', strlen($root) + 1) === 0) {
        $rel = substr($real, strlen($root)); // mis. "/admin/api/item.php"
        if ($rel !== '' && strcasecmp(substr($web, -strlen($rel)), $rel) === 0) {
            return $base = substr($web, 0, strlen($web) - strlen($rel)) . '/';
        }
    }
    return $base = '/';
}

/**
 * URL aset + parameter versi (waktu ubah file) agar browser selalu memuat berkas terbaru.
 */
function asset(string $path, string $base = ''): string
{
    $file = SLB_ROOT . '/' . $path;
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return $base . $path . $v;
}

function redirect(string $to, int $status = 302): void
{
    header('Location: ' . $to, true, $status);
    exit;
}

/**
 * Kirim respons JSON lalu berhenti.
 *
 * @param array<string,mixed> $payload
 */
function json_out(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

/**
 * JSON yang aman ditanam di dalam <script type="application/json"> (mencegah penutupan tag / XSS).
 *
 * @param mixed $data
 */
function json_for_html($data): string
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
    );
    return $json === false ? 'null' : $json;
}

function slb_log(string $message): void
{
    error_log('[SLB] ' . $message);
}

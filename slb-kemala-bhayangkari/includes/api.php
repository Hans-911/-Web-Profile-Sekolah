<?php
/**
 * Pembantu untuk endpoint JSON portal admin (admin/api/*.php).
 *
 * Setiap endpoint wajib: metode POST, admin sudah login (sesi), dan token CSRF yang valid.
 */
declare(strict_types=1);

defined('SLB_APP') || exit;


/**
 * @param array<string,mixed> $extra
 */
function api_fail(int $status, string $message, array $extra = []): void
{
    json_out(['ok' => false, 'error' => $message] + $extra, $status);
}

/**
 * @param array<string,mixed> $data
 */
function api_ok(array $data = []): void
{
    json_out(['ok' => true] + $data);
}

/**
 * Gerbang masuk endpoint. Mengembalikan data admin yang sedang login.
 *
 * @return array<string,mixed>
 */
function api_start(): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        api_fail(405, 'Metode tidak diizinkan.');
    }

    $user = auth_user_verified();
    if ($user === null) {
        api_fail(401, 'Sesi login Anda berakhir. Silakan login kembali.', ['login' => true]);
    }
    if (!csrf_valid(csrf_request_token())) {
        api_fail(403, 'Permintaan tidak valid (token keamanan). Muat ulang halaman lalu coba lagi.');
    }
    session_write_close(); // lepas kunci sesi agar permintaan lain tidak menunggu

    // Bila isi kiriman melebihi post_max_size, PHP membuang seluruh $_POST dan $_FILES.
    $postMax = ini_bytes((string) ini_get('post_max_size'));
    if ($postMax > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postMax) {
        api_fail(413, 'Ukuran foto terlalu besar. Pilih foto yang lebih kecil.');
    }

    return $user;
}

<?php
/**
 * Ganti password admin atau buat akun admin baru dari baris perintah.
 *
 *   php tools/ganti-password.php admin                      (password diminta lewat prompt)
 *   php tools/ganti-password.php admin PasswordBaru123      (password langsung di perintah)
 *   php tools/ganti-password.php editor2 PasswordBaru123 --buat   (membuat akun baru)
 *
 * XAMPP (Windows), jalankan dari folder proyek:
 *   C:\xampp\php\php.exe tools\ganti-password.php admin
 *
 * Password disimpan sebagai hash bcrypt (password_hash) — tidak pernah sebagai teks biasa.
 * Alat ini hanya bisa dijalankan dari baris perintah, bukan dari browser.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';

$args = array_slice($argv, 1);
$create = in_array('--buat', $args, true);
$args = array_values(array_filter($args, static function ($a) {
    return $a !== '--buat';
}));

if (count($args) < 1 || in_array($args[0], ['-h', '--help', 'help'], true)) {
    fwrite(STDOUT, "Pemakaian:\n  php tools/ganti-password.php <username> [password-baru] [--buat]\n\n"
        . "  <username>      nama akun (huruf kecil/angka/titik/garis, 3-60 karakter)\n"
        . "  [password-baru] minimal 8 karakter; bila dikosongkan akan ditanyakan\n"
        . "  --buat          buat akun baru (bila tidak ada, hanya mengganti password akun yang sudah ada)\n");
    exit(0);
}

$username = mb_strtolower(trim($args[0]), 'UTF-8');
if (!preg_match('/^[a-z0-9._-]{3,60}$/D', $username)) {
    fwrite(STDERR, "Username tidak valid. Gunakan huruf kecil, angka, titik, atau garis (3-60 karakter).\n");
    exit(1);
}

$password = $args[1] ?? '';
if ($password === '') {
    fwrite(STDOUT, 'Password baru untuk "' . $username . '" (minimal 8 karakter): ');
    $hide = DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec') && @shell_exec('stty -echo 2>/dev/null') !== null;
    $password = rtrim((string) fgets(STDIN), "\r\n");
    if ($hide) {
        @shell_exec('stty echo 2>/dev/null');
        fwrite(STDOUT, "\n");
    }
}
if (mb_strlen($password, 'UTF-8') < 8) {
    fwrite(STDERR, "Password terlalu pendek (minimal 8 karakter).\n");
    exit(1);
}

try {
    $pdo = db();
    $st = $pdo->prepare('SELECT id FROM admin_users WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    $id = $st->fetchColumn();
    $hash = password_hash($password, PASSWORD_DEFAULT, SLB_HASH_OPTIONS);

    if ($id !== false) {
        $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([$hash, (int) $id]);
        $pdo->prepare('DELETE FROM login_throttle')->execute();
        fwrite(STDOUT, "Password akun \"{$username}\" berhasil diganti.\n");
    } elseif ($create) {
        $pdo->prepare("INSERT INTO admin_users (username, password_hash, role) VALUES (?, ?, 'editor')")->execute([$username, $hash]);
        fwrite(STDOUT, "Akun baru \"{$username}\" berhasil dibuat (peran: editor).\n");
    } else {
        fwrite(STDERR, "Akun \"{$username}\" tidak ditemukan. Tambahkan --buat untuk membuat akun baru.\n");
        exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal: ' . $e->getMessage() . "\n");
    exit(1);
}

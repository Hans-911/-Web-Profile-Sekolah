<?php
/**
 * Autentikasi admin berbasis sesi PHP + MySQL.
 *
 *  • Password disimpan sebagai hash bcrypt (password_hash) dan diperiksa dengan password_verify.
 *  • Sesi memakai nama & folder penyimpanan khusus proyek ini (storage/sessions) sehingga tidak
 *    bentrok dengan aplikasi lain di localhost dan "Ingat saya" benar-benar berlaku selama 14 hari.
 *  • Percobaan login dibatasi di server (5 kali salah → dikunci 30 detik per alamat IP).
 *  • Setiap permintaan yang mengubah data wajib membawa token CSRF.
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

const SLB_SESSION_NAME = 'SLBSESSID';

/** Opsi hashing password (bcrypt cost 12 — sama dengan hash akun awal di file SQL). */
const SLB_HASH_OPTIONS = ['cost' => 12];

/** Hash bcrypt tak bertuan: dipakai agar waktu pemeriksaan sama baik username ada maupun tidak. */
const SLB_DUMMY_HASH = '$2y$12$0WyETFdaNOskNAgto70Qu.8riQvsdqjy/nD/LNuw1T1ZVVrOnnf/i';

/** Halaman portal yang sah sebagai tujuan setelah login (?next=). */
const SLB_ADMIN_PAGES = ['pengaturan', 'statistik', 'kegiatan', 'layanan', 'fasilitas', 'galeri', 'guru'];

/**
 * @return array{lifetime:int,path:string,secure:bool,httponly:bool,samesite:string}
 */
function auth_cookie_params(int $lifetime): array
{
    return [
        'lifetime' => $lifetime,
        'path'     => slb_base_path(),
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function auth_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $admin = (array) cfg('admin', []);
    $rememberDays = max(1, (int) ($admin['remember_days'] ?? 14));

    $path = SLB_ROOT . '/storage/sessions';
    if (!is_dir($path)) {
        @mkdir($path, 0700, true);
    }
    if (is_dir($path) && is_writable($path)) {
        session_save_path($path);
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) ($rememberDays * 86400 + 3600));
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');

    session_name(SLB_SESSION_NAME);
    session_cache_limiter('nocache');
    session_set_cookie_params(auth_cookie_params(0));
    session_start();
}

/**
 * Admin yang sedang login menurut isi sesi (tanpa cek database), atau null.
 *
 * @return array<string,mixed>|null
 */
function auth_user(): ?array
{
    auth_session_start();
    $a = $_SESSION['admin'] ?? null;
    if (!is_array($a) || !isset($a['id'], $a['username']) || (int) ($a['exp'] ?? 0) < time()) {
        unset($_SESSION['admin']);
        return null;
    }
    return $a;
}

/**
 * Seperti auth_user() tetapi juga memastikan akunnya masih ada dan masih berperan editor.
 *
 * @return array<string,mixed>|null
 */
function auth_user_verified(): ?array
{
    $a = auth_user();
    if ($a === null) {
        return null;
    }
    $st = db()->prepare('SELECT role FROM admin_users WHERE id = ? LIMIT 1');
    $st->execute([(int) $a['id']]);
    $row = $st->fetch();
    if ($row === false || $row['role'] !== 'editor') {
        auth_logout();
        return null;
    }
    return $a;
}

/**
 * Untuk halaman publik: apakah pengunjung ini admin yang sedang login (agar footer menampilkan
 * "Portal Admin" dan "Logout Admin")? Sesi hanya dibuka bila cookie sesi ada, jadi pengunjung
 * biasa tidak pernah diberi cookie.
 *
 * @return array{username:string,csrf:string}|null
 */
function auth_peek(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE && !isset($_COOKIE[SLB_SESSION_NAME])) {
        return null;
    }
    $out = null;
    $a = auth_user();
    if ($a !== null) {
        $out = ['username' => (string) $a['username'], 'csrf' => csrf_token()];
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        if ($out === null && count($_SESSION) === 0) {
            // cookie basi tanpa isi: bersihkan agar tidak menumpuk file sesi kosong
            session_destroy();
            auth_expire_cookie();
        } else {
            session_write_close();
        }
    }
    return $out;
}

/**
 * Wajib login sebagai editor untuk membuka halaman portal; bila belum, arahkan ke login.
 *
 * @return array<string,mixed>
 */
function auth_require(): array
{
    $u = auth_user_verified();
    if ($u === null) {
        $self = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        redirect('login.php?next=' . rawurlencode($self));
    }
    return $u;
}

/** Tujuan setelah login: hanya halaman portal yang dikenal (mencegah open redirect). */
function auth_destination(?string $next): string
{
    $n = (string) preg_replace('/\.(php|html)$/i', '', (string) $next);
    return in_array($n, SLB_ADMIN_PAGES, true) ? $n . '.php' : 'pengaturan.php';
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    auth_session_start();
    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf']) || strlen($_SESSION['csrf']) < 32) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** @param mixed $token */
function csrf_valid($token): bool
{
    return is_string($token) && $token !== ''
        && isset($_SESSION['csrf']) && is_string($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

/** Token CSRF dari header X-CSRF-Token atau field "csrf". */
function csrf_request_token(): ?string
{
    $h = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (is_string($h) && $h !== '') {
        return $h;
    }
    $p = $_POST['csrf'] ?? null;
    return is_string($p) ? $p : null;
}

/* ---------- Pembatas percobaan login (per IP) ---------- */

/** Sisa detik kunci (0 = tidak terkunci). */
function throttle_remaining(string $ip): int
{
    $st = db()->prepare('SELECT terkunci_sampai FROM login_throttle WHERE ip = ?');
    $st->execute([$ip]);
    $until = (int) $st->fetchColumn();
    return $until > time() ? $until - time() : 0;
}

/** Catat satu kegagalan. Mengembalikan sisa detik kunci bila sekarang terkunci, selain itu 0. */
function throttle_register_failure(string $ip): int
{
    $admin = (array) cfg('admin', []);
    $max = max(1, (int) ($admin['max_fails'] ?? 5));
    $lock = max(1, (int) ($admin['lock_seconds'] ?? 30));
    $now = time();

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT gagal, terkunci_sampai FROM login_throttle WHERE ip = ? FOR UPDATE');
        $st->execute([$ip]);
        $row = $st->fetch();
        $gagal = $row ? (int) $row['gagal'] : 0;
        $until = $row ? (int) $row['terkunci_sampai'] : 0;

        // kunci yang sudah lewat → hitung ulang dari nol
        $gagal = ($until > 0 && $until <= $now ? 0 : $gagal) + 1;
        if ($gagal >= $max) {
            $until = $now + $lock;
            $gagal = 0;
        } else {
            $until = 0;
        }
        $up = $pdo->prepare(
            'INSERT INTO login_throttle (ip, gagal, terkunci_sampai, diperbarui) VALUES (?, ?, ?, ?) '
            . 'ON DUPLICATE KEY UPDATE gagal = ?, terkunci_sampai = ?, diperbarui = ?'
        );
        $up->execute([$ip, $gagal, $until, $now, $gagal, $until, $now]);

        if (random_int(1, 20) === 1) {
            $pdo->prepare('DELETE FROM login_throttle WHERE diperbarui < ?')->execute([$now - 86400]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return $until > $now ? $until - $now : 0;
}

function throttle_clear(string $ip): void
{
    db()->prepare('DELETE FROM login_throttle WHERE ip = ?')->execute([$ip]);
}

/* ---------- Login & logout ---------- */

/**
 * Coba login.
 *
 * @return array{ok:bool,locked?:int,denied?:bool}
 *   ok=false              → username/password salah (locked = sisa detik bila kini terkunci)
 *   ok=false, locked > 0  → sedang dikunci, password tidak diperiksa
 *   ok=true, denied=true  → akun benar tetapi bukan editor (sesi TIDAK dibuat)
 *   ok=true               → berhasil, sesi sudah dibuat
 */
function auth_attempt(string $username, string $password, bool $remember): array
{
    $ip = client_ip();
    $wait = throttle_remaining($ip);
    if ($wait > 0) {
        return ['ok' => false, 'locked' => $wait];
    }

    $uname = mb_strtolower(js_trim($username), 'UTF-8');
    $st = db()->prepare('SELECT id, username, password_hash, role FROM admin_users WHERE username = ? LIMIT 1');
    $st->execute([$uname]);
    $row = $st->fetch();

    // Selalu jalankan password_verify (pada hash palsu bila user tidak ada) agar waktunya sama.
    $hashOk = password_verify($password, $row !== false ? (string) $row['password_hash'] : SLB_DUMMY_HASH);
    if ($row === false || !$hashOk || $uname === '' || $password === '') {
        usleep(250000);
        return ['ok' => false, 'locked' => throttle_register_failure($ip)];
    }

    throttle_clear($ip);

    if ($row['role'] !== 'editor') {
        return ['ok' => true, 'denied' => true];
    }

    // Perbarui hash bila algoritma bawaan PHP sudah lebih kuat.
    if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT, SLB_HASH_OPTIONS)) {
        db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT, SLB_HASH_OPTIONS), (int) $row['id']]);
    }
    db()->prepare('UPDATE admin_users SET last_login_at = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s'), (int) $row['id']]);

    $admin = (array) cfg('admin', []);
    $ttl = $remember
        ? max(1, (int) ($admin['remember_days'] ?? 14)) * 86400
        : max(1, (int) ($admin['session_hours'] ?? 8)) * 3600;

    auth_session_start();
    if ($remember) {
        // Cookie "ingat saya" harus punya masa hidup panjang: mulai ulang sesi dengan parameter cookie baru.
        session_write_close();
        session_set_cookie_params(auth_cookie_params($ttl));
        session_start();
    }
    session_regenerate_id(true); // cegah session fixation
    $_SESSION['admin'] = [
        'id'       => (int) $row['id'],
        'username' => (string) $row['username'],
        'role'     => 'editor',
        'exp'      => time() + $ttl,
    ];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));

    return ['ok' => true];
}

function auth_expire_cookie(): void
{
    if (headers_sent()) {
        return;
    }
    setcookie(SLB_SESSION_NAME, '', [
        'expires'  => time() - 86400,
        'path'     => slb_base_path(),
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function auth_logout(): void
{
    auth_session_start();
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    auth_expire_cookie();
}

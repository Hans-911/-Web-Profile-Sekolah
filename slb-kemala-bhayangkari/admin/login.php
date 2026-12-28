<?php
/**
 * Halaman login admin.
 *
 * GET  : tampilkan formulir (bila sudah login → langsung ke portal).
 * POST : periksa username & password. Dari JavaScript (header X-Requested-With: fetch) dijawab JSON;
 *        tanpa JavaScript dijawab dengan pengalihan biasa — keduanya memakai logika yang sama.
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

auth_session_start();

$isFetch = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');
$error = '';
$prefill = '';
$nextParam = isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nextParam = post_str('next') ?? $nextParam;

    if (!csrf_valid(csrf_request_token())) {
        $error = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
        if ($isFetch) {
            json_out(['ok' => false, 'error' => $error], 403);
        }
    } else {
        $username = post_str('username') ?? '';
        $password = post_str('password') ?? '';
        $remember = in_array(post_str('remember'), ['1', 'on'], true);

        if (js_trim($username) === '' || $password === '') {
            $error = 'Masukkan username dan password.';
            if ($isFetch) {
                json_out(['ok' => false, 'error' => $error]);
            }
            $prefill = $username;
        } else {
            $res = auth_attempt($username, $password, $remember);

            if ($res['ok'] && !empty($res['denied'])) {
                if ($isFetch) {
                    json_out(['ok' => true, 'denied' => true]);
                }
                redirect('login.php?status=denied');
            }
            if ($res['ok']) {
                $to = auth_destination($nextParam);
                if ($isFetch) {
                    json_out(['ok' => true, 'redirect' => $to]);
                }
                redirect($to);
            }

            $locked = (int) ($res['locked'] ?? 0);
            if ($isFetch) {
                json_out(['ok' => false, 'locked' => $locked]);
            }
            $error = $locked > 0
                ? 'Terlalu banyak percobaan. Coba lagi dalam ' . $locked . ' detik.'
                : 'Username atau password salah.';
            $prefill = $username;
        }
    }
} elseif (($_GET['status'] ?? '') !== 'denied' && auth_user_verified() !== null) {
    // Sudah login → langsung ke portal.
    redirect(auth_destination($nextParam));
}

layout_open([
    'kind'        => 'login',
    'title'       => 'Login Admin — SLB Kemala Bhayangkari',
    'description' => 'Masuk untuk mengelola konten website sekolah.',
    'body_class'  => 'is-admin page-login',
    'data_page'   => '',
    'csrf'        => csrf_token(),
    'scripts'     => ['assets/js/site.js', 'assets/js/login.js'],
]);
?>
<main id="konten">
  <section class="hero hero--login">
    <svg class="deco deco--gold deco--star-a" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-b" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <img class="login-kid login-kid--boy" src="../assets/img/login-boy.svg" alt="" width="112" height="283" decoding="async">
    <img class="login-kid login-kid--girl" src="../assets/img/login-girl.svg" alt="" width="106" height="283" decoding="async">

    <div class="container">
      <div class="login-card">
        <img class="login-card__badge" src="../assets/img/icon-lock.svg" alt="" width="64" height="88">

        <!-- Panel 1: formulir login -->
        <div id="panel-login">
          <h1 class="login-card__title">Login Admin</h1>
          <p class="login-card__sub">Masuk untuk mengelola konten website sekolah.</p>
          <form id="login-form" method="post" action="login.php" novalidate>
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
            <input type="hidden" name="next" value="<?= esc($nextParam) ?>">
            <div class="field">
              <label class="field__label" for="l-user">Username</label>
              <input class="input" id="l-user" name="username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Masukkan username"<?= $prefill !== '' ? ' value="' . esc($prefill) . '"' : '' ?> required>
            </div>
            <div class="field">
              <label class="field__label" for="l-pass">Password</label>
              <div class="pw">
                <input class="input" id="l-pass" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required>
                <button class="pw__toggle" type="button" id="pw-toggle" aria-label="Tampilkan password" aria-pressed="false">
                  <svg aria-hidden="true" focusable="false"><use href="#i-eye" id="pw-icon"/></svg>
                </button>
              </div>
            </div>
            <label class="check"><input type="checkbox" id="l-remember" name="remember"> <span>Ingat saya</span></label>
            <p class="login-error" id="login-error" role="alert" aria-live="assertive"><?= esc($error) ?></p>
            <button class="btn btn--primary btn--block" type="submit" id="login-submit">Masuk</button>
          </form>
        </div>

        <!-- Panel 2: akun tidak punya akses edit -->
        <div id="panel-denied" class="login-denied" hidden>
          <h1 class="login-card__title">Login Admin</h1>
          <p class="login-card__sub login-denied__text">Portal ini hanya untuk pemilik atau editor halaman.<br>Masuk dengan akun yang memiliki akses edit.</p>
          <button class="btn btn--primary btn--block" type="button" id="denied-retry">Masuk sebagai admin</button>
          <p class="login-error" role="alert">Akun ini tidak memiliki akses edit.</p>
        </div>

        <a class="login-back" href="../index.php"><svg aria-hidden="true" focusable="false"><use href="#i-arrow-left"/></svg>Kembali ke situs</a>
      </div>
    </div>
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>
  <div class="main main--spacer" aria-hidden="true"></div>
</main>
<?php layout_close();

<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

auth_require();
$boot = admin_boot_data('statistik');
$teacherCount = count(content_items('guru', 'published'));
$studentLevels = [
    'stat_murid_sd' => ['label' => 'SDLB', 'tone' => 'mint'],
    'stat_murid_smp' => ['label' => 'SMPLB', 'tone' => 'sky'],
    'stat_murid_sma' => ['label' => 'SMALB', 'tone' => 'lilac'],
];

layout_open([
    'kind'           => 'admin',
    'title'          => 'Statistik — Portal Admin — SLB Kemala Bhayangkari',
    'description'    => 'Portal admin untuk mengelola konten website sekolah.',
    'body_class'     => 'is-admin',
    'data_page'      => '',
    'csrf'           => csrf_token(),
    'before_scripts' => admin_boot_script($boot),
    'scripts'        => ['assets/js/templates.js', 'assets/js/site.js', 'assets/js/admin.js'],
]);
?>
<main id="konten">
  <section class="hero hero--page">
    <svg class="deco deco--gold deco--star-a" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-b" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-c" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <div class="container hero__inner">
      <p class="hero__eyebrow">PORTAL ADMIN</p>
      <h1 class="hero__title">Portal Admin</h1>
      <p class="hero__lead">Kelola konten website sekolah.</p>
    </div>
    <img class="hero__kids" src="../assets/img/kids-pair.svg" alt="" width="133" height="144" decoding="async">
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>

  <div class="main">
    <section class="section section--first">
      <div class="container">
        <ul class="tabs" aria-label="Bagian portal admin">
          <li><a class="tab" href="pengaturan.php">Pengaturan</a></li>
          <li><a class="tab" href="statistik.php" aria-current="page">Statistik</a></li>
          <li><a class="tab" href="kegiatan.php">Kegiatan Beranda</a></li>
          <li><a class="tab" href="layanan.php">Layanan</a></li>
          <li><a class="tab" href="fasilitas.php">Fasilitas</a></li>
          <li><a class="tab" href="ekstrakurikuler.php">Ekstrakurikuler</a></li>
          <li><a class="tab" href="galeri.php">Galeri</a></li>
          <li><a class="tab" href="guru.php">Guru</a></li>
        </ul>
        <div class="bar" id="publish-bar" role="status"<?= $boot['dirty'] ? '' : ' hidden' ?>>
          <span>Ada perubahan yang belum dipublikasikan.</span>
          <button type="button" class="btn btn--primary" id="publish-btn">Simpan &amp; publikasikan</button>
        </div>
        <noscript><p class="panel">Portal admin membutuhkan JavaScript. Silakan aktifkan JavaScript pada browser Anda.</p></noscript>
        <div id="admin-app" data-section="statistik" data-guard>
          <section class="panel panel--form" aria-label="Statistik sekolah">
            <form id="stat-form" novalidate autocomplete="off">
              <h2 class="panel__title">Sekolah dalam angka</h2>
              <p class="field__hint stat-intro">Jumlah guru dihitung otomatis dari profil guru yang dipublikasikan. Jumlah murid per jenjang dan ekstrakurikuler dapat diatur di sini.</p>
              <div class="stat-edit">
              <div class="stat-edit__card tone-sky" aria-label="Jumlah guru">
                <div class="stat-edit__head">
                  <span class="stat-edit__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-user"/></svg></span>
                  <div>
                    <h3 class="stat-edit__title">Jumlah guru</h3>
                    <p class="stat-edit__sub">Profil guru yang dipublikasikan</p>
                  </div>
                </div>
                <p class="stat__num"><?= esc(number_format($teacherCount, 0, ',', '.')) ?></p>
              </div>
              <?php foreach ($studentLevels as $key => $level): ?>
              <div class="field stat-edit__card tone-<?= esc($level['tone']) ?>" id="field-<?= esc($key) ?>">
                <div class="stat-edit__head">
                  <span class="stat-edit__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-users"/></svg></span>
                  <div>
                    <h3 class="stat-edit__title">Jumlah murid <?= esc($level['label']) ?></h3>
                    <p class="stat-edit__sub">Peserta didik tingkat <?= esc($level['label']) ?></p>
                  </div>
                </div>
                <label class="field__label" for="s-<?= esc($key) ?>">Jumlah saat ini</label>
                <div class="stepper">
                  <button type="button" class="stepper__btn" data-step="-1" data-target="s-<?= esc($key) ?>" aria-label="Kurangi jumlah murid <?= esc($level['label']) ?>"><span aria-hidden="true">−</span></button>
                  <input class="input stepper__input" id="s-<?= esc($key) ?>" name="<?= esc($key) ?>" type="text" inputmode="numeric" maxlength="5" placeholder="0" aria-describedby="s-<?= esc($key) ?>-err">
                  <button type="button" class="stepper__btn" data-step="1" data-target="s-<?= esc($key) ?>" aria-label="Tambah jumlah murid <?= esc($level['label']) ?>"><span aria-hidden="true">+</span></button>
                </div>
                <p class="field__error" id="s-<?= esc($key) ?>-err" hidden>Isi dengan angka bulat 0–99.999, atau kosongkan.</p>
              </div>
              <?php endforeach; ?>
              <div class="field stat-edit__card tone-butter" id="field-stat_ekskul">
                <div class="stat-edit__head">
                  <span class="stat-edit__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-star"/></svg></span>
                  <div>
                    <h3 class="stat-edit__title">Kegiatan ekstrakurikuler</h3>
                    <p class="stat-edit__sub">Kegiatan yang sedang berjalan</p>
                  </div>
                </div>
                <label class="field__label" for="s-stat_ekskul">Jumlah saat ini</label>
                <div class="stepper">
                  <button type="button" class="stepper__btn" data-step="-1" data-target="s-stat_ekskul" aria-label="Kurangi jumlah ekstrakurikuler"><span aria-hidden="true">−</span></button>
                  <input class="input stepper__input" id="s-stat_ekskul" name="stat_ekskul" type="text" inputmode="numeric" maxlength="5" placeholder="0" aria-describedby="s-stat_ekskul-err">
                  <button type="button" class="stepper__btn" data-step="1" data-target="s-stat_ekskul" aria-label="Tambah jumlah ekstrakurikuler"><span aria-hidden="true">+</span></button>
                </div>
                <p class="field__error" id="s-stat_ekskul-err" hidden>Isi dengan angka bulat 0–99.999, atau kosongkan.</p>
              </div>
              </div>
              <div class="form-actions">
                <button class="btn btn--primary" type="submit">Perbarui statistik</button>
              </div>
            </form>
          </section>
        </div>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

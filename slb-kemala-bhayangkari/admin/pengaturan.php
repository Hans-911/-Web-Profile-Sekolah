<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

auth_require();
$boot = admin_boot_data('pengaturan');

layout_open([
    'kind'           => 'admin',
    'title'          => 'Pengaturan — Portal Admin — SLB Kemala Bhayangkari',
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
          <li><a class="tab" href="pengaturan.php" aria-current="page">Pengaturan</a></li>
          <li><a class="tab" href="statistik.php">Statistik</a></li>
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
        <div id="admin-app" data-section="pengaturan" data-guard>
          <section class="panel panel--form" aria-label="Pengaturan website">
            <form id="settings-form" novalidate autocomplete="off">
              <div class="field">
                <label class="field__label" for="s-sambutan">Sejarah</label>
                <textarea class="textarea" id="s-sambutan" name="sambutan" rows="3" maxlength="1200"></textarea>
              </div>
              <div class="form-row">
                <div class="field">
                  <label class="field__label" for="s-visi">Visi</label>
                  <textarea class="textarea" id="s-visi" name="visi" rows="3" maxlength="800" placeholder="(Masukkan rumusan visi resmi sekolah.)"></textarea>
                </div>
                <div class="field">
                  <label class="field__label" for="s-misi">Misi</label>
                  <textarea class="textarea" id="s-misi" name="misi" rows="3" maxlength="1200" placeholder="(Masukkan poin-poin misi resmi sekolah.)" aria-describedby="s-misi-hint"></textarea>
                  <p class="field__hint" id="s-misi-hint">Tulis satu poin misi per baris.</p>
                </div>
              </div>
              <div class="field">
                <label class="field__label" for="s-alamat">Alamat</label>
                <input class="input" id="s-alamat" name="alamat" type="text" maxlength="200" placeholder="(Masukkan alamat resmi sekolah.)">
              </div>
              <div class="form-row">
                <div class="field" id="field-telepon">
                  <label class="field__label" for="s-telepon">Telepon / WhatsApp</label>
                  <input class="input" id="s-telepon" name="telepon" type="tel" inputmode="tel" maxlength="40" placeholder="(Masukkan nomor resmi sekolah.)" aria-describedby="s-telepon-err">
                  <p class="field__error" id="s-telepon-err" hidden>Nomor telepon belum benar. Gunakan angka, spasi, tanda + atau -.</p>
                </div>
                <div class="field" id="field-email">
                  <label class="field__label" for="s-email">Email</label>
                  <input class="input" id="s-email" name="email" type="email" inputmode="email" maxlength="120" placeholder="(Masukkan alamat email resmi sekolah.)" aria-describedby="s-email-err">
                  <p class="field__error" id="s-email-err" hidden>Format email belum benar.</p>
                </div>
              </div>
              <div class="form-actions">
                <button class="btn btn--primary" type="submit">Perbarui pengaturan</button>
              </div>
            </form>
          </section>
        </div>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

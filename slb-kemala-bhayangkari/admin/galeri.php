<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

auth_require();
$boot = admin_boot_data('galeri');

layout_open([
    'kind'           => 'admin',
    'title'          => 'Galeri — Portal Admin — SLB Kemala Bhayangkari',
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
          <li><a class="tab" href="statistik.php">Statistik</a></li>
          <li><a class="tab" href="kegiatan.php">Kegiatan Beranda</a></li>
          <li><a class="tab" href="layanan.php">Layanan</a></li>
          <li><a class="tab" href="fasilitas.php">Fasilitas</a></li>
          <li><a class="tab" href="ekstrakurikuler.php">Ekstrakurikuler</a></li>
          <li><a class="tab" href="galeri.php" aria-current="page">Galeri</a></li>
          <li><a class="tab" href="guru.php">Guru</a></li>
        </ul>
        <div class="bar" id="publish-bar" role="status"<?= $boot['dirty'] ? '' : ' hidden' ?>>
          <span>Ada perubahan yang belum dipublikasikan.</span>
          <button type="button" class="btn btn--primary" id="publish-btn">Simpan &amp; publikasikan</button>
        </div>
        <noscript><p class="panel">Portal admin membutuhkan JavaScript. Silakan aktifkan JavaScript pada browser Anda.</p></noscript>
        <div id="admin-app" data-section="galeri" data-guard>
          <section class="panel panel--rows" aria-label="Daftar data"><ul class="rows" id="rows" aria-live="polite"></ul></section>
          <section class="panel panel--form" id="form-panel" aria-labelledby="form-title">
          <h2 class="panel__title" id="form-title">Tambah data</h2>
          <form id="item-form" novalidate autocomplete="off">
            <div class="field" id="field-judul">
              <label class="field__label" for="f-judul">Judul</label>
              <input class="input" id="f-judul" name="judul" type="text" maxlength="120" placeholder="Contoh: Judul data" aria-describedby="f-judul-err">
              <p class="field__error" id="f-judul-err" hidden>Judul wajib diisi.</p>
            </div>
            <div class="field" id="field-deskripsi">
              <label class="field__label" for="f-deskripsi">Deskripsi foto</label>
              <textarea class="textarea" id="f-deskripsi" name="deskripsi" rows="3" maxlength="400" placeholder="Ceritakan momen atau kegiatan dalam foto…"></textarea>
            </div>
            <div class="field" id="field-foto">
              <span class="field__label" id="f-foto-label">Foto (opsional)</span>
              <label class="file">
                <input type="file" id="f-foto" accept="image/*" aria-labelledby="f-foto-label" aria-describedby="f-foto-err">
                <span class="btn btn--outline btn--sm file__btn">Pilih file</span>
                <span class="file__name" id="f-foto-name">Belum ada file dipilih</span>
                <img class="file__thumb" id="f-foto-thumb" alt="" hidden>
                <button type="button" class="file__clear" id="f-foto-clear" hidden>Hapus foto</button>
              </label>
              <p class="field__error" id="f-foto-err" hidden></p>
            </div>
            <div class="form-actions">
              <button class="btn btn--primary" type="submit" id="f-submit">Tambah</button>
              <button class="btn btn--outline btn--ghost" type="button" id="f-cancel" hidden>Batal</button>
            </div>
          </form>
        </section>
        </div>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

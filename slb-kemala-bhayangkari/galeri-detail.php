<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$galleryItem = null;
if ($id !== '' && ctype_digit($id)) {
    foreach ($site['galeri'] as $item) {
        if ($item['id'] === $id) {
            $galleryItem = $item;
            break;
        }
    }
}
if ($galleryItem === null) {
    http_response_code(404);
}
$title = $galleryItem !== null ? $galleryItem['judul'] : 'Foto galeri tidak ditemukan';
$photo = $galleryItem !== null ? safe_src($galleryItem['foto']) : '';
layout_open([
    'kind'        => 'public',
    'nav'         => 'galeri',
    'file'        => 'galeri-detail.php',
    'title'       => $title . ' — Galeri SLB Kemala Bhayangkari',
    'description' => $galleryItem !== null && $galleryItem['deskripsi'] !== '' ? $galleryItem['deskripsi'] : 'Foto dan dokumentasi kegiatan SLB Kemala Bhayangkari.',
    'body_class'  => 'page-galeri',
    'data_page'   => 'galeri-' . ($galleryItem !== null ? $galleryItem['id'] : ''),
    'settings'    => $site['settings'],
]);
?>
<main id="konten">
  <section class="hero hero--page">
    <div class="container hero__inner">
      <p class="hero__eyebrow">GALERI SEKOLAH</p>
      <h1 class="hero__title"><?= esc($title) ?></h1>
      <p class="hero__lead">Cerita di balik momen kegiatan sekolah.</p>
    </div>
    <img class="hero__kids" src="assets/img/kids-pair.svg" alt="" width="133" height="144" decoding="async">
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>
  <div class="main">
    <section class="section section--first">
      <div class="container">
        <?php if ($galleryItem === null): ?>
          <p class="notice tone-notice">Foto galeri yang diminta tidak tersedia.</p>
        <?php else: ?>
          <article class="gallery-detail">
            <figure class="gallery-detail__photo">
              <?php if ($photo !== ''): ?>
                <img src="<?= $photo ?>" alt="<?= esc($galleryItem['judul']) ?>" decoding="async">
              <?php else: ?>
                <img src="assets/img/scene-tall-school.svg" alt="Ilustrasi <?= esc($galleryItem['judul']) ?>" decoding="async">
              <?php endif; ?>
            </figure>
            <div class="gallery-detail__copy">
              <p class="eyebrow">Cerita sekolah</p>
              <h2><?= esc($galleryItem['judul']) ?></h2>
              <p><?= $galleryItem['deskripsi'] !== '' ? nl2br(esc($galleryItem['deskripsi'])) : 'Deskripsi foto belum tersedia.' ?></p>
            </div>
          </article>
        <?php endif; ?>
        <p class="detail-back"><a class="btn btn--outline btn--sm" href="galeri.php">Kembali ke Galeri</a></p>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

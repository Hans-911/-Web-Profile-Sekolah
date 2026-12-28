<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$facility = null;
if ($id !== '' && ctype_digit($id)) {
    foreach ($site['fasilitas'] as $item) {
        if ($item['id'] === $id) {
            $facility = $item;
            break;
        }
    }
}
if ($facility === null) {
    http_response_code(404);
}
$title = $facility !== null ? $facility['judul'] : 'Fasilitas tidak ditemukan';
$capacity = 'Informasi kapasitas belum diinformasikan.';
if ($facility !== null) {
    $normalizedTitle = function_exists('mb_strtolower') ? mb_strtolower($facility['judul'], 'UTF-8') : strtolower($facility['judul']);
    if ($normalizedTitle === 'ruang kelas' || $normalizedTitle === 'ruang keterampilan') {
        $capacity = 'Kapasitas: belum diinformasikan.';
    }
}
layout_open([
    'kind'        => 'public',
    'nav'         => 'fasilitas',
    'file'        => 'fasilitas-detail.php',
    'title'       => $title . ' — Fasilitas — SLB Kemala Bhayangkari',
    'description' => $facility !== null && $facility['deskripsi'] !== '' ? $facility['deskripsi'] : 'Informasi fasilitas SLB Kemala Bhayangkari.',
    'body_class'  => 'page-fasilitas',
    'data_page'   => 'fasilitas-' . ($facility !== null ? $facility['id'] : ''),
    'settings'    => $site['settings'],
]);
$photo = $facility !== null ? safe_src($facility['foto']) : '';
?>
<main id="konten">
  <section class="hero hero--page">
    <div class="container hero__inner"><p class="hero__eyebrow">SARANA PENDUKUNG</p><h1 class="hero__title"><?= esc($title) ?></h1><p class="hero__lead">Detail fasilitas SLB Kemala Bhayangkari.</p></div>
    <img class="hero__kids" src="assets/img/kids-pair.svg" alt="" width="133" height="144" decoding="async">
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>
  <div class="main"><section class="section section--first"><div class="container">
    <?php if ($facility === null): ?>
      <p class="notice tone-notice">Fasilitas yang diminta tidak tersedia.</p>
    <?php else: ?>
      <article class="facility-detail">
        <figure class="facility-detail__photo">
          <?php if ($photo !== ''): ?><img src="<?= $photo ?>" alt="<?= esc($facility['judul']) ?>" decoding="async"><?php else: ?><img src="assets/img/scene-tall-school.svg" alt="Ilustrasi <?= esc($facility['judul']) ?>" decoding="async"><?php endif; ?>
        </figure>
        <div class="facility-detail__copy">
          <p class="eyebrow">Fasilitas sekolah</p>
          <h2><?= esc($facility['judul']) ?></h2>
          <p><?= $facility['deskripsi'] !== '' ? esc($facility['deskripsi']) : 'Deskripsi fasilitas belum tersedia.' ?></p>
          <p class="facility-detail__capacity"><?= esc($capacity) ?></p>
        </div>
      </article>
    <?php endif; ?>
    <p class="detail-back"><a class="btn btn--outline btn--sm" href="fasilitas.php">Kembali ke Fasilitas</a></p>
  </div></section></div>
</main>
<?php layout_close();

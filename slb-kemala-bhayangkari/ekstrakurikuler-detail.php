<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$activity = null;
if ($id !== '' && ctype_digit($id)) {
    foreach ($site['ekstrakurikuler'] as $item) {
        if ($item['id'] === $id) {
            $activity = $item;
            break;
        }
    }
}
if ($activity === null) {
    http_response_code(404);
}
$title = $activity !== null ? $activity['judul'] : 'Ekstrakurikuler tidak ditemukan';
layout_open([
    'kind'        => 'public',
    'nav'         => 'profil',
    'file'        => 'ekstrakurikuler-detail.php',
    'title'       => $title . ' — Ekstrakurikuler — SLB Kemala Bhayangkari',
    'description' => $activity !== null && $activity['deskripsi'] !== '' ? $activity['deskripsi'] : 'Informasi ekstrakurikuler SLB Kemala Bhayangkari.',
    'body_class'  => 'page-profil',
    'data_page'   => 'profil-ekstrakurikuler',
    'settings'    => $site['settings'],
]);
$photo = $activity !== null ? safe_src($activity['foto']) : '';
?>
<main id="konten">
  <section class="hero hero--page">
    <div class="container hero__inner"><p class="hero__eyebrow">MINAT DAN BAKAT</p><h1 class="hero__title"><?= esc($title) ?></h1><p class="hero__lead">Ekstrakurikuler SLB Kemala Bhayangkari.</p></div>
    <img class="hero__kids" src="assets/img/kids-pair.svg" alt="" width="133" height="144" decoding="async">
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>
  <div class="main"><section class="section section--first"><div class="container">
    <?php if ($activity === null): ?>
      <p class="notice tone-notice">Ekstrakurikuler yang diminta tidak tersedia.</p>
    <?php else: ?>
      <article class="facility-detail">
        <figure class="facility-detail__photo">
          <?php if ($photo !== ''): ?><img src="<?= $photo ?>" alt="<?= esc($activity['judul']) ?>" decoding="async"><?php else: ?><img src="assets/img/scene-tall-kids.svg" alt="Ilustrasi <?= esc($activity['judul']) ?>" decoding="async"><?php endif; ?>
        </figure>
        <div class="facility-detail__copy"><p class="eyebrow">Ekstrakurikuler</p><h2><?= esc($activity['judul']) ?></h2><p><?= $activity['deskripsi'] !== '' ? esc($activity['deskripsi']) : 'Deskripsi kegiatan belum tersedia.' ?></p></div>
      </article>
    <?php endif; ?>
    <p class="detail-back"><a class="btn btn--outline btn--sm" href="profil-detail.php?bagian=ekstrakurikuler">Kembali ke Ekstrakurikuler</a></p>
  </div></section></div>
</main>
<?php layout_close();

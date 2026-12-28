<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');

layout_open([
    'kind'        => 'public',
    'nav'         => 'profil',
    'file'        => 'profil-sekolah.php',
    'title'       => 'Profil Sekolah — SLB Kemala Bhayangkari',
    'description' => 'Jelajahi sejarah, visi misi, guru, data murid, dan ekstrakurikuler SLB Kemala Bhayangkari.',
    'body_class'  => 'page-profil',
    'data_page'   => 'profil',
    'settings'    => $site['settings'],
]);
$profileLinks = [
    ['sambutan', 'Sambutan', 'Perjalanan dan pengenalan sekolah.'],
    ['visi-misi', 'Visi Misi', 'Arah dan tujuan pendidikan sekolah.'],
    ['guru', 'Guru', 'Kenali pendidik di sekolah kami.'],
    ['data-murid', 'Data Murid', 'Informasi jumlah peserta didik.'],
    ['ekstrakurikuler', 'Ekstrakurikuler', 'Kegiatan pengembangan minat dan bakat.'],
];
?>
<main id="konten">
  <section class="hero hero--page">
    <div class="container hero__inner">
      <p class="hero__eyebrow">TENTANG KAMI</p>
      <h1 class="hero__title">Profil SLB Kemala Bhayangkari</h1>
      <p class="hero__lead">Pilih informasi sekolah yang ingin Anda kenali lebih lanjut.</p>
    </div>
    <img class="hero__kids" src="assets/img/kids-pair.svg" alt="" width="133" height="144" decoding="async">
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>
  <div class="main">
    <section class="section section--first" aria-labelledby="h-profil">
      <div class="container">
        <header class="section-head">
          <p class="eyebrow">Informasi sekolah</p>
          <h2 id="h-profil">Jelajahi profil sekolah</h2>
        </header>
        <div class="grid grid--3 profile-links">
          <?php foreach ($profileLinks as [$key, $label, $description]): ?>
            <a class="card profile-links__item" href="profil-detail.php?bagian=<?= esc($key) ?>">
              <span class="card__icon"><?= svg_icon('book') ?></span>
              <span class="card__title"><?= esc($label) ?></span>
              <span class="card__text"><?= esc($description) ?></span>
              <span class="facility-card__more">Lihat informasi</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

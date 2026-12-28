<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');

layout_open([
    'kind'        => 'public',
    'nav'         => 'galeri',
    'file'        => 'galeri.php',
    'title'       => 'Galeri Kegiatan Sekolah — SLB Kemala Bhayangkari',
    'description' => 'Momen pembelajaran, kreativitas, dan kebersamaan di SLB Kemala Bhayangkari.',
    'body_class'  => 'page-galeri',
    'data_page'   => 'galeri',
    'settings'    => $site['settings'],
]);
?>
<main id="konten">
  <section class="hero hero--page">
    <svg class="deco deco--gold deco--star-a" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-b" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-c" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <div class="container hero__inner">
      <p class="hero__eyebrow">DOKUMENTASI</p>
      <h1 class="hero__title">Galeri Kegiatan Sekolah</h1>
      <p class="hero__lead">Momen pembelajaran, kreativitas, dan kebersamaan di SLB Kemala Bhayangkari.</p>
    </div>
    <img class="hero__kids" src="assets/img/kids-pair.svg" alt="" width="133" height="144" decoding="async">
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>

  <div class="main">
    <div class="page-decor" aria-hidden="true">
      <svg class="deco deco--gold deco-1" focusable="false"><use href="#i-star"/></svg>
      <svg class="deco deco--outline deco-2" focusable="false"><use href="#i-star"/></svg>
      <svg class="deco deco--outline deco-3" focusable="false"><use href="#i-star"/></svg>
    </div>
    <section class="section section--first" aria-labelledby="keterangan">
      <div class="container">
        <header class="section-head reveal" id="keterangan">
          <p class="eyebrow">Cerita sekolah</p>
          <h2 id="keterangan">Aktivitas dan momen berharga</h2>
          <p class="lead">Gunakan foto dokumentasi resmi yang telah mendapat izin publikasi.</p>
        </header>
        <div class="grid grid--3" id="foto" data-slb="galeri" aria-label="Foto kegiatan sekolah"><?= render_list('galeri', $site['galeri']) ?></div>
       
      </div>
    </section>
  </div>
</main>
<?php layout_close();

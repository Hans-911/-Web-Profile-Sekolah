<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');

layout_open([
    'kind'        => 'public',
    'nav'         => 'layanan',
    'file'        => 'layanan-pendidikan.php',
    'title'       => 'Layanan Pendidikan — SLB Kemala Bhayangkari',
    'description' => 'Program dan layanan pembelajaran SLB Kemala Bhayangkari yang disesuaikan dengan kebutuhan peserta didik.',
    'body_class'  => 'page-layanan',
    'data_page'   => 'layanan',
    'settings'    => $site['settings'],
]);
?>
<main id="konten">
  <section class="hero hero--page">
    <svg class="deco deco--gold deco--star-a" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-b" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-c" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <div class="container hero__inner">
      <p class="hero__eyebrow">PEMBELAJARAN</p>
      <h1 class="hero__title">Layanan Pendidikan</h1>
      <p class="hero__lead">Program dan layanan pembelajaran yang disesuaikan dengan kebutuhan peserta didik.</p>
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
    <section class="section section--first" aria-labelledby="h-program">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow">Program sekolah</p>
          <h2 id="h-program">Ruang untuk belajar dan berkembang</h2>
          <p class="lead">Kategori di bawah merupakan contoh struktur konten dan perlu disesuaikan dengan layanan resmi sekolah.</p>
        </header>
        <div class="grid grid--3" data-slb="layanan"><?= render_list('layanan', $site['layanan']) ?></div>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

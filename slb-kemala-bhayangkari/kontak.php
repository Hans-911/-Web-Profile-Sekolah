<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');

layout_open([
    'kind'        => 'public',
    'nav'         => 'kontak',
    'file'        => 'kontak.php',
    'title'       => 'Hubungi Kami — SLB Kemala Bhayangkari',
    'description' => 'Alamat, telepon/WhatsApp, dan email SLB Kemala Bhayangkari, Lintau, Tanah Datar.',
    'body_class'  => 'page-kontak',
    'data_page'   => 'kontak',
    'settings'    => $site['settings'],
]);
?>
<main id="konten">
  <section class="hero hero--page">
    <svg class="deco deco--gold deco--star-a" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-b" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-c" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <div class="container hero__inner">
      <p class="hero__eyebrow">TERHUBUNG</p>
      <h1 class="hero__title">Hubungi Kami</h1>
      <p class="hero__lead">Silakan hubungi sekolah untuk memperoleh informasi lebih lanjut.</p>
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
    <section class="section section--first" aria-labelledby="h-kontak">
      <div class="container">
        <header class="section-head reveal">
          <h2 id="h-kontak">Kami siap membantu Anda</h2>
          <p class="lead">Gunakan informasi berikut untuk menghubungi atau menemukan lokasi sekolah.</p>
        </header>
        <div class="grid grid--3">
          <article class="card card--contact tone-sky reveal">
            <span class="card__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-pin"/></svg></span>
            <h3 class="card__title">Alamat Sekolah</h3>
            <p class="card__text" data-slb-setting="alamat"><?= setting_html('alamat', $site['settings']) ?></p>
            <p class="card__tag">ALAMAT</p>
          </article>
          <article class="card card--contact tone-mint reveal">
            <span class="card__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-phone"/></svg></span>
            <h3 class="card__title">Telepon / WhatsApp</h3>
            <p class="card__text" data-slb-setting="telepon"><?= setting_html('telepon', $site['settings']) ?></p>
            <p class="card__tag">TELEPON</p>
          </article>
          <article class="card card--contact tone-butter reveal">
            <span class="card__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-mail"/></svg></span>
            <h3 class="card__title">Email Sekolah</h3>
            <p class="card__text" data-slb-setting="email"><?= setting_html('email', $site['settings']) ?></p>
            <p class="card__tag">EMAIL</p>
          </article>
        </div>

        <div class="map-panel reveal">
          <div>
            <h3>Lokasi Sekolah</h3>
            <p>Temukan lokasi SLB Kemala Bhayangkari melalui peta berikut. Anda dapat memperbesar peta atau membukanya di aplikasi Google Maps.</p>
          </div>
          <div class="map" id="map">
            <img class="map__pin" src="assets/img/icon-pin.svg" alt="" width="56" height="59" loading="lazy">
            <p class="map__title">Area Google Maps</p>
            <p class="map__hint">Peta lokasi sekolah akan ditampilkan di sini</p>
          <?= map_embed((string) cfg('map_embed_url', '')) ?></div>
        </div>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

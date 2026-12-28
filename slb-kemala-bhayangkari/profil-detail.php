<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');
$section = is_string($_GET['bagian'] ?? null) ? $_GET['bagian'] : '';
$sections = [
    'sejarah' => 'Sejarah Sekolah',
    'visi-misi' => 'Visi dan Misi',
    'guru' => 'Guru',
    'data-murid' => 'Data Murid',
    'ekstrakurikuler' => 'Ekstrakurikuler',
];
$valid = array_key_exists($section, $sections);
$title = $valid ? $sections[$section] : 'Informasi profil tidak ditemukan';
if (!$valid) {
    http_response_code(404);
}

layout_open([
    'kind'        => 'public',
    'nav'         => 'profil',
    'file'        => 'profil-detail.php',
    'title'       => $title . ' — SLB Kemala Bhayangkari',
    'description' => 'Informasi ' . strtolower($title) . ' SLB Kemala Bhayangkari Lintau, Tanah Datar.',
    'body_class'  => 'page-profil',
    'data_page'   => 'profil-' . ($valid ? $section : ''),
    'settings'    => $site['settings'],
]);
?>
<main id="konten">
  <section class="hero hero--page">
    <div class="container hero__inner">
      <p class="hero__eyebrow">PROFIL SEKOLAH</p>
      <h1 class="hero__title"><?= esc($title) ?></h1>
      <p class="hero__lead">Informasi SLB Kemala Bhayangkari Lintau, Tanah Datar.</p>
    </div>
    <img class="hero__kids" src="assets/img/kids-pair.svg" alt="" width="133" height="144" decoding="async">
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>
  <div class="main">
    <section class="section section--first" aria-labelledby="h-detail">
      <div class="container">
        <?php if (!$valid): ?>
          <p class="notice tone-notice">Halaman profil yang diminta tidak tersedia.</p>
        <?php elseif ($section === 'sejarah'): ?>
          <div class="feature feature--sm">
            <figure class="scene scene--f1 tone-sky" data-photo-slot="profil">
              <?= photo_slot_art('profil', 'profil.jpeg', 460, 266, false, 'gedung sekolah') ?>
              <figcaption class="scene__caption">SLB Kemala Bhayangkari</figcaption>
            </figure>
            <div class="feature__copy">
              <h2 id="h-detail">Perjalanan sekolah</h2>
              <div class="prose" data-slb-setting="sambutan"><?= setting_html('sambutan', $site['settings']) ?></div>
            </div>
          </div>
        <?php elseif ($section === 'visi-misi'): ?>
          <header class="section-head">
            <p class="eyebrow">Arah sekolah</p>
            <h2 id="h-detail">Nilai dan tujuan pendidikan</h2>
          </header>
          <div class="grid grid--2">
            <article class="card card--vm tone-sky"><span class="card__icon"><?= svg_icon('book') ?></span><h3 class="card__title">Visi Sekolah</h3><div class="card__text" data-slb-setting="visi"><?= setting_html('visi', $site['settings']) ?></div></article>
            <article class="card card--vm tone-mint"><span class="card__icon"><?= svg_icon('leaf') ?></span><h3 class="card__title">Misi Sekolah</h3><div class="card__text" data-slb-setting="misi"><?= setting_html('misi', $site['settings']) ?></div></article>
          </div>
        <?php elseif ($section === 'guru'): ?>
          <header class="section-head"><p class="eyebrow">Pendidik</p><h2 id="h-detail">Guru SLB Kemala Bhayangkari</h2></header>
          <?php if ($site['guru'] === []): ?>
            <p class="empty">Informasi guru belum tersedia.</p>
          <?php else: ?>
            <div class="grid grid--3 profile-people">
              <?php foreach ($site['guru'] as $i => $teacher): $photo = safe_src($teacher['foto']); ?>
                <article class="card profile-person tone-<?= esc(pick_tone(SLB_CARD_TONES, $i)['tone']) ?>">
                  <?php if ($photo !== ''): ?><img class="profile-person__photo" src="<?= $photo ?>" alt="<?= esc($teacher['judul']) ?>" loading="lazy" decoding="async"><?php else: ?><img class="profile-person__photo profile-person__photo--fallback" src="assets/img/scene-tall-school.svg" alt="" loading="lazy" decoding="async"><?php endif; ?>
                  <h3 class="card__title"><?= esc($teacher['judul']) ?></h3>
                  <?php if (!empty($teacher['jabatan'])): ?><p class="profile-person__role"><?= esc($teacher['jabatan']) ?></p><?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php elseif ($section === 'data-murid'): ?>
          <header class="section-head"><p class="eyebrow">Peserta didik</p><h2 id="h-detail">Data murid</h2></header>
          <?php $studentLevels = ['stat_murid_sd' => 'SDLB', 'stat_murid_smp' => 'SMPLB', 'stat_murid_sma' => 'SMALB']; ?>
          <?php $hasStudentCounts = false; foreach ($studentLevels as $key => $_label) { if ((string) ($site['statistik'][$key] ?? '') !== '') { $hasStudentCounts = true; break; } } ?>
          <?php if ($hasStudentCounts): ?>
            <div class="grid grid--3">
              <?php $studentIndex = 0; foreach ($studentLevels as $key => $label): ?>
                <?php $studentCount = (string) ($site['statistik'][$key] ?? ''); if ($studentCount === '') { continue; } ?>
                <article class="card profile-student tone-<?= esc(pick_tone(SLB_CARD_TONES, $studentIndex++)['tone']) ?>">
                  <p class="profile-student__number"><?= esc($studentCount) ?></p><h3 class="card__title">Murid <?= esc($label) ?></h3>
                </article>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="notice tone-notice">Informasi jumlah murid belum diinformasikan.</p>
          <?php endif; ?>
        <?php elseif ($section === 'ekstrakurikuler'): ?>
          <header class="section-head"><p class="eyebrow">Minat dan bakat</p><h2 id="h-detail">Kegiatan ekstrakurikuler</h2><p class="lead">Pilih kegiatan untuk melihat foto dan informasinya.</p></header>
          <?php if ($site['ekstrakurikuler'] === []): ?>
            <p class="empty">Informasi ekstrakurikuler belum tersedia.</p>
          <?php else: ?>
            <div class="grid grid--3">
              <?php foreach ($site['ekstrakurikuler'] as $i => $activity): $photo = safe_src($activity['foto']); ?>
                <a class="facility-card tone-<?= esc(pick_tone(SLB_SCENE_TONES, $i)['tone']) ?>" href="ekstrakurikuler-detail.php?id=<?= esc(rawurlencode($activity['id'])) ?>">
                  <span class="facility-card__image"><?php if ($photo !== ''): ?><img src="<?= $photo ?>" alt="" loading="lazy" decoding="async"><?php else: ?><img src="assets/img/scene-mid-kids.svg" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
                  <span class="facility-card__copy"><strong><?= esc($activity['judul']) ?></strong><?php if ($activity['deskripsi'] !== ''): ?><span><?= esc($activity['deskripsi']) ?></span><?php endif; ?><span class="facility-card__more">Lihat detail</span></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>
        <p class="detail-back"><a class="btn btn--outline btn--sm" href="profil-sekolah.php">Kembali ke Profil Sekolah</a></p>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

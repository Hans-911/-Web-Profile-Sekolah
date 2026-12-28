<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$site = content_load('published');

// Semua kategori statistik ditampilkan saat bagian ini diaktifkan oleh admin.
$stat = $site['statistik'];
$teacherCount = count($site['guru']);
$statCards = [
    ['stat_guru', $teacherCount, 'sky', 'user', 'Guru', 'Klik untuk melihat foto dan nama guru'],
];
foreach ([
    ['stat_murid_sd', 'mint', 'users', 'Murid SDLB', 'Peserta didik tingkat SDLB'],
    ['stat_murid_smp', 'sky', 'users', 'Murid SMPLB', 'Peserta didik tingkat SMPLB'],
    ['stat_murid_sma', 'lilac', 'users', 'Murid SMALB', 'Peserta didik tingkat SMALB'],
    ['stat_ekskul', 'butter', 'star', 'Ekstrakurikuler', 'Kegiatan yang sedang berjalan'],
] as [$key, $tone, $icon, $label, $text]) {
    $statCards[] = [$key, (int) $stat[$key], $tone, $icon, $label, $text];
}

layout_open([
    'kind'        => 'public',
    'nav'         => 'home',
    'file'        => 'index.php',
    'title'       => 'SLB Kemala Bhayangkari — Setiap Anak Istimewa, Setiap Potensi Berharga',
    'description' => 'Website resmi SLB Kemala Bhayangkari, Lintau, Tanah Datar. Pendidikan yang ramah, inklusif, dan mendukung tumbuh kembang serta kemandirian setiap peserta didik.',
    'body_class'  => 'page-home',
    'data_page'   => 'home',
    'settings'    => $site['settings'],
]);
?>
<main id="konten">
  <section class="hero hero--home">
    <svg class="deco deco--gold deco--star-a" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-b" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--star-c" aria-hidden="true" focusable="false"><use href="#i-star"/></svg>
    <svg class="deco deco--white deco--plane" width="58" height="41" aria-hidden="true" focusable="false"><use href="#i-plane"/></svg>
    <div class="container hero__grid">
      <div class="hero__copy">
        <p class="hero__eyebrow">SELAMAT DATANG DI SLB KEMALA BHAYANGKARI</p>
        <h1 class="hero__title">Setiap Anak Istimewa,<br><span class="accent">Setiap Potensi Berharga.</span></h1>
        <p class="hero__lead">Mendukung tumbuh kembang dan kemandirian peserta didik melalui pendidikan yang ramah, inklusif, dan bermakna.</p>
        <a class="btn btn--primary btn--lg" href="profil-sekolah.php">Jelajahi Profil</a>
      </div>
      <div class="hero__art">
        <img src="assets/img/hero-illustration.svg" alt="Ilustrasi tiga anak ceria di depan gedung sekolah" width="557" height="327" fetchpriority="high" decoding="async">
      </div>
    </div>
    <svg class="hero__wave" viewBox="0 0 1148 35" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 30.3C200-19.5 380 39.7 600 9c220-28.5 360 56.8 548 7.1V35H0z"/></svg>
  </section>

  <div class="main">
    <div class="page-decor" aria-hidden="true">
      <svg class="deco deco--gold deco-1" focusable="false"><use href="#i-star"/></svg>
      <svg class="deco deco--outline deco-2" focusable="false"><use href="#i-star"/></svg>
      <svg class="deco deco--outline deco-3" focusable="false"><use href="#i-star"/></svg>
    </div>
    <section class="section section--first" aria-labelledby="h-mengenal">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow">Mengenal sekolah</p>
          <h2 id="h-mengenal">Pendidikan yang berpusat pada potensi anak</h2>
          <p class="lead">Kami berkomitmen menyediakan lingkungan belajar yang aman, suportif, dan menghargai keunikan setiap peserta didik.</p>
        </header>
        <div class="grid grid--3">
          <a class="card card--link tone-sky reveal" href="profil-sekolah.php">
            <span class="card__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-book"/></svg></span>
            <h3 class="card__title">Profil Sekolah</h3>
            <p class="card__text">Kenali sejarah, visi, misi, dan identitas sekolah.</p>
          </a>
          <a class="card card--link tone-mint reveal" href="layanan-pendidikan.php">
            <span class="card__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-leaf"/></svg></span>
            <h3 class="card__title">Layanan Pendidikan</h3>
            <p class="card__text">Program pembelajaran yang sesuai dengan kebutuhan peserta didik.</p>
          </a>
          <a class="card card--link tone-butter reveal" href="fasilitas.php">
            <span class="card__icon"><svg class="ico" aria-hidden="true" focusable="false"><use href="#i-home"/></svg></span>
            <h3 class="card__title">Fasilitas Sekolah</h3>
            <p class="card__text">Ruang dan sarana pendukung kegiatan belajar.</p>
          </a>
        </div>
      </div>
    </section>

    <section class="section" id="statistik" aria-labelledby="h-statistik">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow">Sekolah dalam angka</p>
          <h2 id="h-statistik">Gambaran singkat sekolah kami</h2>
          <p class="lead">Jumlah pendidik, peserta didik, dan kegiatan di SLB Kemala Bhayangkari.</p>
        </header>
        <div class="grid grid--3">
<?php foreach ($statCards as [$key, $num, $tone, $icon, $label, $text]): ?>
<?php if ($key === 'stat_guru' && $teacherCount > 0): ?>
          <button class="card card--stat card--link card--stat-button tone-<?= esc($tone) ?> reveal" type="button" data-teachers-open aria-haspopup="dialog" aria-controls="teacher-dialog" aria-label="Lihat foto dan nama <?= esc((string) $num) ?> guru">
            <span class="card__icon"><?= svg_icon($icon) ?></span>
            <span class="stat__num"><?= esc(number_format($num, 0, ',', '.')) ?></span>
            <span class="card__title"><?= esc($label) ?></span>
            <span class="card__text"><?= esc($text) ?></span>
          </button>
<?php else: ?>
          <div class="card card--stat tone-<?= esc($tone) ?> reveal">
            <span class="card__icon"><?= svg_icon($icon) ?></span>
            <p class="stat__num"><?= esc(number_format($num, 0, ',', '.')) ?></p>
            <h3 class="card__title"><?= esc($label) ?></h3>
            <p class="card__text"><?= esc($text) ?></p>
          </div>
<?php endif; ?>
<?php endforeach; ?>
        </div>
      </div>
    </section>
<?php if ($teacherCount > 0): ?>
    <dialog class="teacher-dialog" id="teacher-dialog" aria-labelledby="teacher-dialog-title" aria-describedby="teacher-dialog-description">
      <div class="teacher-dialog__header">
        <div>
          <h2 class="teacher-dialog__title" id="teacher-dialog-title">Guru SLB Kemala Bhayangkari</h2>
          <p class="teacher-dialog__description" id="teacher-dialog-description"><?= esc(number_format($teacherCount, 0, ',', '.')) ?> guru dan tenaga pendidik</p>
        </div>
        <button class="teacher-dialog__close" type="button" data-teachers-close aria-label="Tutup daftar guru">×</button>
      </div>
      <ul class="teacher-grid">
<?php foreach ($site['guru'] as $teacher):
    $teacherName = esc($teacher['judul']);
    $teacherPhoto = safe_src((string) $teacher['foto']);
    $teacherRole = esc((string) ($teacher['jabatan'] ?? ''));
?>
        <li class="teacher-card">
<?php if ($teacherPhoto !== ''): ?>
          <img class="teacher-card__photo" src="<?= $teacherPhoto ?>" alt="Foto <?= $teacherName ?>" loading="lazy" decoding="async">
<?php else: ?>
          <span class="teacher-card__placeholder" aria-hidden="true"><?= svg_icon('user') ?></span>
<?php endif; ?>
          <p class="teacher-card__name"><?= $teacherName ?></p>
<?php if ($teacherRole !== ''): ?>
          <p class="teacher-card__role"><?= $teacherRole ?></p>
<?php endif; ?>
        </li>
<?php endforeach; ?>
      </ul>
    </dialog>
<?php endif; ?>

    <section class="section" aria-labelledby="h-kegiatan">
      <div class="container">
        <header class="section-head reveal">
          <p class="eyebrow">Kegiatan sekolah</p>
          <h2 id="h-kegiatan">Cerita dan aktivitas kami</h2>
          <p class="lead">Dokumentasi kegiatan pembelajaran, kreativitas, dan kebersamaan di sekolah.</p>
        </header>
        <div class="grid grid--3" data-slb="kegiatan"><?= render_list('kegiatan', $site['kegiatan']) ?></div>
      </div>
    </section>
  </div>
</main>
<?php layout_close();

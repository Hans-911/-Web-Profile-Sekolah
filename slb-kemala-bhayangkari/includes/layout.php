<?php
/**
 * Kerangka halaman bersama (head, navigasi, footer, skrip).
 *
 * Teks HTML di sini disalin dari halaman statis asli. Satu-satunya perbedaan adalah yang memang
 * dibutuhkan agar sistem dinamis berjalan: ekstensi tautan .html → .php, token CSRF, nonce CSP,
 * versi aset, dan daftar skrip.
 *
 * kind: public (halaman pengunjung) | notfound (404) | admin (portal) | login
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

const SLB_NAV = [
    ['home',      'index.php',              'Beranda'],
    ['profil',    'profil-sekolah.php',     'Profil Sekolah'],
    ['layanan',   'layanan-pendidikan.php', 'Layanan Pendidikan'],
    ['fasilitas', 'fasilitas.php',          'Fasilitas'],
    ['galeri',    'galeri.php',             'Galeri'],
    ['kontak',    'kontak.php',             'Kontak'],
];

/** Halaman publik yang boleh dituju setelah logout dari halaman tersebut. */
const SLB_PUBLIC_PAGES = ['index.php', 'profil-sekolah.php', 'layanan-pendidikan.php', 'fasilitas.php', 'galeri.php', 'kontak.php'];

/**
 * Konteks layout yang sedang dipakai (diisi oleh layout_open, dibaca layout_close).
 *
 * @param array<string,mixed>|null $set
 * @return array<string,mixed>
 */
function layout_ctx(?array $set = null): array
{
    static $ctx = [];
    if ($set !== null) {
        $ctx = $set;
    }
    return $ctx;
}

/**
 * Cetak awal halaman: <!doctype> … <head> … <body> … sprite … navigasi.
 * Setelah ini halaman mencetak <main>…</main>, lalu memanggil layout_close().
 *
 * @param array<string,mixed> $o
 */
function layout_open(array $o): void
{
    $kind = (string) ($o['kind'] ?? 'public');
    $o['kind'] = $kind;

    // Alamat dasar untuk tautan & aset: halaman publik di root, admin satu tingkat di dalam,
    // halaman 404 memakai alamat mutlak karena bisa tampil pada URL yang kedalamannya bebas.
    if (!isset($o['base'])) {
        $o['base'] = $kind === 'notfound' ? slb_base_path() : (($kind === 'admin' || $kind === 'login') ? '../' : '');
    }

    $isPublicKind = $kind === 'public' || $kind === 'notfound';
    if ($isPublicKind) {
        // Halaman publik selalu dimuat ulang agar perubahan dari admin langsung terlihat.
        $o['user'] = $o['user'] ?? auth_peek();
        header('Cache-Control: no-cache');
    }
    if (!isset($o['settings'])) {
        $o['settings'] = content_settings('published');
    }
    $o['scripts'] = $o['scripts'] ?? ($isPublicKind ? ['assets/js/site.js'] : ['assets/js/templates.js', 'assets/js/site.js']);

    layout_ctx($o);

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    echo layout_head($o);
    include SLB_ROOT . '/includes/layout/sprite.php';
    echo layout_nav($o);
}

/**
 * Cetak akhir halaman: footer, (toast), skrip, penutup.
 */
function layout_close(): void
{
    $o = layout_ctx();
    echo layout_footer($o);
    if ($o['kind'] === 'admin' || $o['kind'] === 'login') {
        echo '<div class="toast" id="toast" role="status" aria-live="polite"></div>' . "\n";
    }
    echo (string) ($o['before_scripts'] ?? '');
    foreach ($o['scripts'] as $path) {
        echo '<script src="' . esc(asset((string) $path, (string) $o['base'])) . '"></script>' . "\n";
    }
    echo "</body>\n</html>\n";
}

/**
 * @param array<string,mixed> $o
 */
function layout_head(array $o): string
{
    $kind = (string) $o['kind'];
    $base = esc((string) $o['base']);
    $title = esc((string) $o['title']);
    $desc = esc((string) $o['description']);
    $isPublic = $kind === 'public';
    $adminCss = $kind === 'admin' || $kind === 'login';

    $bodyClass = esc((string) ($o['body_class'] ?? ''));
    $dataPage = esc((string) ($o['data_page'] ?? ''));

    $s = "<!doctype html>\n<html lang=\"id\">\n<head>\n<meta charset=\"utf-8\">\n"
        . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
        . "<title>{$title}</title>\n"
        . "<meta name=\"description\" content=\"{$desc}\">\n"
        . ($isPublic ? '' : '<meta name="robots" content="noindex, nofollow">') . "\n"
        . "<meta name=\"theme-color\" content=\"#0b4f8a\">\n";

    if ($isPublic) {
        $s .= "<meta property=\"og:type\" content=\"website\">\n"
            . "<meta property=\"og:locale\" content=\"id_ID\">\n"
            . "<meta property=\"og:site_name\" content=\"SLB Kemala Bhayangkari\">\n"
            . "<meta property=\"og:title\" content=\"{$title}\">\n"
            . "<meta property=\"og:description\" content=\"{$desc}\">\n"
            . "<meta name=\"twitter:card\" content=\"summary\">\n";
    } elseif (isset($o['csrf'])) {
        $s .= '<meta name="csrf-token" content="' . esc((string) $o['csrf']) . "\">\n";
    } else {
        $s .= "\n";
    }

    $publicStyles = [
        'assets/css/base.css',
        'assets/css/layout.css',
        'assets/css/components.css',
        'assets/css/content.css',
        'assets/css/teachers.css',
        'assets/css/gallery.css',
        'assets/css/effects.css',
        'assets/css/responsive.css',
    ];
    $adminStyles = [
        'assets/css/admin-components.css',
        'assets/css/admin-login.css',
        'assets/css/admin-stats.css',
        'assets/css/admin-responsive.css',
    ];

    $s .= "<link rel=\"icon\" href=\"{$base}favicon.svg\" type=\"image/svg+xml\">\n";
    foreach ($publicStyles as $style) {
        $s .= '<link rel="stylesheet" href="' . esc(asset($style, (string) $o['base'])) . "\">\n";
    }
    if ($adminCss) {
        foreach ($adminStyles as $style) {
            $s .= '<link rel="stylesheet" href="' . esc(asset($style, (string) $o['base'])) . "\">\n";
        }
    }
    $s .= '<script nonce="' . slb_nonce() . "\">document.documentElement.classList.add('js')</script>\n"
        . "</head>\n"
        . "<body class=\"{$bodyClass}\" data-page=\"{$dataPage}\">\n"
        . "<a class=\"skip-link\" href=\"#konten\">Lewati ke konten utama</a>\n";

    return $s;
}

/**
 * @param array<string,mixed> $o
 */
function layout_nav(array $o): string
{
    $base = esc((string) $o['base']);
    $current = (string) ($o['nav'] ?? '');

    $s = '<header class="nav" id="nav">' . "\n"
        . '  <div class="nav__bar">' . "\n"
        . '    <a class="brand" href="' . $base . 'index.php" aria-label="SLB Kemala Bhayangkari — ke Beranda">' . "\n"
        . '      <span class="brand__mark"><img src="' . $base . 'assets/img/logo-slb.png" alt="Logo SLB Kemala Bhayangkari" width="40" height="40" decoding="async"></span>' . "\n"
        . '      <span class="brand__text"><span class="brand__name">KEMALA BHAYANGKARI</span><span class="brand__sub">Lintau • Tanah Datar</span></span>' . "\n"
        . '    </a>' . "\n"
        . '    <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="nav-panel" aria-label="Buka menu"><span></span><span></span><span></span></button>' . "\n"
        . '    <nav class="nav__panel" id="nav-panel" aria-label="Navigasi utama">' . "\n"
        . '      <ul class="nav__menu">' . "\n";
    foreach (SLB_NAV as [$key, $href, $label]) {
        $currentAttr = $key === $current ? ' aria-current="page"' : '';
        if ($key === 'profil' || $key === 'fasilitas' || $key === 'galeri') {
            $submenuId = 'nav-' . $key . '-submenu';
            $submenuItems = [];
            if ($key === 'profil') {
                $submenuItems = [
                    ['Sejarah', 'profil-detail.php?bagian=sejarah', 'profil-sejarah'],
                    ['Visi Misi', 'profil-detail.php?bagian=visi-misi', 'profil-visi-misi'],
                    ['Guru', 'profil-detail.php?bagian=guru', 'profil-guru'],
                    ['Data Murid', 'profil-detail.php?bagian=data-murid', 'profil-data-murid'],
                    ['Ekstrakurikuler', 'profil-detail.php?bagian=ekstrakurikuler', 'profil-ekstrakurikuler'],
                ];
            } elseif ($key === 'fasilitas') {
                $submenuItems[] = ['Semua Fasilitas', 'fasilitas.php', 'fasilitas'];
                foreach (content_items('fasilitas', 'published') as $facility) {
                    $submenuItems[] = [
                        $facility['judul'],
                        'fasilitas-detail.php?id=' . rawurlencode($facility['id']),
                        'fasilitas-' . $facility['id'],
                    ];
                }
            } else {
                $submenuItems = [
                    ['Foto', 'galeri.php#foto', ''],
                    ['Keterangan Detail', 'galeri.php#keterangan', ''],
                ];
                foreach (content_items('galeri', 'published') as $galleryItem) {
                    $submenuItems[] = [
                        $galleryItem['judul'],
                        'galeri-detail.php?id=' . rawurlencode($galleryItem['id']),
                        'galeri-' . $galleryItem['id'],
                    ];
                }
            }
            $s .= '          <li class="nav__item nav__item--has-submenu" data-submenu-kind="' . esc($key) . '">'
                . '<a class="nav__link nav__link--submenu" href="' . $base . $href . '"' . $currentAttr . ' aria-haspopup="true" aria-expanded="false" aria-controls="' . $submenuId . '" data-nav-submenu="' . $key . '">' . $label . '</a>'
                . '<button class="nav__submenu-toggle" type="button" aria-expanded="false" aria-controls="' . $submenuId . '" aria-label="Buka submenu ' . esc($label) . '"><span aria-hidden="true"></span></button>'
                . '<ul class="nav__submenu" id="' . $submenuId . '" aria-label="Submenu ' . esc($label) . '">';
            foreach ($submenuItems as [$submenuLabel, $submenuHref, $submenuPage]) {
                $submenuCurrent = $submenuPage !== '' && $submenuPage === (string) ($o['data_page'] ?? '')
                    ? ' aria-current="location"' : '';
                $s .= '<li><a class="nav__submenu-link" href="' . $base . esc($submenuHref) . '"' . $submenuCurrent . '>' . esc($submenuLabel) . '</a></li>';
            }
            $s .= '</ul></li>' . "\n";
        } else {
            $s .= '          <li><a class="nav__link" href="' . $base . $href . '"' . $currentAttr . '>' . $label . '</a></li>' . "\n";
        }
    }
    $s .= '      </ul>' . "\n"
        . '    </nav>' . "\n"
        . '  </div>' . "\n"
        . '</header>' . "\n";

    return $s;
}

/**
 * @param array<string,mixed> $o
 */
function layout_footer(array $o): string
{
    $kind = (string) $o['kind'];
    $base = esc((string) $o['base']);
    /** @var array<string,string> $settings */
    $settings = (array) $o['settings'];
    $user = isset($o['user']) && is_array($o['user']) ? $o['user'] : null;

    // Tautan admin pada daftar "Navigasi" footer (berbeda untuk publik, portal admin, dan login).
    if ($kind === 'admin') {
        $adminItems = '          <li class="footer__admin"><a href="logout.php?csrf=' . esc((string) ($o['csrf'] ?? '')) . '" data-admin-link data-logout data-logout-fixed>Logout Admin</a></li>' . "\n";
    } elseif ($kind === 'login') {
        $adminItems = '';
    } elseif ($user !== null) {
        $next = in_array((string) ($o['file'] ?? ''), SLB_PUBLIC_PAGES, true) ? '&amp;next=' . esc((string) $o['file']) : '';
        $adminItems = '          <li class="footer__admin" data-admin-portal><a href="' . $base . 'admin/pengaturan.php">Portal Admin</a></li>' . "\n"
            . '          <li class="footer__admin"><a href="' . $base . 'admin/logout.php?csrf=' . esc((string) ($user['csrf'] ?? '')) . $next . '" data-admin-link data-logout>Logout Admin</a></li>' . "\n";
    } else {
        $adminItems = '          <li class="footer__admin" data-admin-portal hidden><a href="' . $base . 'admin/pengaturan.php">Portal Admin</a></li>' . "\n"
            . '          <li class="footer__admin"><a href="' . $base . 'admin/login.php" data-admin-link>Login Admin</a></li>' . "\n";
    }

    return '<footer class="footer">' . "\n"
        . '  <svg class="footer__wave" viewBox="0 0 1148 21" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 16C200-12 380 34.7 580 13.2 780-9.2 960 30 1148 2V21H0z"/></svg>' . "\n"
        . '  <div class="container">' . "\n"
        . '    <div class="footer__grid">' . "\n"
        . '      <div class="footer__about">' . "\n"
        . '        <p class="footer__brand">SLB KEMALA BHAYANGKARI</p>' . "\n"
        . '        <p class="footer__tagline">Pendidikan yang ramah, inklusif, dan mendukung potensi setiap anak.</p>' . "\n"
        . '      </div>' . "\n"
        . '      <nav class="footer__nav" aria-label="Navigasi footer">' . "\n"
        . '        <h2 class="footer__title">Navigasi</h2>' . "\n"
        . '        <ul class="footer__list">' . "\n"
        . '          <li><a href="' . $base . 'profil-sekolah.php">Profil Sekolah</a></li>' . "\n"
        . '          <li><a href="' . $base . 'layanan-pendidikan.php">Layanan Pendidikan</a></li>' . "\n"
        . '          <li><a href="' . $base . 'fasilitas.php">Fasilitas Sekolah</a></li>' . "\n"
        . $adminItems
        . '        </ul>' . "\n"
        . '      </nav>' . "\n"
        . '      <div class="footer__contact">' . "\n"
        . '        <h2 class="footer__title">Kontak</h2>' . "\n"
        . '        <ul class="footer__list">' . "\n"
        . '          <li>Lintau, Tanah Datar</li>' . "\n"
        . '          <li data-slb-setting="footerTelepon">' . setting_html('footerTelepon', $settings) . '</li>' . "\n"
        . '          <li data-slb-setting="footerEmail">' . setting_html('footerEmail', $settings) . '</li>' . "\n"
        . '        </ul>' . "\n"
        . '      </div>' . "\n"
        . '    </div>' . "\n"
        . '    <p class="footer__copy">© <span data-year>' . date('Y') . '</span> SLB Kemala Bhayangkari, Lintau, Tanah Datar. Seluruh hak cipta dilindungi.</p>' . "\n"
        . '  </div>' . "\n"
        . '</footer>' . "\n";
}

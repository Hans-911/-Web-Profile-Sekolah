<?php
/**
 * Template markup untuk konten dinamis.
 *
 * Ini adalah port PHP dari assets/js/templates.js pada website statis asli. Keluaran HTML-nya
 * mempertahankan markup dan tampilan asli; item foto ditautkan ke halaman detail masing-masing.
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

/** Teks pengganti saat kolom pengaturan belum diisi admin (sama dengan website asli). */
const SLB_FALLBACK = [
    'sambutan'      => 'SLB Kemala Bhayangkari Lintau berupaya menghadirkan pendidikan yang menghargai kemampuan, kebutuhan, '
        . 'dan keunikan setiap anak. Melalui pembelajaran yang terarah dan dukungan lingkungan sekolah, '
        . 'peserta didik didorong untuk berkembang sesuai potensinya.',
    'visi'          => '(Masukkan rumusan visi resmi sekolah di bagian ini.)',
    'misi'          => '(Masukkan poin-poin misi resmi sekolah di bagian ini.)',
    'alamat'        => 'Lintau, Kabupaten Tanah Datar, Sumatera Barat.',
    'telepon'       => '(Masukkan nomor resmi sekolah.)',
    'email'         => '(Masukkan alamat email resmi sekolah.)',
    'footerTelepon' => '(kontak resmi)',
    'footerEmail'   => '(email resmi)',
];

/** Urutan warna kartu & ilustrasi (mengikuti desain). */
const SLB_CARD_TONES = [
    ['tone' => 'sky',    'icon' => 'book'],
    ['tone' => 'mint',   'icon' => 'leaf'],
    ['tone' => 'butter', 'icon' => 'home'],
    ['tone' => 'lilac',  'icon' => 'star'],
];
const SLB_SCENE_TONES = [
    ['tone' => 'sky',    'art' => 'kids'],
    ['tone' => 'mint',   'art' => 'school'],
    ['tone' => 'butter', 'art' => 'garden'],
    ['tone' => 'lilac',  'art' => 'kids'],
];
const SLB_KEGIATAN_TONES = [
    ['tone' => 'mint',   'art' => 'school'],
    ['tone' => 'sky',    'art' => 'kids'],
    ['tone' => 'lilac',  'art' => 'kids'],
    ['tone' => 'butter', 'art' => 'garden'],
];
const SLB_SCENE_BOX = [
    'short' => [320, 121],
    'mid'   => [320, 178],
    'tall'  => [320, 226],
];
const SLB_EMPTY_LIST = '<p class="empty">Belum ada data untuk ditampilkan.</p>';

/**
 * Hanya izinkan data-URI gambar, path relatif, atau URL http(s).
 * Hasilnya sudah aman ditaruh di atribut HTML.
 */
function safe_src(string $src): string
{
    $src = js_trim($src);
    if ($src === '') {
        return '';
    }
    if (preg_match('#^data:image/(png|jpe?g|webp|gif|avif);base64,[a-z0-9+/=]+$#iD', $src)) {
        return $src;
    }
    if (preg_match('#^(https?:)?//#i', $src) || preg_match('#^[\w./-][\w./%-]*$#D', $src)) {
        return esc($src);
    }
    return '';
}

function svg_icon(string $name, string $cls = 'ico'): string
{
    return '<svg class="' . $cls . '" aria-hidden="true" focusable="false"><use href="#i-' . $name . '"/></svg>';
}

/**
 * @param array<int,array<string,string>> $list
 * @return array<string,string>
 */
function pick_tone(array $list, int $i): array
{
    return $list[$i % count($list)];
}

/**
 * Kartu bergambar scene dengan keterangan di bawah (Kegiatan, Galeri, Fasilitas).
 *
 * @param array<string,string> $o title, photo, size, tone, art
 */
function scene_card(array $o): string
{
    $photo = safe_src((string) ($o['photo'] ?? ''));
    $size = isset(SLB_SCENE_BOX[$o['size'] ?? '']) ? (string) $o['size'] : 'tall';
    // kartu mini tidak punya versi "garden"
    $artName = ($size === 'short' && ($o['art'] ?? '') === 'garden') ? 'kids' : (string) $o['art'];
    $box = SLB_SCENE_BOX[$size];
    $title = (string) ($o['title'] ?? '');

    $art = $photo !== ''
        ? '<a class="scene__zoom" href="' . $photo . '" data-lightbox-trigger aria-label="Perbesar foto: ' . esc($title) . '"><img class="scene__photo" src="' . $photo . '" alt="' . esc($title) . '" loading="lazy" decoding="async"></a>'
        : '<img class="scene__img" src="assets/img/scene-' . $size . '-' . $artName . '.svg" alt="" width="' . $box[0] . '" height="' . $box[1] . '" loading="lazy" decoding="async">';

    return '<figure class="scene tone-' . $o['tone'] . ' scene--' . $size . ' reveal">'
        . '<div class="scene__art' . ($photo !== '' ? ' has-photo' : '') . '">' . $art . '</div>'
        . '<figcaption class="scene__caption">' . esc($title) . '</figcaption>'
        . '</figure>';
}

/**
 * Kartu teks: ikon + judul + deskripsi (Layanan, Fasilitas).
 *
 * @param array<string,string> $item
 */
function text_card(array $item, int $i): string
{
    $t = pick_tone(SLB_CARD_TONES, $i);
    $photo = safe_src((string) ($item['foto'] ?? ''));
    $judul = (string) ($item['judul'] ?? '');
    $deskripsi = (string) ($item['deskripsi'] ?? '');

    return '<article class="card tone-' . $t['tone'] . ($photo !== '' ? ' card--photo' : '') . ' reveal">'
        . ($photo !== ''
            ? '<div class="card__photo"><img src="' . $photo . '" alt="' . esc($judul) . '" loading="lazy" decoding="async"></div>'
            : '<span class="card__icon">' . svg_icon($t['icon']) . '</span>')
        . '<h3 class="card__title">' . esc($judul) . '</h3>'
        . ($deskripsi !== '' ? '<p class="card__text">' . esc($deskripsi) . '</p>' : '')
        . '</article>';
}

/**
 * kind: kegiatan | layanan | fasilitas-scenes | fasilitas-cards | galeri
 *
 * @param array<int,array<string,string>> $items
 */
function render_list(string $kind, array $items): string
{
    if (count($items) === 0) {
        return SLB_EMPTY_LIST;
    }
    $html = '';
    foreach (array_values($items) as $i => $it) {
        $title = (string) ($it['judul'] ?? '');
        $photo = (string) ($it['foto'] ?? '');
        switch ($kind) {
            case 'kegiatan':
                $k = pick_tone(SLB_KEGIATAN_TONES, $i);
                $html .= scene_card(['title' => $title, 'photo' => $photo, 'size' => 'short', 'tone' => $k['tone'], 'art' => $k['art']]);
                break;
            case 'galeri':
                $k = pick_tone(SLB_SCENE_TONES, $i);
                $image = safe_src($photo);
                $id = rawurlencode((string) ($it['id'] ?? ''));
                $html .= '<a class="gallery-card tone-' . $k['tone'] . ' reveal" href="galeri-detail.php?id=' . esc($id) . '">'
                    . '<span class="gallery-card__image">'
                    . ($image !== ''
                        ? '<img src="' . $image . '" alt="" loading="lazy" decoding="async">'
                        : '<img src="assets/img/scene-tall-' . esc($k['art']) . '.svg" alt="" loading="lazy" decoding="async">')
                    . '</span><span class="gallery-card__copy"><strong>' . esc($title) . '</strong>'
                    . ((string) ($it['deskripsi'] ?? '') !== '' ? '<span>' . esc((string) $it['deskripsi']) . '</span>' : '')
                    . '<span class="gallery-card__more">Lihat foto dan deskripsi</span></span></a>';
                break;
            case 'fasilitas-scenes':
                $k = pick_tone(SLB_SCENE_TONES, $i);
                $id = rawurlencode((string) ($it['id'] ?? ''));
                $image = safe_src($photo);
                $html .= '<a class="facility-card tone-' . $k['tone'] . ' reveal" href="fasilitas-detail.php?id=' . esc($id) . '">'
                    . '<span class="facility-card__image">'
                    . ($image !== ''
                        ? '<img src="' . $image . '" alt="" loading="lazy" decoding="async">'
                        : '<img src="assets/img/scene-mid-' . esc($k['art']) . '.svg" alt="" loading="lazy" decoding="async">')
                    . '</span><span class="facility-card__copy"><strong>' . esc($title) . '</strong>'
                    . ((string) ($it['deskripsi'] ?? '') !== '' ? '<span>' . esc((string) $it['deskripsi']) . '</span>' : '')
                    . '<span class="facility-card__more">Lihat detail</span></span></a>';
                break;
            case 'layanan':
            case 'fasilitas-cards':
                $html .= text_card($it, $i);
                break;
            default:
                break;
        }
    }
    return $html;
}

/* ---------- Teks pengaturan ---------- */

function tel_href(string $raw): string
{
    return 'tel:' . preg_replace('/[^\d+]/', '', $raw);
}

function paragraphs(string $v): string
{
    $html = '';
    foreach (text_lines($v) as $line) {
        $html .= '<p>' . esc($line) . '</p>';
    }
    return $html;
}

/**
 * HTML untuk satu kolom pengaturan (sambutan, visi, misi, alamat, telepon, email, footerTelepon, footerEmail).
 *
 * @param array<string,string> $s
 */
function setting_html(string $key, array $s): string
{
    $raw = js_trim((string) ($s[$key] ?? ''));

    switch ($key) {
        case 'sambutan':
            return paragraphs($raw !== '' ? $raw : SLB_FALLBACK['sambutan']);

        case 'visi':
            return $raw !== ''
                ? paragraphs($raw)
                : '<p class="is-placeholder">' . esc(SLB_FALLBACK['visi']) . '</p>';

        case 'misi':
            if ($raw === '') {
                return '<p class="is-placeholder">' . esc(SLB_FALLBACK['misi']) . '</p>';
            }
            $ls = [];
            foreach (text_lines($raw) as $line) {
                $ls[] = (string) preg_replace('/^([-*•]|[0-9]+[.)])[' . SLB_WS . ']+/u', '', $line);
            }
            if (count($ls) < 2) {
                return paragraphs(implode(' ', $ls));
            }
            $li = '';
            foreach ($ls as $line) {
                $li .= '<li>' . esc($line) . '</li>';
            }
            return '<ul class="checklist">' . $li . '</ul>';

        case 'alamat':
            return implode('<br>', array_map('esc', text_lines($raw !== '' ? $raw : SLB_FALLBACK['alamat'])));

        case 'telepon':
            return $raw !== ''
                ? '<a href="' . esc(tel_href($raw)) . '">' . esc($raw) . '</a>'
                : '<span class="is-placeholder">' . esc(SLB_FALLBACK['telepon']) . '</span>';

        case 'email':
            return $raw !== ''
                ? '<a href="mailto:' . esc($raw) . '">' . esc($raw) . '</a>'
                : '<span class="is-placeholder">' . esc(SLB_FALLBACK['email']) . '</span>';

        case 'footerTelepon':
            $t = js_trim((string) ($s['telepon'] ?? ''));
            return 'Telepon: ' . ($t !== '' ? '<a href="' . esc(tel_href($t)) . '">' . esc($t) . '</a>' : SLB_FALLBACK['footerTelepon']);

        case 'footerEmail':
            $m = js_trim((string) ($s['email'] ?? ''));
            return 'Email: ' . ($m !== '' ? '<a href="mailto:' . esc($m) . '">' . esc($m) . '</a>' : SLB_FALLBACK['footerEmail']);

        default:
            return '';
    }
}

/* ---------- Peta & foto tetap (dari config.php) ---------- */

function map_url_valid(string $url): bool
{
    // Tanpa spasi, tanda kutip, atau kurung sudut (URL embed asli selalu ter-encode).
    if (!preg_match('#^[^\s"\'<>\\\\]+$#D', $url)) {
        return false;
    }
    // Hanya domain Google yang sah: google.com, google.co.id, google.com.au, google.de, dst.
    // (Pola asli google\.[a-z.]+ ikut meloloskan "google.com.evil.com".)
    $tld = '(?:com|co\.[a-z]{2}|com\.[a-z]{2}|[a-z]{2})';
    return (bool) preg_match('#^https://(?:www\.)?google\.' . $tld . '/maps/embed\?#i', $url)
        // Format sederhana: https://www.google.com/maps?q=Nama%20Tempat&output=embed
        || (bool) preg_match('#^https://(?:www\.)?google\.' . $tld . '/maps\?(?:[^\#]*&)?output=embed(?:&|$)#i', $url)
        || (bool) preg_match('#^https://maps\.google\.' . $tld . '/maps\?#i', $url);
}

/** Embed Google Maps (hanya URL maps resmi). */
function map_embed(string $url): string
{
    $url = js_trim($url);
    if (!map_url_valid($url)) {
        return '';
    }
    return '<iframe class="map__frame" src="' . esc($url) . '" title="Peta lokasi SLB Kemala Bhayangkari" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>';
}

/** Asal (scheme + host) peta untuk aturan CSP frame-src; kosong bila peta tidak diset / tidak valid. */
function map_embed_origin(string $url): string
{
    $url = js_trim($url);
    if (!map_url_valid($url)) {
        return '';
    }
    $p = parse_url($url);
    return ($p !== false && isset($p['scheme'], $p['host'])) ? $p['scheme'] . '://' . $p['host'] : '';
}

/**
 * Isi .scene__art untuk kartu foto tetap (Profil, Layanan, Fasilitas lain):
 * memakai foto dari config.php bila ada, jika tidak memakai ilustrasi bawaan.
 */
function photo_slot_art(string $slot, string $img, int $w, int $h, bool $lazy, string $caption): string
{
    $src = safe_src((string) cfg('photos.' . $slot, ''));
    if ($src !== '') {
        return '<div class="scene__art has-photo"><img class="scene__photo" src="' . $src . '" alt="' . esc($caption) . '" loading="lazy" decoding="async"></div>';
    }
    return '<div class="scene__art"><img class="scene__img" src="assets/img/' . $img . '" alt="" width="' . $w . '" height="' . $h . '"'
        . ($lazy ? ' loading="lazy"' : '') . ' decoding="async"></div>';
}

<?php
/**
 * Pembantu data portal admin (dipakai halaman admin dan endpoint API).
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

/**
 * Daftar item draf untuk browser admin, dengan alamat foto yang bisa langsung dipakai dari folder admin/.
 *
 * @return array<int,array<string,string>>
 */
function api_items(string $section): array
{
    $items = content_items($section, 'draft');
    foreach ($items as &$it) {
        $it['fotoUrl'] = $it['foto'] !== '' ? '../' . $it['foto'] : '';
    }
    unset($it);
    return $items;
}

/**
 * Data awal yang ditanam di halaman portal (agar daftar langsung tampil tanpa menunggu permintaan tambahan).
 *
 * @return array<string,mixed>
 */
function admin_boot_data(string $section): array
{
    $draft = content_load('draft');
    $boot = ['section' => $section, 'dirty' => content_is_dirty($draft)];
    if ($section === 'pengaturan') {
        $boot['settings'] = $draft['settings'];
        return $boot;
    }
    if ($section === 'statistik') {
        $boot['stats'] = $draft['statistik'];
        return $boot;
    }
    $items = $draft[$section] ?? [];
    foreach ($items as &$it) {
        $it['fotoUrl'] = $it['foto'] !== '' ? '../' . $it['foto'] : '';
    }
    unset($it);
    $boot['items'] = $items;
    return $boot;
}

/**
 * Skrip data awal portal: JSON aman-HTML di dalam <script type="application/json">.
 *
 * @param array<string,mixed> $boot
 */
function admin_boot_script(array $boot): string
{
    return '<script type="application/json" id="admin-data">' . json_for_html($boot) . "</script>\n";
}

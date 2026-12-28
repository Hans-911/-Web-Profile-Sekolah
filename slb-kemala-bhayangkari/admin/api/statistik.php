<?php
/**
 * POST admin/api/statistik.php — simpan statistik sekolah ke DRAF.
 * Field: stat_murid_lb, stat_murid_smplb, stat_murid_smalb, stat_ekskul
 *        (angka bulat 0–99999; kosong = kartu tidak tampil),
 *        (+ token CSRF pada header X-CSRF-Token).
 */
declare(strict_types=1);

define('SLB_API', true);
require __DIR__ . '/../../includes/bootstrap.php';
require SLB_ROOT . '/includes/api.php';

api_start();

$labels = [
    'stat_murid_sd'  => 'Jumlah murid SD',
    'stat_murid_smp' => 'Jumlah murid SMP',
    'stat_murid_sma' => 'Jumlah murid SMA',
    'stat_ekskul' => 'Jumlah kegiatan ekstrakurikuler',
];

$values = [];
$errors = [];
foreach ($labels as $key => $label) {
    $raw = post_str($key);
    if ($raw === null) {
        api_fail(400, 'Data statistik tidak lengkap.');
    }
    $clean = clean_text($raw, false);
    if ($clean === null) {
        $errors[$key] = $label . ' mengandung karakter yang tidak valid.';
        continue;
    }
    $clean = js_trim($clean);
    if ($clean === '') {
        $values[$key] = '';
        continue;
    }
    if (!preg_match('/^\d{1,5}$/D', $clean)) {
        $errors[$key] = $label . ' harus berupa angka bulat 0–' . number_format(SLB_STAT_MAX, 0, ',', '.') . '.';
        continue;
    }
    $values[$key] = (string) (int) $clean;
}

if ($errors !== []) {
    api_fail(422, (string) reset($errors), ['errors' => $errors]);
}

$values['stat_tampil'] = '1';

content_save_stats($values);

api_ok(['stats' => $values, 'dirty' => content_is_dirty()]);

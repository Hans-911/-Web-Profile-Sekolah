<?php
/**
 * POST admin/api/settings.php — simpan pengaturan profil sekolah & kontak ke DRAF.
 * Field: sejarah, visi, misi, alamat, telepon, email (+ token CSRF pada header X-CSRF-Token).
 */
declare(strict_types=1);

define('SLB_API', true);
require __DIR__ . '/../../includes/bootstrap.php';
require SLB_ROOT . '/includes/api.php';

api_start();

/** Kolom yang boleh berisi beberapa baris. */
$multiline = ['sambutan' => true, 'visi' => true, 'misi' => true, 'alamat' => false, 'telepon' => false, 'email' => false];

$values = [];
$errors = [];
foreach (SLB_SETTING_KEYS as $key) {
    $raw = post_str($key);
    if ($raw === null) {
        api_fail(400, 'Data pengaturan tidak lengkap.');
    }
    $clean = clean_text($raw, $multiline[$key]);
    if ($clean === null) {
        $errors[$key] = 'Teks mengandung karakter yang tidak valid.';
        continue;
    }
    $clean = js_trim($clean);
    if (str_len($clean) > SLB_LIMITS[$key]) {
        $errors[$key] = 'Teks terlalu panjang (maksimal ' . SLB_LIMITS[$key] . ' karakter).';
        continue;
    }
    $values[$key] = $clean;
}

// Aturan yang sama dengan validasi di portal admin asli.
if (!isset($errors['telepon']) && $values['telepon'] !== '') {
    $digits = strlen((string) preg_replace('/\D/', '', $values['telepon']));
    if (!preg_match('/^\+?[\d\s().-]+$/D', $values['telepon']) || $digits < 6 || $digits > 16) {
        $errors['telepon'] = 'Nomor telepon belum benar. Gunakan angka, spasi, tanda + atau -.';
    }
}
// Aturan asli (tanpa spasi dan satu '@', domain ber-titik) + menolak karakter HTML/pelolos (< > " \) yang tidak sah pada alamat email.
if (!isset($errors['email']) && $values['email'] !== '' && !preg_match('/^[^\s@<>"\\\\]+@[^\s@<>"\\\\]+\.[^\s@<>"\\\\]{2,}$/uD', $values['email'])) {
    $errors['email'] = 'Format email belum benar.';
}

if ($errors !== []) {
    api_fail(422, (string) reset($errors), ['errors' => $errors]);
}

content_save_settings($values);

api_ok(['settings' => $values, 'dirty' => content_is_dirty()]);

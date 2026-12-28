<?php
/**
 * Unggah foto — validasi berlapis lalu simpan ulang sebagai JPEG baru.
 *
 * Lapisan keamanan:
 *   1. Kode galat unggahan PHP & ukuran file diperiksa.
 *   2. Isi file harus gambar sungguhan (getimagesize + finfo), hanya JPEG/PNG/GIF/WebP — SVG ditolak.
 *   3. Dimensi dibatasi agar tidak menghabiskan memori server.
 *   4. Gambar di-decode lalu di-encode ulang oleh GD: metadata (EXIF/GPS) dan muatan tersembunyi terbuang.
 *   5. Nama file dibuat sistem (acak) — nama dan ekstensi dari pengguna TIDAK pernah dipakai.
 * Ukuran hasil mengikuti perilaku aplikasi asli: sisi terpanjang maks 1000 px, JPEG kualitas 80, latar putih.
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

class UploadException extends RuntimeException
{
}

/** Apakah ada file yang benar-benar dikirim pada field ini? */
function upload_present(string $field): bool
{
    return isset($_FILES[$field]) && is_array($_FILES[$field])
        && (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function upload_error_message(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'Ukuran foto terlalu besar. Pilih foto yang lebih kecil.';
        case UPLOAD_ERR_PARTIAL:
            return 'Unggahan terputus. Coba lagi.';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
        case UPLOAD_ERR_EXTENSION:
            return 'Server tidak dapat menyimpan foto saat ini.';
        default:
            return 'Foto tidak dapat diunggah. Coba lagi.';
    }
}

/** Cukup memori untuk membuka gambar berukuran w × h? */
function upload_memory_ok(int $w, int $h): bool
{
    $limit = ini_bytes((string) ini_get('memory_limit'));
    if ($limit < 0) {
        return true;
    }
    return ($w * $h * 5) + memory_get_usage(true) + 6 * 1024 * 1024 < $limit;
}

/**
 * Proses satu foto unggahan. Mengembalikan alamat relatif file hasil (mis. "uploads/galeri-20261125-101500-ab12cd34ef56.jpg").
 *
 * @param array<string,mixed> $file elemen dari $_FILES
 * @throws UploadException pesan sudah ramah pengguna
 */
function upload_photo(array $file, string $prefix): string
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        throw new UploadException(upload_error_message($err));
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new UploadException('Foto tidak dapat dibaca. Coba file gambar lain.');
    }

    $max = (int) cfg('upload.max_bytes', 5 * 1024 * 1024);
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        throw new UploadException('Foto tidak dapat dibaca. Coba file gambar lain.');
    }
    if ($size > $max) {
        throw new UploadException('Ukuran foto terlalu besar (maksimal ' . round($max / 1048576, 1) . ' MB).');
    }

    $info = @getimagesize($tmp);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($allowed[$info[2]])) {
        throw new UploadException('File harus berupa gambar (JPG, PNG, WebP, atau GIF).');
    }
    [$w, $h, $type] = [(int) $info[0], (int) $info[1], (int) $info[2]];

    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi !== false ? finfo_file($fi, $tmp) : false;
        if ($fi !== false) {
            finfo_close($fi);
        }
        if ($mime !== false && !in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            throw new UploadException('File harus berupa gambar (JPG, PNG, WebP, atau GIF).');
        }
    }

    if ($w < 1 || $h < 1 || $w * $h > 40000000) {
        throw new UploadException('Dimensi foto terlalu besar. Pilih foto yang lebih kecil.');
    }

    $dir = SLB_ROOT . '/uploads';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new UploadException('Folder uploads tidak dapat dibuat. Periksa izin folder.');
    }
    if (!is_writable($dir)) {
        throw new UploadException('Folder uploads tidak dapat ditulis. Periksa izin folder.');
    }

    $prefix = (string) preg_replace('/[^a-z]/', '', strtolower($prefix));
    $name = ($prefix !== '' ? $prefix : 'foto') . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6));

    if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
        return upload_reencode($tmp, $type, $w, $h, $dir, $name);
    }

    // Tanpa ekstensi GD: simpan berkas asli yang sudah divalidasi (ekstensi dari jenis gambar, bukan dari nama file).
    $ext = $allowed[$type];
    if (!@move_uploaded_file($tmp, $dir . '/' . $name . '.' . $ext)) {
        throw new UploadException('Foto tidak dapat disimpan. Periksa izin folder uploads.');
    }
    @chmod($dir . '/' . $name . '.' . $ext, 0644);
    return 'uploads/' . $name . '.' . $ext;
}

/**
 * Decode → (putar sesuai EXIF) → kecilkan → encode JPEG baru.
 */
function upload_reencode(string $tmp, int $type, int $w, int $h, string $dir, string $name): string
{
    if (!upload_memory_ok($w, $h)) {
        throw new UploadException('Dimensi foto terlalu besar. Pilih foto yang lebih kecil.');
    }

    switch ($type) {
        case IMAGETYPE_JPEG:
            $src = @imagecreatefromjpeg($tmp);
            break;
        case IMAGETYPE_PNG:
            $src = @imagecreatefrompng($tmp);
            break;
        case IMAGETYPE_GIF:
            $src = @imagecreatefromgif($tmp);
            break;
        case IMAGETYPE_WEBP:
            $src = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false;
            break;
        default:
            $src = false;
    }
    if ($src === false) {
        throw new UploadException('Foto tidak dapat dibaca. Coba file gambar lain.');
    }

    // Putar sesuai orientasi kamera (browser biasanya sudah melakukannya sebelum mengunggah).
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmp);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $angles = [3 => 180, 6 => -90, 8 => 90];
        if (isset($angles[$orientation])) {
            $rot = @imagerotate($src, $angles[$orientation], 0);
            if ($rot !== false) {
                $src = $rot;
                $w = imagesx($src);
                $h = imagesy($src);
            }
        }
    }

    $maxSide = max(100, (int) cfg('upload.max_side', 1000));
    $scale = min(1.0, $maxSide / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));

    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, (int) imagecolorallocate($dst, 255, 255, 255)); // latar putih untuk PNG/GIF transparan
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $quality = min(95, max(40, (int) cfg('upload.jpeg_quality', 80)));
    $dest = $dir . '/' . $name . '.jpg';
    $tmpOut = $dest . '.tmp';
    if (!@imagejpeg($dst, $tmpOut, $quality) || !@rename($tmpOut, $dest)) {
        @unlink($tmpOut);
        throw new UploadException('Foto tidak dapat disimpan. Periksa izin folder uploads.');
    }
    @chmod($dest, 0644);

    return 'uploads/' . $name . '.jpg';
}

/** Hapus file hasil unggahan yang baru dibuat bila langkah berikutnya gagal. */
function upload_discard(string $rel): void
{
    if ($rel !== '' && upload_path_valid($rel) && is_file(SLB_ROOT . '/' . $rel)) {
        @unlink(SLB_ROOT . '/' . $rel);
    }
}

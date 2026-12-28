<?php
/**
 * POST admin/api/item.php — tambah / ubah / hapus satu item pada DRAF.
 *
 * Field (multipart/form-data):
 *   section      kegiatan | layanan | fasilitas | ekstrakurikuler | galeri | guru
 *   op           create | update | delete
 *   id           (update, delete) id item draf
 *   judul        wajib (create, update)
 *   deskripsi    (layanan, fasilitas, & ekstrakurikuler)
 *   foto         file gambar (opsional; pada update berarti mengganti foto)
 *   foto_action  'remove' untuk menghapus foto yang ada (update)
 */
declare(strict_types=1);

define('SLB_API', true);
require __DIR__ . '/../../includes/bootstrap.php';
require SLB_ROOT . '/includes/api.php';
require SLB_ROOT . '/includes/upload.php';

api_start();

$section = post_str('section') ?? '';
if (!section_exists($section)) {
    api_fail(400, 'Bagian konten tidak dikenal.');
}
$hasDesc = SLB_SECTIONS[$section]['desc'];
$op = post_str('op') ?? '';

/** @return string id numerik yang valid */
$requireId = static function (): string {
    $id = post_str('id') ?? '';
    if ($id === '' || !ctype_digit($id) || strlen($id) > 10) {
        api_fail(400, 'Data tidak valid. Muat ulang halaman lalu coba lagi.');
    }
    return $id;
};

/** @return array{0:string,1:string,2:string} [judul, deskripsi, jabatan] yang sudah dibersihkan & divalidasi */
$readFields = static function () use ($hasDesc, $section): array {
    $titleLabel = $section === 'guru' ? 'Nama guru' : ($section === 'ekstrakurikuler' ? 'Nama ekstrakurikuler' : 'Judul');
    $judulRaw = post_str('judul');
    $judul = $judulRaw === null ? null : clean_text($judulRaw, false);
    if ($judul === null) {
        api_fail(422, 'Judul tidak valid.', ['field' => 'judul']);
    }
    $judul = js_trim($judul);
    if ($judul === '') {
        api_fail(422, $titleLabel . ' wajib diisi.', ['field' => 'judul']);
    }
    if (str_len($judul) > SLB_LIMITS['judul']) {
        api_fail(422, $titleLabel . ' terlalu panjang (maksimal ' . SLB_LIMITS['judul'] . ' karakter).', ['field' => 'judul']);
    }

    $deskripsi = '';
    if ($hasDesc) {
        $d = clean_text(post_str('deskripsi') ?? '', true);
        if ($d === null) {
            api_fail(422, 'Deskripsi tidak valid.', ['field' => 'deskripsi']);
        }
        $deskripsi = js_trim($d);
        if (str_len($deskripsi) > SLB_LIMITS['deskripsi']) {
            api_fail(422, 'Deskripsi terlalu panjang (maksimal ' . SLB_LIMITS['deskripsi'] . ' karakter).', ['field' => 'deskripsi']);
        }
    }
    $jabatan = '';
    if ($section === 'guru') {
        $jabatanRaw = post_str('jabatan') ?? '';
        $jabatan = clean_text($jabatanRaw, false);
        if ($jabatan === null || !in_array($jabatan, SLB_JABATAN_GURU, true)) {
            api_fail(422, 'Jabatan guru wajib dipilih.', ['field' => 'jabatan']);
        }
    }
    return [$judul, $deskripsi, $jabatan];
};

/** Simpan foto unggahan (jika ada). Kegagalan → respons galat. */
$storeUpload = static function () use ($section): string {
    if (!upload_present('foto')) {
        return '';
    }
    try {
        return upload_photo($_FILES['foto'], $section);
    } catch (UploadException $e) {
        api_fail(422, $e->getMessage(), ['field' => 'foto']);
    }
    return '';
};

switch ($op) {
    case 'create':
        [$judul, $deskripsi, $jabatan] = $readFields();
        $foto = $storeUpload();
        try {
            content_item_create($section, $judul, $deskripsi, $foto, $jabatan);
        } catch (Throwable $e) {
            upload_discard($foto);
            throw $e;
        }
        break;

    case 'update':
        $id = $requireId();
        [$judul, $deskripsi, $jabatan] = $readFields();
        $newFoto = $storeUpload();
        $fotoArg = null; // null = foto tidak diubah
        if ($newFoto !== '') {
            $fotoArg = $newFoto;
        } elseif ((post_str('foto_action') ?? '') === 'remove') {
            $fotoArg = '';
        }
        try {
            $oldFoto = content_item_update($section, $id, $judul, $hasDesc ? $deskripsi : null, $fotoArg, $section === 'guru' ? $jabatan : null);
        } catch (Throwable $e) {
            upload_discard($newFoto);
            throw $e;
        }
        if ($oldFoto === null) {
            upload_discard($newFoto);
            api_fail(404, 'Data tidak ditemukan. Muat ulang halaman lalu coba lagi.');
        }
        if ($fotoArg !== null && $oldFoto !== '' && $oldFoto !== $fotoArg) {
            content_release_file($oldFoto);
        }
        break;

    case 'delete':
        $id = $requireId();
        $oldFoto = content_item_delete($section, $id);
        if ($oldFoto === null) {
            api_fail(404, 'Data tidak ditemukan. Muat ulang halaman lalu coba lagi.');
        }
        if ($oldFoto !== '') {
            content_release_file($oldFoto);
        }
        break;

    default:
        api_fail(400, 'Aksi tidak dikenal.');
}

if (random_int(1, 10) === 1) {
    content_sweep_uploads();
}

api_ok(['items' => api_items($section), 'dirty' => content_is_dirty()]);

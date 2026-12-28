<?php
/**
 * Akses data konten (MySQL).
 *
 * Model data — setiap konten punya dua salinan:
 *   • status 'draft'     : yang sedang diedit di portal admin
 *   • status 'published' : yang dilihat pengunjung website
 * Tombol "Simpan & publikasikan" menyalin seluruh draf ke 'published' dalam satu transaksi
 * (sama seperti konsep draf → publikasi pada website statis asli, tetapi kini tersimpan di server
 * sehingga berlaku untuk semua pengunjung di semua perangkat).
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

/** Bagian konten berbentuk daftar. desc = tabelnya punya kolom deskripsi. */
const SLB_SECTIONS = [
    'kegiatan'  => ['desc' => false],
    'layanan'   => ['desc' => true],
    'fasilitas' => ['desc' => true],
    'ekstrakurikuler' => ['desc' => true],
    'galeri'    => ['desc' => true],
    'guru'      => ['desc' => false, 'jabatan' => true],
];

const SLB_JABATAN_GURU = [
    'Kepala Sekolah',
    'Guru Kelas',
    'Guru PAI',
    'Guru Bahasa Inggris',
    'Petugas Kebersihan',
    'Sopir',
];

const SLB_SETTING_KEYS = ['sambutan', 'visi', 'misi', 'alamat', 'telepon', 'email'];

/**
 * Statistik sekolah (Beranda): jumlah guru, murid SD/SMP/SMA, dan ekstrakurikuler.
 * Disimpan di tabel `pengaturan` (draf/terbit) seperti pengaturan lainnya.
 * Bagian "Sekolah dalam Angka" selalu tampil di Beranda.
 */
const SLB_STAT_KEYS = ['stat_murid_sd', 'stat_murid_smp', 'stat_murid_sma', 'stat_ekskul', 'stat_tampil'];

/** Angka statistik terbesar yang diterima (5 digit). */
const SLB_STAT_MAX = 99999;

/** Batas panjang (sama dengan atribut maxlength pada formulir admin asli). */
const SLB_LIMITS = [
    'judul'     => 120,
    'deskripsi' => 400,
    'sambutan'  => 1200,
    'visi'      => 800,
    'misi'      => 1200,
    'alamat'    => 200,
    'telepon'   => 40,
    'email'     => 120,
];

/**
 * Nama tabel yang aman (whitelist) untuk disisipkan ke SQL.
 */
function section_table(string $section): string
{
    if (!isset(SLB_SECTIONS[$section])) {
        throw new InvalidArgumentException('Bagian konten tidak dikenal.');
    }
    return '`' . $section . '`';
}

function section_exists(string $section): bool
{
    return isset(SLB_SECTIONS[$section]);
}

/**
 * Nilai pengaturan bawaan (data awal website asli; dipakai bila baris di database hilang).
 *
 * @return array<string,string>
 */
function default_settings(): array
{
    return [
        'sambutan' => SLB_FALLBACK['sambutan'],
        'visi'     => '',
        'misi'     => '',
        'alamat'   => SLB_FALLBACK['alamat'],
        'telepon'  => '',
        'email'    => '',
    ];
}

/**
 * Nilai statistik bawaan: angka belum diisi dan bagian selalu ditampilkan.
 *
 * @return array<string,string>
 */
function default_stats(): array
{
    return [
        'stat_murid_sd' => '',
        'stat_murid_smp' => '',
        'stat_murid_sma' => '',
        'stat_ekskul' => '',
        'stat_tampil' => '1',
    ];
}

/* =====================================================================
 * Membaca
 * ===================================================================== */

/**
 * @return array<string,string>
 */
function content_settings(string $status): array
{
    $out = default_settings();
    $st = db()->prepare('SELECT kunci, nilai FROM pengaturan WHERE status = ?');
    $st->execute([$status]);
    foreach ($st->fetchAll() as $row) {
        if (array_key_exists($row['kunci'], $out)) {
            $out[$row['kunci']] = (string) $row['nilai'];
        }
    }
    return $out;
}

/**
 * Statistik sekolah untuk satu status. Angka yang tidak sah dibaca sebagai kosong.
 *
 * @return array<string,string>
 */
function content_stats(string $status): array
{
    $out = default_stats();
    $keys = SLB_STAT_KEYS;
    $placeholders = implode(', ', array_fill(0, count($keys), '?'));
    $st = db()->prepare("SELECT kunci, nilai FROM pengaturan WHERE status = ? AND kunci IN ({$placeholders})");
    $st->execute(array_merge([$status], $keys));
    foreach ($st->fetchAll() as $row) {
        $k = (string) $row['kunci'];
        $v = (string) $row['nilai'];
        if (!array_key_exists($k, $out)) {
            continue;
        }
        if ($k === 'stat_tampil') {
            $out[$k] = $v === '1' ? '1' : '0';
        } else {
            $out[$k] = preg_match('/^\d{1,5}$/D', $v) ? (string) (int) $v : '';
        }
    }
    return $out;
}

/**
 * @return array<int,array<string,string>>
 */
function content_items(string $section, string $status): array
{
    $table = section_table($section);
    $conf = SLB_SECTIONS[$section];
    $cols = 'id, judul';
    if ($conf['desc']) {
        $cols .= ', deskripsi';
    }
    if (!empty($conf['jabatan'])) {
        $cols .= ', jabatan';
    }
    $cols .= ', foto';
    $st = db()->prepare("SELECT {$cols} FROM {$table} WHERE status = ? ORDER BY urutan, id");
    $st->execute([$status]);

    $items = [];
    foreach ($st->fetchAll() as $row) {
        $item = ['id' => (string) $row['id'], 'judul' => (string) $row['judul']];
        if (SLB_SECTIONS[$section]['desc']) {
            $item['deskripsi'] = (string) $row['deskripsi'];
        }
        if (!empty(SLB_SECTIONS[$section]['jabatan'])) {
            $item['jabatan'] = (string) $row['jabatan'];
        }
        $item['foto'] = (string) $row['foto'];
        $items[] = $item;
    }
    return $items;
}

/**
 * Seluruh konten untuk satu status ('published' untuk pengunjung, 'draft' untuk admin).
 *
 * @return array<string,mixed>
 */
function content_load(string $status): array
{
    $data = ['settings' => content_settings($status), 'statistik' => content_stats($status)];
    foreach (SLB_SECTIONS as $name => $_) {
        $data[$name] = content_items($name, $status);
    }
    return $data;
}

/**
 * Sidik jari isi konten (tanpa id) untuk membandingkan draf dengan yang sudah terbit.
 *
 * @param array<string,mixed> $data
 */
function content_signature(array $data): string
{
    $sig = ['settings' => []];
    foreach (SLB_SETTING_KEYS as $k) {
        $sig['settings'][$k] = (string) ($data['settings'][$k] ?? '');
    }
    $sig['statistik'] = [];
    foreach (SLB_STAT_KEYS as $k) {
        $sig['statistik'][$k] = (string) ($data['statistik'][$k] ?? default_stats()[$k]);
    }
    foreach (SLB_SECTIONS as $name => $conf) {
        $rows = [];
        foreach ($data[$name] as $it) {
            $rows[] = [
                $it['judul'],
                $conf['desc'] ? ($it['deskripsi'] ?? '') : '',
                !empty($conf['jabatan']) ? ($it['jabatan'] ?? '') : '',
                $it['foto'],
            ];
        }
        $sig[$name] = $rows;
    }
    return (string) json_encode($sig, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

/**
 * Ada perubahan di draf yang belum dipublikasikan?
 *
 * @param array<string,mixed>|null $draft draf yang sudah dimuat (opsional, menghemat query)
 */
function content_is_dirty(?array $draft = null): bool
{
    $draft = $draft ?? content_load('draft');
    return content_signature($draft) !== content_signature(content_load('published'));
}

/* =====================================================================
 * Menulis (selalu ke draf)
 * ===================================================================== */

/**
 * @param array<string,string> $values
 */
function content_save_settings(array $values): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("INSERT INTO pengaturan (kunci, status, nilai) VALUES (?, 'draft', ?) ON DUPLICATE KEY UPDATE nilai = ?");
        foreach (SLB_SETTING_KEYS as $k) {
            $v = (string) ($values[$k] ?? '');
            $st->execute([$k, $v, $v]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Simpan statistik sekolah ke DRAF (angka sudah divalidasi pemanggil).
 *
 * @param array<string,string> $values
 */
function content_save_stats(array $values): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("INSERT INTO pengaturan (kunci, status, nilai) VALUES (?, 'draft', ?) ON DUPLICATE KEY UPDATE nilai = ?");
        foreach (SLB_STAT_KEYS as $k) {
            $v = (string) ($values[$k] ?? default_stats()[$k]);
            $st->execute([$k, $v, $v]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Tambah item di akhir daftar draf. Mengembalikan id item baru.
 */
function content_item_create(string $section, string $judul, string $deskripsi, string $foto, string $jabatan = ''): string
{
    $table = section_table($section);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT COALESCE(MAX(urutan), 0) + 1 FROM {$table} WHERE status = 'draft'");
        $st->execute();
        $next = (int) $st->fetchColumn();

        if (!empty(SLB_SECTIONS[$section]['jabatan'])) {
            $ins = $pdo->prepare("INSERT INTO {$table} (status, urutan, judul, jabatan, foto) VALUES ('draft', ?, ?, ?, ?)");
            $ins->execute([$next, $judul, $jabatan, $foto]);
        } elseif (SLB_SECTIONS[$section]['desc']) {
            $ins = $pdo->prepare("INSERT INTO {$table} (status, urutan, judul, deskripsi, foto) VALUES ('draft', ?, ?, ?, ?)");
            $ins->execute([$next, $judul, $deskripsi, $foto]);
        } else {
            $ins = $pdo->prepare("INSERT INTO {$table} (status, urutan, judul, foto) VALUES ('draft', ?, ?, ?)");
            $ins->execute([$next, $judul, $foto]);
        }
        $id = (string) $pdo->lastInsertId();
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Ubah item draf. $foto === null berarti foto tidak diubah.
 * Mengembalikan alamat foto LAMA (string, bisa kosong) bila item ditemukan, atau null bila tidak ada.
 */
function content_item_update(string $section, string $id, string $judul, ?string $deskripsi, ?string $foto, ?string $jabatan = null): ?string
{
    $table = section_table($section);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT foto FROM {$table} WHERE id = ? AND status = 'draft' FOR UPDATE");
        $st->execute([(int) $id]);
        $row = $st->fetch();
        if ($row === false) {
            $pdo->rollBack();
            return null;
        }

        $set = ['judul = ?'];
        $args = [$judul];
        if (SLB_SECTIONS[$section]['desc'] && $deskripsi !== null) {
            $set[] = 'deskripsi = ?';
            $args[] = $deskripsi;
        }
        if (!empty(SLB_SECTIONS[$section]['jabatan']) && $jabatan !== null) {
            $set[] = 'jabatan = ?';
            $args[] = $jabatan;
        }
        if ($foto !== null) {
            $set[] = 'foto = ?';
            $args[] = $foto;
        }
        $args[] = (int) $id;
        $up = $pdo->prepare("UPDATE {$table} SET " . implode(', ', $set) . " WHERE id = ? AND status = 'draft'");
        $up->execute($args);
        $pdo->commit();
        return (string) $row['foto'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Hapus item draf. Mengembalikan alamat foto lama (bisa kosong) bila ada, atau null bila item tidak ditemukan.
 */
function content_item_delete(string $section, string $id): ?string
{
    $table = section_table($section);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT foto FROM {$table} WHERE id = ? AND status = 'draft' FOR UPDATE");
        $st->execute([(int) $id]);
        $row = $st->fetch();
        if ($row === false) {
            $pdo->rollBack();
            return null;
        }
        $del = $pdo->prepare("DELETE FROM {$table} WHERE id = ? AND status = 'draft'");
        $del->execute([(int) $id]);
        $pdo->commit();
        return (string) $row['foto'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Publikasikan: salin seluruh draf menjadi 'published' dalam satu transaksi.
 * Mengembalikan daftar foto lama (versi terbit sebelumnya) yang mungkin tidak terpakai lagi.
 *
 * @return string[]
 */
function content_publish(): array
{
    $pdo = db();
    $oldFiles = [];
    $pdo->beginTransaction();
    try {
        // Pengaturan
        $pdo->exec("DELETE FROM pengaturan WHERE status = 'published'");
        $pdo->exec("INSERT INTO pengaturan (kunci, status, nilai) SELECT kunci, 'published', nilai FROM pengaturan WHERE status = 'draft'");

        // Daftar
        foreach (SLB_SECTIONS as $name => $conf) {
            $table = section_table($name);
            $st = $pdo->query("SELECT foto FROM {$table} WHERE status = 'published' AND foto <> ''");
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $f) {
                $oldFiles[] = (string) $f;
            }
            $pdo->exec("DELETE FROM {$table} WHERE status = 'published'");
            $cols = 'urutan, judul';
            if ($conf['desc']) {
                $cols .= ', deskripsi';
            }
            if (!empty($conf['jabatan'])) {
                $cols .= ', jabatan';
            }
            $cols .= ', foto';
            $pdo->exec("INSERT INTO {$table} (status, {$cols}) SELECT 'published', {$cols} FROM {$table} WHERE status = 'draft' ORDER BY urutan, id");
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return array_values(array_unique($oldFiles));
}

/* =====================================================================
 * File foto
 * ===================================================================== */

/** Alamat foto yang sah: dibuat oleh sistem ini, di dalam folder uploads/. */
function upload_path_valid(string $rel): bool
{
    return (bool) preg_match('#^uploads/[a-z0-9][a-z0-9._-]*\.(jpe?g|png|gif|webp)$#D', $rel);
}

/** Apakah foto ini masih dipakai oleh baris mana pun (draf maupun terbit)? */
function content_file_in_use(string $rel): bool
{
    $parts = [];
    foreach (SLB_SECTIONS as $name => $_) {
        $parts[] = 'SELECT 1 FROM ' . section_table($name) . ' WHERE foto = ?';
    }
    $st = db()->prepare(implode(' UNION ALL ', $parts) . ' LIMIT 1');
    $st->execute(array_fill(0, count($parts), $rel));
    return $st->fetchColumn() !== false;
}

/** Hapus file foto dari disk bila sudah tidak dipakai siapa pun. */
function content_release_file(string $rel): void
{
    if ($rel === '' || !upload_path_valid($rel) || content_file_in_use($rel)) {
        return;
    }
    $abs = SLB_ROOT . '/' . $rel;
    if (is_file($abs)) {
        @unlink($abs);
    }
}

/**
 * @param string[] $rels
 */
function content_release_files(array $rels): void
{
    foreach ($rels as $rel) {
        content_release_file((string) $rel);
    }
}

/**
 * Sapu file di uploads/ yang tidak dirujuk baris mana pun dan sudah lebih tua dari masa tenggang
 * (sisa unggahan yang gagal disimpan). File baru tidak disentuh agar tidak bertabrakan dengan unggahan berjalan.
 */
function content_sweep_uploads(int $graceSeconds = 900): void
{
    $dir = SLB_ROOT . '/uploads';
    if (!is_dir($dir)) {
        return;
    }
    $used = [];
    foreach (SLB_SECTIONS as $name => $_) {
        $st = db()->query('SELECT DISTINCT foto FROM ' . section_table($name) . " WHERE foto <> ''");
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $f) {
            $used[(string) $f] = true;
        }
    }
    $files = scandir($dir);
    if ($files === false) {
        return;
    }
    $limit = time() - $graceSeconds;
    foreach ($files as $name) {
        $rel = 'uploads/' . $name;
        if (!upload_path_valid($rel) || isset($used[$rel])) {
            continue;
        }
        $abs = $dir . '/' . $name;
        if (is_file($abs) && (int) filemtime($abs) < $limit) {
            @unlink($abs);
        }
    }
}

# Website SLB Kemala Bhayangkari — versi PHP + MySQL

Website SLB Kemala Bhayangkari yang sebelumnya statis (HTML + CSS + JavaScript, data di `localStorage`) kini menjadi **website dinamis** dengan **PHP Native** dan **MySQL**.

**Isi, tampilan, gambar, dan identitas website tidak diubah.** Yang berubah hanya teknologi dan sistem pengelolaannya: data kini tersimpan di database MySQL sehingga perubahan dari portal admin langsung terlihat oleh **semua pengunjung di semua perangkat**.

| Halaman publik | File |
| --- | --- |
| Beranda | `index.php` |
| Profil Sekolah | `profil-sekolah.php` (submenu dan detail di `profil-detail.php`) |
| Layanan Pendidikan | `layanan-pendidikan.php` |
| Fasilitas Sekolah | `fasilitas.php` (detail tiap ruang di `fasilitas-detail.php`) |
| Ekstrakurikuler | `profil-detail.php?bagian=ekstrakurikuler` (detail di `ekstrakurikuler-detail.php`) |
| Galeri | `galeri.php` (foto dan deskripsi tiap item di `galeri-detail.php`) |
| Kontak | `kontak.php` |
| Halaman 404 | `404.php` |

| Portal admin | File |
| --- | --- |
| Login (dan varian "akses ditolak") | `admin/login.php` |
| Pengaturan (sambutan, visi, misi, alamat, telepon, email) | `admin/pengaturan.php` |
| Kegiatan Beranda | `admin/kegiatan.php` |
| Ekstrakurikuler | `admin/ekstrakurikuler.php` |
| Layanan | `admin/layanan.php` |
| Fasilitas | `admin/fasilitas.php` |
| Galeri | `admin/galeri.php` |
| Guru | `admin/guru.php` |

Alamat lama yang berakhiran `.html` (mis. `profil-sekolah.html`) otomatis dialihkan ke versi `.php` oleh `.htaccess`.

---

## 1. Kebutuhan sistem

| Komponen | Keterangan |
| --- | --- |
| PHP | 7.4 atau lebih baru (diuji pada PHP 8.3) |
| Ekstensi PHP | `pdo_mysql` dan `mbstring` (wajib); `gd` (sangat disarankan — mengecilkan foto & membuang metadata); `fileinfo`; `exif` (opsional) |
| Database | MySQL 5.7+ atau MariaDB 10.3+ (diuji pada **MySQL 8.0** dan **MariaDB 10.11**) |
| Web server | Apache 2.4 dengan `mod_rewrite` dan `AllowOverride All` (bawaan XAMPP & Laragon) |
| Browser | Chrome / Edge / Firefox / Safari versi terbaru |

XAMPP dan Laragon sudah memenuhi semuanya tanpa pengaturan tambahan.

---

## 2. Instalasi dengan XAMPP (Windows)

1. Pasang XAMPP, buka **XAMPP Control Panel**, lalu **Start** untuk **Apache** dan **MySQL**.
2. Ekstrak file ZIP ini. Salin folder **`slb-kemala-bhayangkari`** ke dalam **`C:\xampp\htdocs\`**
   (hasilnya: `C:\xampp\htdocs\slb-kemala-bhayangkari\index.php`).
3. **Impor database** — ikuti bagian [4. Impor database lewat phpMyAdmin](#4-impor-database-lewat-phpmyadmin).
4. Buka website: **<http://localhost/slb-kemala-bhayangkari/>**
5. Buka portal admin: **<http://localhost/slb-kemala-bhayangkari/admin/login.php>**
   (di footer halaman publik juga ada tautan **Login Admin**).

> Pengaturan database bawaan (`config/config.php`) sudah cocok dengan XAMPP: host `127.0.0.1`, user `root`, **tanpa password**, database `slb_kemala_bhayangkari`. Bila MySQL Anda memakai password, **jangan** tulis di file itu; salin `config/config.local.example.php` menjadi `config/config.local.php` dan isi di sana (file ini tidak ikut ke Git).

## 3. Instalasi dengan Laragon (Windows)

1. Buka **Laragon**, klik **Start All**.
2. Salin folder **`slb-kemala-bhayangkari`** ke **`C:\laragon\www\`**.
3. **Impor database** — ikuti bagian [4](#4-impor-database-lewat-phpmyadmin). Bila phpMyAdmin belum ada di Laragon Anda: menu Laragon → **Tools → Quick add → phpMyAdmin**; atau pakai **HeidiSQL** bawaan Laragon (**File → Run SQL file…** lalu pilih `database/slb_kemala_bhayangkari.sql`).
4. Buka:
   - **<http://localhost/slb-kemala-bhayangkari/>**, atau
   - **<http://slb-kemala-bhayangkari.test/>** bila *Auto virtual hosts* Laragon aktif (bawaan).
5. Portal admin: tambahkan `admin/login.php` di belakang alamat tersebut.

> Laragon memakai MySQL dengan user `root` tanpa password — sama dengan pengaturan bawaan `config/config.php`.

---

## 4. Impor database lewat phpMyAdmin

File database: **`database/slb_kemala_bhayangkari.sql`**.

1. Buka **phpMyAdmin**: <http://localhost/phpmyadmin>
2. Pada menu atas klik tab **Impor** (*Import*).
   **Jangan memilih database apa pun terlebih dahulu** — file ini membuat sendiri database `slb_kemala_bhayangkari`.
3. Klik **Choose File / Pilih berkas**, lalu pilih `database/slb_kemala_bhayangkari.sql`.
4. Biarkan *Format* = **SQL**, lalu klik **Kirim** (*Import*) di bagian bawah.
5. Bila berhasil muncul pesan hijau *"Impor telah berhasil dilakukan"* dan di panel kiri muncul database **`slb_kemala_bhayangkari`** berisi **9 tabel**:

   | Tabel | Isi |
   | --- | --- |
   | `admin_users` | akun admin (password disimpan sebagai hash bcrypt) |
   | `login_throttle` | pembatas percobaan login |
   | `pengaturan` | sambutan, visi, misi, alamat, telepon, email |
   | `kegiatan` | kartu kegiatan di Beranda |
   | `layanan` | layanan pendidikan |
   | `fasilitas` | fasilitas sekolah |
   | `ekstrakurikuler` | nama, deskripsi, foto, dan status publikasi kegiatan ekstrakurikuler |
   | `galeri` | foto, deskripsi, dan status publikasi dokumentasi sekolah |
   | `guru` | nama, foto, dan status publikasi profil guru |

**Lewat baris perintah (alternatif):** `mysql -u root < database/slb_kemala_bhayangkari.sql`

> ⚠️ **Mengimpor ulang akan MENGHAPUS semua perubahan** dan mengembalikan isi website ke data awal (sama dengan website asli). Gunakan itu bila memang ingin mengulang dari awal; jangan lakukan di website yang sudah dipakai.
>
> **Hosting tanpa izin `CREATE DATABASE`:** buat database lewat panel hosting, pilih database itu di phpMyAdmin, hapus dua baris `CREATE DATABASE …` dan `USE …` di bagian atas file `.sql`, lalu impor. Sesuaikan `config/config.local.php`.

> **Website yang sudah terpasang:** jangan impor ulang file SQL utama karena akan menghapus data. Jalankan migrasi `database/migrations/20261216_add_guru.sql`, `database/migrations/20261221_add_ekstrakurikuler.sql`, dan `database/migrations/20261221_add_galeri_deskripsi.sql` pada database yang sedang dipakai.

---

## 5. Membuat akun admin

Tidak ada akun atau password bawaan. Setelah database diimpor, buat akun admin dari **folder proyek**:

```bash
# XAMPP (Windows)
C:\xampp\php\php.exe tools\ganti-password.php admin --buat

# Laragon / Linux / macOS
php tools/ganti-password.php admin --buat
```

Alat akan menanyakan password (minimal 8 karakter). Pakai password yang kuat dan jangan menyimpannya di repository.

### Mengganti password / menambah akun

Portal admin tidak diberi halaman baru agar desainnya tetap sama. Gunakan alat baris perintah `tools/ganti-password.php`. Jalankan dari **folder proyek**:

```bash
# XAMPP (Windows) — buka Command Prompt di folder proyek:
C:\xampp\php\php.exe tools\ganti-password.php admin

# Laragon / Linux / macOS:
php tools/ganti-password.php admin
```

Alat akan menanyakan password baru (minimal 8 karakter). Password juga bisa langsung ditulis di perintah: `php tools/ganti-password.php admin PasswordBaru#2026`.

Menambah akun admin lain: `php tools/ganti-password.php editor2 PasswordBaru#2026 --buat`.

Password selalu disimpan dengan `password_hash()` (bcrypt) dan diperiksa dengan `password_verify()` — tidak pernah sebagai teks biasa.

---

## 6. Memakai portal admin

- Setiap perubahan tersimpan otomatis sebagai **draf** di database. Muncul bilah **"Simpan & publikasikan"**; setelah ditekan, perubahan **langsung tampil bagi semua pengunjung** di perangkat mana pun. Draf yang belum dipublikasikan tidak terlihat pengunjung.
- **Statistik:** tab **Statistik** menampilkan jumlah guru (otomatis dihitung dari profil guru yang sudah dipublikasikan) dan mengatur jumlah murid SD, SMP, SMA, serta kegiatan ekstrakurikuler. Gunakan tombol − / + atau ketik angka (0–99.999); semua kategori selalu tampil di Beranda, dan nilai yang belum diisi ditampilkan sebagai 0. Jumlah murid lama yang masih berupa total perlu diisi ulang per jenjang; sistem tidak membagi total secara otomatis.
- **Guru:** tambah nama dan foto melalui tab **Guru**. Data masuk ke draf; setelah dipublikasikan, jumlah guru di Beranda mengikuti jumlah profil terbit. Klik kartu **Guru** untuk melihat foto dan nama dalam modal.
- **Galeri:** tambahkan judul, foto, dan deskripsi lewat tab **Galeri**. Setiap foto di halaman Galeri membuka halaman detail tersendiri.
- Daftar (Kegiatan, Layanan, Fasilitas, Ekstrakurikuler, Galeri, Guru): **tambah**, **Edit**, dan **Hapus** (klik dua kali: klik pertama meminta konfirmasi). Judul/nama wajib diisi; galeri dan fasilitas mendukung deskripsi; foto bersifat opsional dan bisa diganti atau dihapus.
- **Foto:** dikecilkan otomatis oleh browser (sisi terpanjang 1000 px, JPEG) lalu diperiksa ulang dan disimpan oleh server di folder `uploads/`. Metadata foto (lokasi GPS, tipe kamera) dibuang. Foto yang sudah tidak dipakai dihapus otomatis.
- **Login:** pilihan **Ingat saya** (14 hari); tanpa itu sesi berlaku sampai browser ditutup (paling lama 8 jam). **5 kali salah → dikunci 30 detik** (per alamat IP).
- **Visi, Misi, nomor telepon, dan email masih kosong** (tampil sebagai teks pengganti seperti "(Masukkan rumusan visi resmi sekolah di bagian ini.)") karena memang begitu pada website asli. Isi lewat **Pengaturan** dengan data resmi sekolah, lalu publikasikan.
- Batas panjang: judul 120 karakter, deskripsi 400, sambutan 1200, visi 800, misi 1200, alamat 200, telepon 40, email 120. Misi ditulis satu poin per baris (penanda `-`, `*`, atau angka `1.` boleh dipakai; akan dirapikan otomatis).

---

## 7. Pengaturan (`config/config.php`)

| Pengaturan | Fungsi |
| --- | --- |
| `db.host`, `db.port`, `db.name`, `db.user`, `db.pass` | koneksi MySQL (bawaan XAMPP/Laragon) |
| `debug` | `true` menampilkan galat rinci di layar — **hanya untuk pengembangan**. Bawaan `false`; galat dicatat di `storage/logs/php-error.log` |
| `timezone` | zona waktu (bawaan `Asia/Jakarta`) |
| `admin.session_hours`, `admin.remember_days`, `admin.max_fails`, `admin.lock_seconds` | masa login, "Ingat saya", batas gagal login, lama dikunci |
| `upload.max_bytes`, `upload.max_side`, `upload.jpeg_quality` | batas ukuran file, sisi terpanjang foto, kualitas JPEG |
| `map_embed_url` | tempel URL *embed* Google Maps (`https://www.google.com/maps/embed?pb=...`; di Google Maps pilih **Bagikan → Sematkan peta**) atau URL pencarian berakhiran `&output=embed` (mis. `https://www.google.com/maps?q=Nama%20Tempat&output=embed`). Kosong = tampil kotak "Area Google Maps" seperti desain |
| `photos.profil`, `photos.layanan`, `photos.fasilitasLain` | foto untuk tiga kartu gambar tetap (mis. `'assets/img/gedung.jpg'`). Kosong = ilustrasi bawaan |

`map_embed_url` dan `photos.*` memang diatur lewat file ini sejak website statis asli (`config.js`) dan tidak punya kolom di portal admin.

---

## 8. Struktur proyek

```
slb-kemala-bhayangkari/
├── index.php, profil-sekolah.php, profil-detail.php,
│   layanan-pendidikan.php, fasilitas.php, fasilitas-detail.php,
│   ekstrakurikuler-detail.php, galeri.php, galeri-detail.php, kontak.php, 404.php  halaman publik
├── favicon.svg, robots.txt, .htaccess
├── admin/
│   ├── index.php (pengalih), login.php, logout.php
│   ├── pengaturan.php, statistik.php, kegiatan.php, layanan.php, fasilitas.php, ekstrakurikuler.php, galeri.php, guru.php
│   └── api/            settings.php, statistik.php, item.php, publish.php   (endpoint JSON portal admin)
├── includes/           kode PHP bersama (tidak bisa dibuka dari browser)
│   ├── bootstrap.php   pemuatan awal, penanganan galat, header keamanan
│   ├── db.php          koneksi PDO terpusat
│   ├── auth.php        sesi, login, CSRF, pembatas percobaan
│   ├── content.php     akses data: draf/terbit, CRUD, publikasi
│   ├── templates.php   markup kartu & teks (padanan PHP dari templates.js)
│   ├── upload.php      validasi & pemrosesan foto
│   ├── layout.php      kerangka halaman (head, navigasi, footer)
│   └── admin.php, api.php, helpers.php, layout/sprite.php
├── config/config.php   pengaturan
├── database/           slb_kemala_bhayangkari.sql + migrations/
├── assets/
│   ├── css/            base, layout, components, content, teachers, gallery, effects, responsive, admin-*
│   ├── fonts/          Poppins 400 & 700 + lisensi OFL     (tidak diubah)
│   ├── img/            ilustrasi SVG                       (tidak diubah)
│   └── js/             site.js, login.js, admin.js, templates.js
├── uploads/            foto yang diunggah admin
├── storage/            sessions/ (sesi login), logs/ (log galat)
└── tools/              ganti-password.php, router.php
```

Teks halaman yang bersifat tetap (judul, paragraf, menu, dsb.) berada di berkas `.php` halaman itu, sama seperti sebelumnya di berkas `.html`. Teks yang dikelola portal admin ditandai atribut `data-slb` / `data-slb-setting` dan berasal dari database.

Berkas JavaScript lama `config.js`, `defaults.js`, `store.js`, dan `auth.js` sudah tidak diperlukan karena fungsinya dipindah ke PHP + MySQL (data awal ada di file `.sql`, login di `includes/auth.php`).

---

## 9. Cara kerja data (draf → terbit)

Setiap konten disimpan dua kali di database, dibedakan oleh kolom **`status`**:

- `draft` — yang sedang diedit di portal admin;
- `published` — yang dilihat pengunjung.

Tombol **Simpan & publikasikan** menyalin seluruh draf menjadi `published` dalam satu transaksi (semua berhasil atau tidak sama sekali). Halaman publik hanya membaca `published`.

Kolom `foto` berisi alamat file (mis. `uploads/galeri-20261125-101500-ab12cd34ef56.jpg`); kosong berarti memakai ilustrasi bawaan. Nama file dibuat server secara acak — nama dari pengguna tidak pernah dipakai.

**Mengembalikan semua isi ke data awal:** impor ulang `database/slb_kemala_bhayangkari.sql` (lihat peringatan di bagian 4) dan kosongkan isi folder `uploads/` (kecuali `.htaccess` dan `index.html`).

---

## 10. Keamanan

Yang sudah diterapkan:

- **SQL Injection:** semua query memakai *prepared statements* asli PDO (emulasi dimatikan); nama tabel hanya dari daftar putih.
- **XSS:** seluruh keluaran di-*escape*; data awal portal ditanam sebagai JSON yang aman-HTML; **Content-Security-Policy** dengan *nonce* (tanpa `unsafe-eval`).
- **CSRF:** setiap permintaan yang mengubah data wajib membawa token per-sesi; tautan logout juga bertoken.
- **Autentikasi:** `password_hash()`/`password_verify()` (bcrypt cost 12); sesi PHP dengan cookie `HttpOnly` + `SameSite=Lax`, ID sesi diganti saat login (anti *session fixation*), folder sesi khusus proyek, pembatas percobaan login di sisi server, peran akun diperiksa ulang pada setiap permintaan.
- **Akses:** semua halaman dan endpoint admin menolak pengguna yang belum login; tujuan setelah login hanya halaman portal yang dikenal (anti *open redirect*).
- **Unggah file:** diperiksa berlapis (kode galat PHP, ukuran, isi gambar sungguhan, dimensi) lalu **di-encode ulang** oleh GD menjadi JPEG baru (kode tersembunyi & metadata terbuang), nama file acak, SVG ditolak, dan folder `uploads/` tidak boleh menjalankan skrip.
- **Folder internal** (`includes`, `config`, `database`, `storage`, `tools`) ditutup oleh `.htaccess`; `.sql`, `.md`, `.log` dan berkas tersembunyi tidak bisa diunduh.

**Sebelum dipasang di internet:**

1. Pastikan akun admin memakai password yang kuat (bagian 5).
2. Pakai **HTTPS** (cookie sesi otomatis ditandai `Secure` saat HTTPS).
3. Pastikan `debug` = `false` di `config/config.php`.
4. Setelah database diimpor, hapus `database/slb_kemala_bhayangkari.sql` dan `README.md` dari server (atau simpan di luar folder web).
5. Pembatas percobaan login memakai alamat IP pengunjung (`REMOTE_ADDR`). Bila situs berada di belakang proxy/CDN, atur server agar `REMOTE_ADDR` berisi IP asli pengunjung — jika tidak, semua pengunjung dianggap satu IP.
6. Pastikan `.htaccess` aktif (`AllowOverride All`). **Bila memakai Nginx**, `.htaccess` diabaikan — tambahkan aturan setara (tolak akses ke `includes/`, `config/`, `database/`, `storage/`, `tools/`, berkas tersembunyi; larang eksekusi PHP di `uploads/`; arahkan 404 ke `404.php`).
7. Atur izin tulis hanya untuk `uploads/` dan `storage/` (Linux: pemilik = pengguna web server, mode `755`/`775`).

---

## 11. Memasang di hosting (cPanel / VPS)

1. Unggah seluruh isi folder `slb-kemala-bhayangkari` ke `public_html` (atau subfolder).
2. Buat database + user MySQL di panel hosting, lalu impor file `.sql` (lihat catatan hosting di bagian 4).
3. Salin `config/config.local.example.php` menjadi `config/config.local.php`, lalu isi `db.host` (sering `localhost`), `db.name`, `db.user`, `db.pass`.
4. Pilih PHP 7.4+ (atau 8.x) di panel hosting dan pastikan ekstensi pada bagian 1 aktif.
5. Pastikan folder `uploads/` dan `storage/` (termasuk `storage/sessions/` dan `storage/logs/`) dapat ditulis.
6. Buat akun admin (bagian 5; tanpa akses terminal, jalankan di komputer sendiri lalu salin baris tabel `admin_users`), kemudian buka alamat situs dan login.

---

## 12. Pemecahan masalah

| Gejala | Penyebab & solusi |
| --- | --- |
| Halaman menampilkan **"Database belum dapat diakses."** | MySQL belum aktif (Start di XAMPP/Laragon), database belum diimpor, atau kredensial di `config/config.php` salah. Rincian ada di `storage/logs/php-error.log`; sementara waktu `debug` boleh diubah ke `true`. |
| Layar putih / error 500 | Versi PHP terlalu lama atau ekstensi `pdo_mysql`/`mbstring` belum aktif (buka `php.ini`, hapus tanda `;` di depan `extension=...`, restart Apache). Lihat `storage/logs/php-error.log`. |
| Semua halaman selain beranda "404" | `mod_rewrite`/`AllowOverride All` belum aktif, atau nama folder proyek berubah setelah disalin. |
| Tidak bisa login padahal password benar | Mungkin masih terkunci 30 detik setelah 5 kali salah; pastikan folder `storage/sessions/` dapat ditulis dan cookie diizinkan di browser. |
| Foto gagal diunggah | Ekstensi `gd` belum aktif, folder `uploads/` tidak dapat ditulis, atau `upload_max_filesize` / `post_max_size` di `php.ini` terlalu kecil (foto dikecilkan lebih dulu, jadi biasanya cukup 2 MB). |
| Perubahan dari admin belum tampil | Tekan **Simpan & publikasikan** — perubahan yang belum dipublikasikan hanya berupa draf. |
| XAMPP: Apache tidak mau start | Port 80/443 dipakai aplikasi lain (mis. Skype, IIS); ganti port di XAMPP atau matikan aplikasi tersebut. |
| Ingin mencoba tanpa Apache | Dari folder proyek: `php -S localhost:8000 tools/router.php`, lalu buka <http://localhost:8000/>. |

---

## 13. Perbandingan dengan website statis asli

**Dipertahankan:** identitas, konten sekolah, gambar, dan pola visual yang sudah ada.

**Berubah (dibutuhkan agar sistem dinamis berjalan):**

- Halaman `.html` menjadi `.php`; tautan internal ikut berubah ke `.php` (alamat `.html` lama dialihkan otomatis).
- Data konten pindah dari `localStorage` ke MySQL; login pindah dari browser ke sesi PHP.
- Beberapa tambahan markup yang tidak terlihat: token CSRF, `nonce` CSP, dan parameter versi pada URL CSS/JS (`?v=…`).
- CSS dipisah menjadi stylesheet modular berdasarkan komponen/halaman.
- Data guru kini dikelola di portal admin; kartu jumlah guru dihitung dari profil terbit dan membuka modal foto/nama.

Hasil pengujian dan batasannya dijelaskan di bagian berikut.

---

## 14. Pengujian

Seluruh pengujian di bawah dijalankan otomatis pada versi sebelum repository ini disiapkan (saat itu masih ada akun admin bawaan).

**Lingkungan uji:** Linux · PHP 8.3 · **MariaDB 10.11** dan **MySQL 8.0.46** · **Apache 2.4** (mod_php, proyek di subfolder seperti `htdocs`) dan server bawaan PHP · Chromium (Playwright).

**1. Isi website tidak berubah**

- HTML ketujuh halaman publik yang kini dihasilkan PHP dari data MySQL **identik karakter demi karakter** dengan HTML website asli. Satu-satunya selisih adalah yang disengaja: tautan `.html` → `.php`, daftar skrip, `nonce` CSP, dan parameter versi aset.
- Data awal database dihasilkan otomatis dari `defaults.js` asli (bukan diketik ulang).
- 503 kasus acak (6.539 keluaran: karakter khusus, spasi Unicode, penanda misi, URL foto berbahaya, dst.) dijalankan lewat `templates.js` **asli** dan lewat `templates.php`: **semuanya identik**. Uji mutasi memastikan uji ini memang peka terhadap perbedaan sekecil apa pun.
- 24 berkas aset (CSS, font, gambar, favicon, robots.txt) identik menurut checksum.
- Peta dan tiga foto tetap dari `config.php` menghasilkan DOM yang sama dengan hasil `config.js` + `site.js` asli.

**2. Tampilan tidak berubah**

- 8 halaman × 4 lebar layar (390, 768, 1024, 1440 px): **0 elemen** berbeda posisi/ukuran, **0 gambar** berbeda, dan gaya terhitung seluruh elemen sama. Tangkapan layar **tanpa JavaScript identik piksel demi piksel (32/32)**. Dengan JavaScript 29 dari 32 identik piksel; sisanya hanya berbeda pada tepi 1 piksel (antialiasing) ilustrasi SVG, yang juga terjadi antar-pemuatan website asli itu sendiri.
- Portal admin (5 halaman × 4 lebar): **20/20 identik piksel**, struktur DOM 26/26 sama.
- Menu hamburger, Escape, klik di luar menu, efek scroll, animasi muncul-saat-scroll, dan tahun di footer berperilaku sama dengan website asli.

**3. Fungsi dan keamanan** — 315 pemeriksaan otomatis end-to-end, **lulus di tiga lingkungan** (server bawaan PHP + MariaDB, Apache subfolder + MariaDB, server bawaan PHP + MySQL 8.0), ditambah 75 pemeriksaan khusus Apache:

- Akses: halaman & endpoint admin menolak pengguna tanpa login; login, kunci 5× salah (kedaluwarsa dicoba sungguhan), "Ingat saya", `?next`, login tanpa JavaScript, logout (dari portal dan dari halaman publik), cookie lama tidak berlaku lagi.
- Konten: Pengaturan (validasi telepon/email), Kegiatan, Layanan, Fasilitas, Ekstrakurikuler, Galeri — tambah, ubah, hapus dua langkah, unggah/ganti/hapus foto, draf → publikasi, dibaca pengunjung lain tanpa cookie, data tetap ada setelah browser ditutup, tidak ada file foto yatim.
- Keamanan (130 pemeriksaan): SQL Injection, XSS tersimpan (di situs publik **dan** portal admin, termasuk injeksi lewat data JSON halaman), CSRF, *session fixation*, 8 jenis berkas unggahan berbahaya (PHP, SVG, bom dimensi, GIF/JPEG berisi kode PHP, dsb.), IDOR, batas panjang, header keamanan/CSP, dan akses langsung ke folder internal. Apache: alihan `.html`, halaman 404 pada URL bertingkat, `.htaccess`, dan larangan eksekusi skrip di `uploads/`.
- Log galat PHP dan konsol browser bersih (tanpa warning, notice, galat JavaScript, maupun pelanggaran CSP).

**Batasan yang perlu diketahui:** pengujian dilakukan di Linux dengan Chromium. **Belum diuji** pada Windows (XAMPP/Laragon sungguhan), Firefox, Safari, perangkat seluler fisik, Nginx, maupun versi PHP selain 8.3. Kode hanya memakai fitur PHP sejak 7.3 sehingga seharusnya berjalan di versi lain, tetapi itu belum dibuktikan. Bila menemukan masalah di lingkungan Anda, lihat bagian 12 dan `storage/logs/php-error.log`.

---

## 15. Catatan tentang desain, dan lisensi

- Desain berasal dari file Figma sekolah: 13 frame (6 halaman publik, login + varian ditolak, 5 halaman portal). Jarak antar-bagian disesuaikan agar konsisten di semua halaman (bar navigasi seragam 64 px).
- Ilustrasi (anak-anak, gedung, matahari, bukit) berupa SVG hasil ekstraksi dari desain; bentuk bukit dan matahari digambar dengan CSS agar pas di setiap ukuran kartu.
- Tampilan responsif: ponsel (≈390 px), tablet (≈768 px), laptop (≥1024 px). Menu hamburger muncul di bawah 980 px.
- Aksesibilitas: tautan "Lewati ke konten", label form, `aria-current`, fokus terlihat, pesan galat terhubung ke kolomnya, dan dukungan `prefers-reduced-motion`.
- Font **Poppins**: SIL Open Font License 1.1 (`assets/fonts/LICENSE-Poppins-OFL.txt`).
- Ilustrasi dan identitas visual berasal dari file desain sekolah yang diberikan.

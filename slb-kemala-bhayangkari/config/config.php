<?php
/**
 * SLB Kemala Bhayangkari — konfigurasi website.
 *
 * Nilai bawaan sudah cocok untuk XAMPP dan Laragon di komputer sendiri
 * (MySQL: user "root", tanpa password). Untuk hosting, ubah bagian 'db'.
 *
 * File ini berisi kode PHP (bukan teks biasa) dan dilindungi .htaccess,
 * jadi tidak akan terbaca dari browser.
 */
return [
    'site_name' => 'SLB Kemala Bhayangkari',

    /* ---------- Koneksi database MySQL / MariaDB ---------- */
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'slb_kemala_bhayangkari',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    /*
     * true  = tampilkan pesan galat rinci di layar (HANYA untuk pengembangan).
     * false = pengunjung hanya melihat pesan umum; galat dicatat di storage/logs/php-error.log.
     */
    'debug' => false,

    'timezone' => 'Asia/Jakarta',

    /* ---------- Login admin ---------- */
    'admin' => [
        // Tanpa "Ingat saya": login berlaku paling lama session_hours jam (dan berakhir saat browser ditutup).
        // Dengan "Ingat saya": login berlaku remember_days hari.
        'session_hours' => 8,
        'remember_days' => 14,
        // Berapa kali salah password sebelum dikunci, dan lama kuncinya (detik).
        'max_fails'     => 5,
        'lock_seconds'  => 30,
    ],

    /* ---------- Unggah foto ---------- */
    'upload' => [
        'max_bytes'    => 5 * 1024 * 1024, // batas file yang diterima server (foto dikecilkan dulu oleh browser)
        'max_side'     => 1000,            // sisi terpanjang foto setelah dikecilkan (px)
        'jpeg_quality' => 80,
    ],

    /* ---------- Pengaturan lain (sama seperti config.js pada website statis asli) ---------- */

    // Peta Google Maps: tempel URL "Sematkan peta" (https://www.google.com/maps/embed?pb=...)
    // atau URL pencarian dengan &output=embed (https://www.google.com/maps?q=Nama%20Tempat&output=embed).
    // Kosong = tampil kotak "Area Google Maps" seperti pada desain.
    'map_embed_url' => 'https://www.google.com/maps?q=SLB%20Kemala%20Bhayangkari%20Lintau%20Tanah%20Datar&output=embed',

    // Foto untuk tiga kartu gambar tetap. Isi dengan alamat file relatif (mis. 'assets/img/gedung.jpg') atau kosongkan.
    'photos' => [
        'profil'        => '', // Profil Sekolah → "Foto gedung / kepala sekolah"
        'layanan'       => '', // Layanan Pendidikan → "Foto proses pembelajaran"
        'fasilitasLain' => '', // Fasilitas → "Foto fasilitas lainnya"
    ],
];

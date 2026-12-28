<?php
/**
 * Salin file ini menjadi config.local.php, lalu isi dengan data hosting Anda.
 * config.local.php diabaikan Git, jadi password tidak ikut ter-upload.
 */
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'nama_database',
        'user' => 'user_database',
        'pass' => 'password_database',
    ],
];

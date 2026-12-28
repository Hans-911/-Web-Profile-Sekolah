<?php
/**
 * Logout admin.
 *
 * Dipanggil dari tautan "Logout Admin" (GET dengan token CSRF di alamatnya) maupun dari JavaScript (POST).
 * Token wajib valid — tanpa token, permintaan dari situs lain tidak bisa memaksa admin keluar.
 * Setelah keluar: dari halaman publik kembali ke halaman itu; dari portal ke halaman login.
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

auth_session_start();

$token = $_POST['csrf'] ?? $_GET['csrf'] ?? null;
$valid = csrf_valid(is_string($token) ? $token : null);
if ($valid) {
    auth_logout();
}

if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
    json_out(['ok' => $valid], $valid ? 200 : 403);
}

$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
if ($valid && in_array($next, SLB_PUBLIC_PAGES, true)) {
    redirect('../' . $next);
}
redirect('login.php');

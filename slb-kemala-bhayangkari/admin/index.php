<?php
/**
 * Alamat /admin/ → arahkan ke portal (halaman Pengaturan). Bila belum login, portal meneruskan ke halaman login.
 */
declare(strict_types=1);

header('Location: pengaturan.php', true, 302);
exit;

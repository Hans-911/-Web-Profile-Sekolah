<?php
/**
 * Router untuk server bawaan PHP — meniru aturan .htaccess agar bisa dicoba tanpa Apache.
 *
 *   cd slb-kemala-bhayangkari
 *   php -S localhost:8000 tools/router.php
 *
 * (Di XAMPP / Laragon file ini tidak diperlukan; Apache memakai .htaccess.)
 */
$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));

// Normalkan path seperti Apache: buang "." dan ".." serta garis miring ganda (cegah /uploads/../config/...).
$segments = [];
foreach (explode('/', str_replace('\\', '/', $path)) as $seg) {
    if ($seg === '' || $seg === '.') {
        continue;
    }
    if ($seg === '..') {
        array_pop($segments);
        continue;
    }
    $segments[] = $seg;
}
$path = '/' . implode('/', $segments) . ((substr($path, -1) === '/' && $segments !== []) ? '/' : '');

if (strpos($path, "\0") !== false) {
    http_response_code(400);
    return true;
}

// 1. Folder & file internal tidak boleh dibuka dari browser.
if (preg_match('#^/(includes|config|database|storage|tools)(/|$)#', $path)
    || preg_match('#(^|/)\.[^/]#', $path)
    || preg_match('#\.(sql|log|md)$#i', $path)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    return true;
}

// 2. Alamat lama (*.html) → versi PHP.
if (preg_match('#^/(index|profil-sekolah|layanan-pendidikan|fasilitas|galeri|kontak|404)\.html$#', $path, $m)) {
    header('Location: /' . $m[1] . '.php', true, 301);
    return true;
}
if (preg_match('#^/admin/(login|index|pengaturan|kegiatan|layanan|fasilitas|galeri)\.html$#', $path, $m)) {
    header('Location: /admin/' . $m[1] . '.php', true, 301);
    return true;
}

// 3. Beranda & folder admin.
if ($path === '/' || $path === '') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
    require $root . '/index.php';
    return true;
}
if ($path === '/admin' || $path === '/admin/') {
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $root . '/admin/index.php';
    require $root . '/admin/index.php';
    return true;
}

// 4. File sungguhan: berkas skrip di uploads/ tidak dijalankan; selain itu biarkan server bawaan melayani.
$file = $root . $path;
if (is_file($file)) {
    if (preg_match('#^/uploads/#', $path) && preg_match('#\.(php|phtml|phar)$#i', $path)) {
        http_response_code(403);
        return true;
    }
    return false;
}

// 5. Selain itu: halaman 404 situs.
$_SERVER['SCRIPT_NAME'] = '/404.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/404.php';
require $root . '/404.php';
return true;

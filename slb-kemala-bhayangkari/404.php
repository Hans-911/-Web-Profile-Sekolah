<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

http_response_code(404);

layout_open([
    'kind'        => 'notfound',
    'nav'         => '',
    'file'        => '',
    'title'       => 'Halaman tidak ditemukan — SLB Kemala Bhayangkari',
    'description' => 'Halaman yang Anda cari tidak ditemukan.',
    'body_class'  => 'page-404',
    'data_page'   => '',
]);
?>
<main id="konten">
  <div class="main">
    <section class="container notfound">
      <p class="notfound__code" aria-hidden="true">404</p>
      <h1>Halaman tidak ditemukan</h1>
      <p>Maaf, halaman yang Anda cari tidak tersedia atau sudah dipindahkan. Silakan kembali ke beranda.</p>
      <a class="btn btn--primary btn--lg" href="<?= esc(layout_ctx()['base']) ?>index.php">Kembali ke Beranda</a>
    </section>
  </div>
</main>
<?php layout_close();

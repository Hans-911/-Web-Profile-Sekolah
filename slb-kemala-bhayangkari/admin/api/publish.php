<?php
/**
 * POST admin/api/publish.php — "Simpan & publikasikan": salin seluruh DRAF menjadi versi TERBIT.
 * Setelah ini perubahan langsung dilihat semua pengunjung (di perangkat mana pun).
 */
declare(strict_types=1);

define('SLB_API', true);
require __DIR__ . '/../../includes/bootstrap.php';
require SLB_ROOT . '/includes/api.php';

api_start();

$oldFiles = content_publish();
content_release_files($oldFiles); // foto versi lama yang kini tak terpakai
content_sweep_uploads();

api_ok(['dirty' => content_is_dirty()]);

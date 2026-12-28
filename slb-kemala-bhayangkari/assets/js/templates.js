/*!
 * SLB Kemala Bhayangkari — pembantu markup untuk portal admin.
 * Halaman untuk pengunjung dirender oleh PHP (includes/templates.php) dengan aturan yang sama;
 * file ini hanya dipakai portal admin untuk menggambar baris daftar tanpa memuat ulang halaman.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory();
  else root.SLBTemplates = factory();
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  // Urutan warna kartu (mengikuti desain).
  var CARD_TONES = [
    { tone: 'sky', icon: 'book' },
    { tone: 'mint', icon: 'leaf' },
    { tone: 'butter', icon: 'home' },
    { tone: 'lilac', icon: 'star' }
  ];

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  // Hanya izinkan data-URI gambar, path relatif, atau URL http(s).
  function safeSrc(src) {
    src = String(src || '').trim();
    if (!src) return '';
    if (/^data:image\/(png|jpe?g|webp|gif|avif);base64,[a-z0-9+/=]+$/i.test(src)) return src;
    if (/^(https?:)?\/\//i.test(src) || /^[\w./-][\w./%-]*$/.test(src)) return esc(src);
    return '';
  }

  function icon(name, cls) {
    return '<svg class="' + (cls || 'ico') + '" aria-hidden="true" focusable="false"><use href="#i-' + name + '"/></svg>';
  }

  return {
    CARD_TONES: CARD_TONES,
    esc: esc,
    safeSrc: safeSrc,
    icon: icon
  };
});

/*!
 * SLB Kemala Bhayangkari — perilaku umum situs (publik & admin):
 * navigasi dan animasi muncul saat di-scroll.
 *
 * Isi halaman (kegiatan, layanan, fasilitas, galeri, profil, kontak) dirender oleh PHP dari database
 * MySQL, sehingga tidak ada lagi pemuatan data di browser dan semua pengunjung melihat isi yang sama.
 */
(function (root) {
  'use strict';

  var doc = root.document;
  var reduceMotion = !!(root.matchMedia && root.matchMedia('(prefers-reduced-motion: reduce)').matches);

  function $all(sel, ctx) {
    return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel));
  }

  /* ---------- Navigasi ---------- */
  function initNav() {
    var nav = doc.getElementById('nav');
    if (!nav) return;
    var btn = nav.querySelector('.nav__toggle');
    var submenuItems = $all('.nav__item--has-submenu', nav);

    function setSubmenu(item, open, returnFocus) {
      if (!item) return;
      var submenuBtn = item.querySelector('.nav__submenu-toggle');
      var submenuLink = item.querySelector('.nav__link--submenu');
      var label = submenuLink ? submenuLink.textContent.trim() : 'navigasi';
      item.classList.toggle('is-submenu-open', open);
      if (submenuBtn) {
        submenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        submenuBtn.setAttribute('aria-label', (open ? 'Tutup submenu ' : 'Buka submenu ') + label);
      }
      if (submenuLink) submenuLink.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open && returnFocus && submenuLink) submenuLink.focus();
    }

    function closeSubmenus(except) {
      submenuItems.forEach(function (item) {
        if (item !== except) setSubmenu(item, false, false);
      });
    }

    function setOpen(open, returnFocus) {
      nav.classList.toggle('is-open', open);
      if (!open) closeSubmenus();
      if (btn) {
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        if (!open && returnFocus) btn.focus();
      }
    }

    if (btn) {
      btn.addEventListener('click', function () {
        setOpen(!nav.classList.contains('is-open'));
      });
    }
    submenuItems.forEach(function (submenuItem) {
      var submenuBtn = submenuItem.querySelector('.nav__submenu-toggle');
      var submenuLink = submenuItem.querySelector('.nav__link--submenu');
      function toggleSubmenu(e) {
        if (e) e.preventDefault();
        var open = !submenuItem.classList.contains('is-submenu-open');
        closeSubmenus(submenuItem);
        setSubmenu(submenuItem, open, false);
      }
      if (submenuBtn) {
        submenuBtn.addEventListener('click', toggleSubmenu);
      }
      if (submenuLink && submenuLink.getAttribute('data-nav-submenu') !== 'galeri') {
        submenuLink.addEventListener('click', toggleSubmenu);
      }
      submenuItem.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' && !submenuItem.classList.contains('is-submenu-open')) {
          setSubmenu(submenuItem, true, false);
          var firstLink = submenuItem.querySelector('.nav__submenu-link');
          if (firstLink) firstLink.focus();
        }
      });
    });
    nav.addEventListener('click', function (e) {
      var link = e.target.closest && e.target.closest('.nav__submenu-link');
      if (link && nav.classList.contains('is-open')) setOpen(false);
    });
    doc.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      var openItem = submenuItems.filter(function (item) {
        return item.classList.contains('is-submenu-open');
      })[0];
      if (openItem) {
        setSubmenu(openItem, false, true);
      } else if (nav.classList.contains('is-open')) {
        setOpen(false, true);
      }
    });
    doc.addEventListener('click', function (e) {
      if (!nav.contains(e.target)) {
        closeSubmenus();
        if (nav.classList.contains('is-open')) setOpen(false);
      }
    });
    root.addEventListener('resize', function () {
      if (root.innerWidth > 980 && nav.classList.contains('is-open')) setOpen(false);
    });

    function onScroll() {
      nav.classList.toggle('is-stuck', (root.pageYOffset || doc.documentElement.scrollTop) > 8);
    }
    onScroll();
    root.addEventListener('scroll', onScroll, { passive: true });

    function updateSubmenuCurrent() {
      $all('.nav__submenu-link', nav).forEach(function (link) {
        if (link.pathname === root.location.pathname && link.hash && doc.body.getAttribute('data-page') === 'galeri') {
          if (link.hash === root.location.hash && root.location.hash) link.setAttribute('aria-current', 'location');
          else link.removeAttribute('aria-current');
        }
      });
    }
    updateSubmenuCurrent();
    root.addEventListener('hashchange', updateSubmenuCurrent);
  }

  /* ---------- Animasi muncul saat di-scroll ---------- */
  var revealObserver = null;
  var revealMutationObserver = null;
  var revealTargetSelector = [
    'main .hero__inner',
    'main .hero__copy',
    'main .hero__art',
    'main .section-head',
    'main .grid > *',
    'main .feature',
    'main .notice',
    'main .map-panel',
    'main .tabs',
    'main .bar',
    'main .panel',
    'main .field',
    'main .form-row',
    'main .form-actions',
    'main .stepper',
    'main .rows > *',
    'main .stat-edit > *',
    'main .login-card',
    'main .notfound',
    '.footer__grid',
    '.footer__copy'
  ].join(',');

  function prepareRevealTargets(ctx) {
    var items = $all(revealTargetSelector, ctx);
    if (ctx.nodeType === 1 && ctx.matches(revealTargetSelector)) items.unshift(ctx);
    items.forEach(function (el) {
      if (!el.hidden && !el.closest('[hidden]')) el.classList.add('reveal');
    });
  }

  function observeReveals(ctx) {
    var items = $all('.reveal:not(.is-in)', ctx);
    if (ctx.nodeType === 1 && ctx.matches('.reveal:not(.is-in)')) items.unshift(ctx);
    if (!items.length) return;
    if (reduceMotion || !('IntersectionObserver' in root)) {
      items.forEach(function (el) { el.classList.add('is-in'); });
      return;
    }
    if (!revealObserver) {
      revealObserver = new root.IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-in');
              revealObserver.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.08, rootMargin: '0px 0px -6% 0px' }
      );
    }
    items.forEach(function (el) { revealObserver.observe(el); });
  }

  function initScrollReveals() {
    prepareRevealTargets(doc);
    observeReveals(doc);
    if (!('MutationObserver' in root) || !doc.body) return;

    revealMutationObserver = new root.MutationObserver(function (records) {
      records.forEach(function (record) {
        Array.prototype.forEach.call(record.addedNodes, function (node) {
          if (node.nodeType !== 1) return;
          prepareRevealTargets(node);
          observeReveals(node);
        });
      });
    });
    revealMutationObserver.observe(doc.body, { childList: true, subtree: true });
  }

  /* ---------- Lain-lain ---------- */
  function initYear() {
    var y = String(new Date().getFullYear());
    $all('[data-year]').forEach(function (el) { el.textContent = y; });
  }

  function initLightbox() {
    var dialog = doc.querySelector('.lightbox');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    var image = dialog.querySelector('.lightbox__image');
    var close = dialog.querySelector('.lightbox__close');
    var trigger = null;
    if (!image || !close) return;

    doc.addEventListener('click', function (e) {
      var link = e.target.closest && e.target.closest('[data-lightbox-trigger]');
      if (!link || dialog.open) return;
      e.preventDefault();
      trigger = link;
      var source = link.querySelector('img');
      image.src = link.href;
      image.alt = source ? source.alt : '';
      dialog.showModal();
      close.focus();
    });
    close.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        e.preventDefault();
        dialog.close();
      }
    });
    dialog.addEventListener('click', function (e) {
      if (e.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', function () {
      image.removeAttribute('src');
      if (trigger) trigger.focus();
      trigger = null;
    });
  }

  function initTeachersDialog() {
    var dialog = doc.getElementById('teacher-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    var close = dialog.querySelector('[data-teachers-close]');
    var trigger = null;
    if (!close) return;

    doc.addEventListener('click', function (e) {
      var button = e.target.closest && e.target.closest('[data-teachers-open]');
      if (!button || dialog.open) return;
      trigger = button;
      dialog.showModal();
      close.focus();
    });
    close.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        e.preventDefault();
        dialog.close();
      }
    });
    dialog.addEventListener('click', function (e) {
      if (e.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', function () {
      if (trigger) trigger.focus();
      trigger = null;
    });
  }

  function init() {
    initNav();
    initYear();
    initLightbox();
    initTeachersDialog();
    initScrollReveals();
  }

  if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', init);
  else init();
})(window);

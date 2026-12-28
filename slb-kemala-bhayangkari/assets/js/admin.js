/*!
 * SLB Kemala Bhayangkari — portal admin (Pengaturan, Statistik, Guru, Kegiatan, Layanan, Fasilitas, Ekstrakurikuler, Galeri).
 * Perubahan tersimpan otomatis sebagai draf di database (MySQL); tombol "Simpan & publikasikan"
 * menayangkannya ke situs untuk semua pengunjung.
 */
(function (root) {
  'use strict';

  var doc = root.document;
  var T = root.SLBTemplates;

  var app = doc.getElementById('admin-app');
  if (!app || !T) return;

  doc.body.classList.add('is-authed');

  var section = app.getAttribute('data-section');
  var reduceMotion = !!(root.matchMedia && root.matchMedia('(prefers-reduced-motion: reduce)').matches);

  // Data awal dari server: draf yang tersimpan di database.
  var boot = {};
  try {
    boot = JSON.parse(doc.getElementById('admin-data').textContent) || {};
  } catch (err) {
    boot = {};
  }
  var data = { settings: boot.settings || {}, stats: boot.stats || {} };
  data[section] = boot.items || [];
  var dirty = !!boot.dirty;

  var csrfMeta = doc.querySelector('meta[name="csrf-token"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

  var bar = doc.getElementById('publish-bar');
  var publishBtn = doc.getElementById('publish-btn');
  var toastEl = doc.getElementById('toast');
  var toastTimer = null;

  /* ---------- Util ---------- */
  function byId(id) {
    return doc.getElementById(id);
  }

  function toast(message, opts) {
    opts = opts || {};
    if (!toastEl) return;
    toastEl.textContent = '';
    var span = doc.createElement('span');
    span.textContent = message;
    toastEl.appendChild(span);
    if (opts.link) {
      var a = doc.createElement('a');
      a.href = opts.link.href;
      a.textContent = opts.link.label;
      toastEl.appendChild(a);
    }
    toastEl.classList.toggle('is-error', !!opts.error);
    toastEl.classList.add('is-show');
    root.clearTimeout(toastTimer);
    toastTimer = root.setTimeout(function () {
      toastEl.classList.remove('is-show');
    }, opts.link ? 7000 : opts.error ? 6500 : 3800);
  }

  function setDirty(value) {
    dirty = !!value;
    if (bar) bar.hidden = !dirty;
  }

  // Kirim permintaan POST ke API. Selalu menghasilkan objek hasil (tidak pernah melempar galat).
  function api(url, body) {
    return root
      .fetch(url, {
        method: 'POST',
        body: body || new root.FormData(),
        credentials: 'same-origin',
        headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' }
      })
      .then(function (res) {
        return res.text().then(function (text) {
          var json = null;
          try {
            json = JSON.parse(text);
          } catch (err) {
            json = null;
          }
          if (!json) json = { ok: false, error: 'Server memberi jawaban yang tidak dikenali. Coba lagi.' };
          json.status = res.status;
          return json;
        });
      })
      .catch(function () {
        return { ok: false, status: 0, error: 'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.' };
      });
  }

  // Tampilkan galat dari server. Sesi habis → arahkan ke halaman login.
  function failed(res) {
    toast(res.error || 'Terjadi kesalahan. Coba lagi.', { error: true });
    if (res.status === 401) {
      var page = root.location.pathname.split('/').pop() || 'pengaturan.php';
      root.setTimeout(function () {
        root.location.href = 'login.php?next=' + encodeURIComponent(page);
      }, 1800);
    }
  }

  function showFieldError(field, input, errEl, message) {
    if (!field) return;
    field.classList.add('has-error');
    if (input) input.setAttribute('aria-invalid', 'true');
    if (errEl) {
      if (message) errEl.textContent = message;
      errEl.hidden = false;
    }
  }
  function clearFieldError(field, input, errEl) {
    if (!field) return;
    field.classList.remove('has-error');
    if (input) input.removeAttribute('aria-invalid');
    if (errEl) errEl.hidden = true;
  }

  /* ---------- Publikasi ---------- */
  var publishing = false;
  if (publishBtn) {
    publishBtn.addEventListener('click', function () {
      if (publishing) return;
      publishing = true;
      publishBtn.disabled = true;
      api('api/publish.php').then(function (res) {
        publishing = false;
        publishBtn.disabled = false;
        if (res.ok) {
          setDirty(res.dirty);
          toast('Perubahan berhasil dipublikasikan.', { link: { href: '../index.php', label: 'Lihat situs' } });
        } else {
          failed(res);
        }
      });
    });
  }

  /* ==========================================================================
     Bagian: Pengaturan
     ========================================================================== */
  function initSettings() {
    var form = byId('settings-form');
    if (!form) return;
    var keys = ['sambutan', 'visi', 'misi', 'alamat', 'telepon', 'email'];
    var saving = false;

    keys.forEach(function (k) {
      form.elements[k].value = data.settings[k] || '';
    });

    // Kolom teks panjang ikut membesar mengikuti isinya (tidak terpotong di layar sempit).
    var areas = [form.elements.sambutan, form.elements.visi, form.elements.misi];
    function grow(el) {
      el.style.height = 'auto';
      var min = parseFloat(root.getComputedStyle(el).minHeight) || 0;
      var frame = el.offsetHeight - el.clientHeight; // tebal border
      el.style.height = Math.max(min, el.scrollHeight + frame) + 'px';
    }
    function growAll() { areas.forEach(grow); }
    areas.forEach(function (el) { el.addEventListener('input', function () { grow(el); }); });
    growAll();
    root.addEventListener('resize', growAll);
    if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(growAll);

    var phone = form.elements.telepon;
    var mail = form.elements.email;
    var phoneField = byId('field-telepon');
    var mailField = byId('field-email');
    var phoneErr = byId('s-telepon-err');
    var mailErr = byId('s-email-err');

    phone.addEventListener('input', function () { clearFieldError(phoneField, phone, phoneErr); });
    mail.addEventListener('input', function () { clearFieldError(mailField, mail, mailErr); });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (saving) return;
      var values = {};
      keys.forEach(function (k) { values[k] = form.elements[k].value.trim(); });

      var ok = true;
      var firstBad = null;

      var digits = values.telepon.replace(/\D/g, '');
      if (values.telepon && (!/^\+?[\d\s().-]+$/.test(values.telepon) || digits.length < 6 || digits.length > 16)) {
        showFieldError(phoneField, phone, phoneErr);
        ok = false;
        firstBad = firstBad || phone;
      }
      if (values.email && !/^[^\s@<>"\\]+@[^\s@<>"\\]+\.[^\s@<>"\\]{2,}$/.test(values.email)) {
        showFieldError(mailField, mail, mailErr);
        ok = false;
        firstBad = firstBad || mail;
      }
      if (!ok) {
        firstBad.focus();
        return;
      }

      var body = new root.FormData();
      keys.forEach(function (k) { body.append(k, values[k]); });

      saving = true;
      api('api/settings.php', body).then(function (res) {
        saving = false;
        if (res.ok) {
          data.settings = res.settings || values;
          setDirty(res.dirty);
          toast('Pengaturan diperbarui.');
          return;
        }
        // Galat per kolom dari validasi server (jarang terjadi; validasi yang sama sudah dijalankan di atas).
        if (res.errors) {
          if (res.errors.telepon) showFieldError(phoneField, phone, phoneErr, res.errors.telepon);
          if (res.errors.email) showFieldError(mailField, mail, mailErr, res.errors.email);
        }
        failed(res);
      });
    });
  }

  /* ==========================================================================
     Bagian: Statistik (jumlah murid per jenjang dan ekstrakurikuler; guru dari profil)
     ========================================================================== */
  function initStats() {
    var form = byId('stat-form');
    if (!form) return;
    var keys = ['stat_murid_sd', 'stat_murid_smp', 'stat_murid_sma', 'stat_ekskul'];
    var MAX = 99999;
    var saving = false;

    function fieldOf(k) { return byId('field-' + k); }
    function errOf(k) { return byId('s-' + k + '-err'); }

    function fill() {
      keys.forEach(function (k) { form.elements[k].value = data.stats[k] || ''; });
    }
    fill();

    keys.forEach(function (k) {
      form.elements[k].addEventListener('input', function () {
        clearFieldError(fieldOf(k), form.elements[k], errOf(k));
      });
    });

    // Tombol - dan + pada tiap kolom angka (kolom kosong dianggap 0).
    Array.prototype.slice.call(form.querySelectorAll('[data-step]')).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var input = byId(btn.getAttribute('data-target'));
        if (!input) return;
        var cur = parseInt(input.value, 10);
        if (isNaN(cur)) cur = 0;
        var next = Math.min(MAX, Math.max(0, cur + parseInt(btn.getAttribute('data-step'), 10)));
        input.value = String(next);
        clearFieldError(fieldOf(input.name), input, errOf(input.name));
      });
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (saving) return;
      var ok = true;
      var firstBad = null;
      var body = new root.FormData();

      keys.forEach(function (k) {
        var input = form.elements[k];
        var v = input.value.trim();
        if (v !== '' && !/^\d{1,5}$/.test(v)) {
          showFieldError(fieldOf(k), input, errOf(k));
          ok = false;
          firstBad = firstBad || input;
        }
        body.append(k, v);
      });
      if (!ok) {
        firstBad.focus();
        return;
      }
      saving = true;
      api('api/statistik.php', body).then(function (res) {
        saving = false;
        if (res.ok) {
          data.stats = res.stats || data.stats;
          fill();
          setDirty(res.dirty);
          toast('Statistik diperbarui.');
          return;
        }
        if (res.errors) {
          keys.forEach(function (k) {
            if (res.errors[k]) showFieldError(fieldOf(k), form.elements[k], errOf(k), res.errors[k]);
          });
        }
        failed(res);
      });
    });
  }

  /* ==========================================================================
     Bagian: daftar data (Kegiatan, Layanan, Fasilitas, Galeri, Guru)
     ========================================================================== */
  var LISTS = {
    kegiatan: { desc: false },
    layanan: { desc: true },
    fasilitas: { desc: true },
    ekstrakurikuler: { desc: true, titleLabel: 'Nama Ekstrakurikuler', itemLabel: 'ekstrakurikuler' },
    galeri: { desc: true },
    guru: { desc: false, jabatan: true, titleLabel: 'Nama guru', itemLabel: 'guru' }
  };

  // Ubah data-URL menjadi Blob (cadangan untuk browser yang belum punya canvas.toBlob).
  function dataUrlToBlob(dataUrl) {
    var parts = dataUrl.split(',');
    var mime = (parts[0].match(/:(.*?);/) || [])[1] || 'image/jpeg';
    var bin = root.atob(parts[1]);
    var bytes = new root.Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return new root.Blob([bytes], { type: mime });
  }

  // Kecilkan foto di browser sebelum diunggah (sisi terpanjang 1000 px, JPEG, latar putih) —
  // sama seperti aplikasi asli; menghemat kuota dan mempercepat unggahan. Server memeriksa ulang semuanya.
  function resizeImage(file) {
    var max = 1000;
    var quality = 0.8;
    return new Promise(function (resolve, reject) {
      var reader = new root.FileReader();
      reader.onerror = function () { reject(new Error('read')); };
      reader.onload = function () {
        var img = new root.Image();
        img.onerror = function () { reject(new Error('decode')); };
        img.onload = function () {
          var w = img.naturalWidth;
          var h = img.naturalHeight;
          if (!w || !h) {
            reject(new Error('decode'));
            return;
          }
          var scale = Math.min(1, max / Math.max(w, h));
          var cw = Math.max(1, Math.round(w * scale));
          var ch = Math.max(1, Math.round(h * scale));
          var canvas = doc.createElement('canvas');
          canvas.width = cw;
          canvas.height = ch;
          var ctx = canvas.getContext('2d');
          ctx.fillStyle = '#fff';
          ctx.fillRect(0, 0, cw, ch);
          ctx.drawImage(img, 0, 0, cw, ch);

          function done(blob) {
            if (!blob) {
              reject(new Error('decode'));
              return;
            }
            resolve({ blob: blob, url: root.URL.createObjectURL(blob) });
          }
          try {
            if (canvas.toBlob) canvas.toBlob(done, 'image/jpeg', quality);
            else done(dataUrlToBlob(canvas.toDataURL('image/jpeg', quality)));
          } catch (e) {
            reject(new Error('decode'));
          }
        };
        img.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  }

  function initList(cfg) {
    var rowsEl = byId('rows');
    var form = byId('item-form');
    if (!rowsEl || !form) return;

    var fJudul = byId('f-judul');
    var fDesc = byId('f-deskripsi');
    var fJabatan = byId('f-jabatan');
    var fFile = byId('f-foto');
    var fName = byId('f-foto-name');
    var fThumb = byId('f-foto-thumb');
    var fClear = byId('f-foto-clear');
    var fPhotoErr = byId('f-foto-err');
    var fieldJudul = byId('field-judul');
    var judulErr = byId('f-judul-err');
    var jabatanErr = byId('f-jabatan-err');
    var fieldJabatan = byId('field-jabatan');
    var submitBtn = byId('f-submit');
    var cancelBtn = byId('f-cancel');
    var formTitle = byId('form-title');
    var titleLabel = cfg.titleLabel || 'Judul';
    var itemLabel = cfg.itemLabel || 'data';

    var editingId = null;
    // url = alamat untuk pratinjau; blob = foto baru yang akan diunggah (null bila foto lama dipertahankan).
    var photo = { url: '', blob: null, label: '' };
    var originalPhoto = ''; // foto tersimpan milik item yang sedang diedit
    var busy = false;

    function dropPhoto() {
      if (photo.blob && photo.url) {
        try { root.URL.revokeObjectURL(photo.url); } catch (err) { /* abaikan */ }
      }
      photo = { url: '', blob: null, label: '' };
    }

    /* --- daftar --- */
    function render() {
      var items = data[section] || [];
      if (!items.length) {
        rowsEl.innerHTML = '<li class="rows__empty">Belum ada data. Tambahkan lewat formulir di bawah.</li>';
        return;
      }
      rowsEl.innerHTML = items
        .map(function (it, i) {
          var tone = T.CARD_TONES[i % T.CARD_TONES.length];
          var src = T.safeSrc(it.fotoUrl);
          var tile = src ? '<img src="' + src + '" alt="">' : T.icon('star');
          var title = T.esc(it.judul);
          var role = cfg.jabatan && it.jabatan ? '<p class="row__desc">' + T.esc(it.jabatan) + '</p>' : '';
          return (
            '<li class="row tone-' + tone.tone + (it.id === editingId ? ' is-editing' : '') + '" data-id="' + T.esc(it.id) + '">' +
            '<div class="row__tile">' + tile + '</div>' +
            '<div class="row__body"><p class="row__title">' + title + '</p>' +
            role +
            (cfg.desc && it.deskripsi ? '<p class="row__desc">' + T.esc(it.deskripsi) + '</p>' : '') +
            '</div>' +
            '<div class="row__actions">' +
            '<button type="button" class="btn btn--outline btn--sm" data-act="edit" aria-label="Edit: ' + title + '">Edit</button>' +
            '<button type="button" class="btn btn--danger btn--sm" data-act="del" aria-label="Hapus: ' + title + '">Hapus</button>' +
            '</div></li>'
          );
        })
        .join('');
    }

    function find(id) {
      var items = data[section] || [];
      for (var i = 0; i < items.length; i++) if (items[i].id === id) return items[i];
      return null;
    }

    /* --- foto --- */
    function syncPhoto() {
      var has = !!photo.url;
      fThumb.hidden = !has;
      fClear.hidden = !has;
      if (has) fThumb.src = photo.url;
      else fThumb.removeAttribute('src');
      fName.textContent = has ? photo.label || 'Foto terpasang' : 'Belum ada file dipilih';
    }

    function photoError(msg) {
      fPhotoErr.textContent = msg || '';
      fPhotoErr.hidden = !msg;
    }

    fFile.addEventListener('change', function () {
      var file = fFile.files && fFile.files[0];
      photoError('');
      if (!file) return;
      if (!/^image\//.test(file.type)) {
        photoError('File harus berupa gambar (JPG, PNG, atau WebP).');
        fFile.value = '';
        return;
      }
      if (file.size > 15 * 1024 * 1024) {
        photoError('Ukuran foto terlalu besar (maksimal 15 MB).');
        fFile.value = '';
        return;
      }
      busy = true;
      submitBtn.disabled = true;
      fName.textContent = 'Memproses foto…';
      resizeImage(file)
        .then(function (res) {
          dropPhoto();
          photo = { url: res.url, blob: res.blob, label: file.name };
        })
        .catch(function () {
          photoError('Foto tidak dapat dibaca. Coba file gambar lain.');
        })
        .then(function () {
          busy = false;
          submitBtn.disabled = false;
          fFile.value = '';
          syncPhoto();
        });
    });

    fClear.addEventListener('click', function (e) {
      e.preventDefault();
      dropPhoto();
      fFile.value = '';
      photoError('');
      syncPhoto();
    });

    /* --- formulir --- */
    function resetForm() {
      editingId = null;
      dropPhoto();
      originalPhoto = '';
      form.reset();
      fFile.value = '';
      photoError('');
      clearFieldError(fieldJudul, fJudul, judulErr);
      if (fieldJabatan) clearFieldError(fieldJabatan, fJabatan, jabatanErr);
      formTitle.textContent = 'Tambah ' + itemLabel;
      submitBtn.textContent = 'Tambah';
      cancelBtn.hidden = true;
      syncPhoto();
    }

    function startEdit(id) {
      var it = find(id);
      if (!it) return;
      resetForm();
      editingId = id;
      fJudul.value = it.judul;
      if (cfg.desc && fDesc) fDesc.value = it.deskripsi || '';
      if (cfg.jabatan && fJabatan) fJabatan.value = it.jabatan || '';
      photo = { url: it.fotoUrl || '', blob: null, label: '' };
      originalPhoto = it.foto || '';
      syncPhoto();
      formTitle.textContent = 'Ubah ' + itemLabel;
      submitBtn.textContent = 'Simpan perubahan';
      cancelBtn.hidden = false;
      render();
      byId('form-panel').scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
      try { fJudul.focus({ preventScroll: true }); } catch (err) { fJudul.focus(); }
    }

    cancelBtn.addEventListener('click', function () {
      resetForm();
      render();
    });

    fJudul.addEventListener('input', function () { clearFieldError(fieldJudul, fJudul, judulErr); });
    if (fJabatan) fJabatan.addEventListener('change', function () { clearFieldError(fieldJabatan, fJabatan, jabatanErr); });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) return;
      var judul = fJudul.value.trim();
      if (!judul) {
        showFieldError(fieldJudul, fJudul, judulErr, titleLabel + ' wajib diisi.');
        fJudul.focus();
        return;
      }
      var jabatan = cfg.jabatan && fJabatan ? fJabatan.value : '';
      if (cfg.jabatan && !jabatan) {
        showFieldError(fieldJabatan, fJabatan, jabatanErr, 'Jabatan guru wajib dipilih.');
        fJabatan.focus();
        return;
      }
      var desc = cfg.desc && fDesc ? fDesc.value.trim() : '';
      var wasEditing = editingId;

      var body = new root.FormData();
      body.append('section', section);
      body.append('op', wasEditing ? 'update' : 'create');
      if (wasEditing) body.append('id', wasEditing);
      body.append('judul', judul);
      if (cfg.desc) body.append('deskripsi', desc);
      if (cfg.jabatan) body.append('jabatan', jabatan);
      if (photo.blob) body.append('foto', photo.blob, 'foto.jpg');
      else if (wasEditing && originalPhoto && !photo.url) body.append('foto_action', 'remove');

      busy = true;
      submitBtn.disabled = true;
      api('api/item.php', body).then(function (res) {
        busy = false;
        submitBtn.disabled = false;
        if (!res.ok) {
          if (res.field === 'judul') showFieldError(fieldJudul, fJudul, judulErr, res.error);
          else if (res.field === 'jabatan') showFieldError(fieldJabatan, fJabatan, jabatanErr, res.error);
          else if (res.field === 'foto') photoError(res.error);
          failed(res);
          return;
        }
        data[section] = res.items || [];
        setDirty(res.dirty);
        resetForm();
        render();
        toast(wasEditing ? 'Perubahan disimpan.' : (itemLabel === 'guru' ? 'Data guru ditambahkan.' : 'Data ditambahkan.'));
      });
    });

    /* --- aksi pada baris: edit & hapus (dua langkah) --- */
    rowsEl.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('button[data-act]') : null;
      if (!btn) return;
      var li = btn.closest('.row');
      var id = li && li.getAttribute('data-id');
      if (!id) return;

      if (btn.getAttribute('data-act') === 'edit') {
        startEdit(id);
        return;
      }

      // hapus: klik pertama meminta konfirmasi, klik kedua menghapus
      if (btn.getAttribute('data-confirm') === '1') {
        root.clearTimeout(btn._timer);
        li.classList.add('is-leaving');
        root.setTimeout(function () {
          var body = new root.FormData();
          body.append('section', section);
          body.append('op', 'delete');
          body.append('id', id);
          api('api/item.php', body).then(function (res) {
            if (res.ok) {
              data[section] = res.items || [];
              setDirty(res.dirty);
              if (editingId === id) resetForm();
              toast('Data dihapus.');
            } else {
              failed(res);
            }
            render();
          });
        }, reduceMotion ? 0 : 260);
        return;
      }

      var item = find(id);
      var title = item ? item.judul : '';
      btn.setAttribute('data-confirm', '1');
      btn.classList.add('is-confirm');
      btn.textContent = 'Yakin hapus?';
      btn.setAttribute('aria-label', 'Yakin hapus: ' + title);
      btn._timer = root.setTimeout(function () {
        btn.removeAttribute('data-confirm');
        btn.classList.remove('is-confirm');
        btn.textContent = 'Hapus';
        btn.setAttribute('aria-label', 'Hapus: ' + title);
      }, 3500);
    });

    resetForm();
    render();
  }

  /* ---------- Mulai ---------- */
  if (section === 'pengaturan') initSettings();
  else if (section === 'statistik') initStats();
  else if (LISTS[section]) initList(LISTS[section]);

  setDirty(dirty);
})(window);

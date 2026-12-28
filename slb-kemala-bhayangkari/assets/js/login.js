/*!
 * SLB Kemala Bhayangkari — halaman login admin.
 * Username & password diperiksa oleh PHP (password_verify) dan login disimpan sebagai sesi server.
 */
(function (root) {
  'use strict';

  var doc = root.document;

  var form = doc.getElementById('login-form');
  if (!form) return;

  var user = doc.getElementById('l-user');
  var pass = doc.getElementById('l-pass');
  var remember = doc.getElementById('l-remember');
  var errorEl = doc.getElementById('login-error');
  var submit = doc.getElementById('login-submit');
  var card = doc.querySelector('.login-card');
  var toggle = doc.getElementById('pw-toggle');
  var icon = doc.getElementById('pw-icon');
  var panelLogin = doc.getElementById('panel-login');
  var panelDenied = doc.getElementById('panel-denied');
  var retry = doc.getElementById('denied-retry');

  var params = new root.URLSearchParams(root.location.search);
  var csrf = form.elements.csrf ? form.elements.csrf.value : '';

  function showDenied(show) {
    panelDenied.hidden = !show;
    panelLogin.hidden = show;
    card.classList.toggle('is-denied', show);
    if (show) retry.focus();
    else user.focus();
  }

  function setError(msg) {
    errorEl.textContent = msg || '';
    user.setAttribute('aria-invalid', msg ? 'true' : 'false');
    pass.setAttribute('aria-invalid', msg ? 'true' : 'false');
  }

  function shake() {
    card.classList.remove('shake');
    void card.offsetWidth; // mulai ulang animasi
    card.classList.add('shake');
  }

  // Permintaan ke server. Selalu menghasilkan objek hasil (tidak pernah melempar galat).
  function post(url, body) {
    return root
      .fetch(url, {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'fetch' }
      })
      .then(function (res) {
        return res.json().then(
          function (json) { return json; },
          function () { return { ok: false, error: 'Server memberi jawaban yang tidak dikenali. Coba lagi.' }; }
        );
      })
      .catch(function () {
        return { ok: false, error: 'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.' };
      });
  }

  if (params.get('status') === 'denied') showDenied(true);

  /* tampil/sembunyikan password */
  toggle.addEventListener('click', function () {
    var show = pass.type === 'password';
    pass.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
    toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    icon.setAttribute('href', show ? '#i-eye-off' : '#i-eye');
    pass.focus();
  });

  [user, pass].forEach(function (el) {
    el.addEventListener('input', function () { setError(''); });
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var u = user.value.trim();
    var p = pass.value;

    if (!u || !p) {
      setError('Masukkan username dan password.');
      (u ? pass : user).focus();
      return;
    }

    submit.disabled = true;
    submit.textContent = 'Memeriksa…';
    setError('');

    var body = new root.FormData();
    body.append('csrf', csrf);
    body.append('next', params.get('next') || '');
    body.append('username', u);
    body.append('password', p);
    if (remember.checked) body.append('remember', '1');

    post('login.php', body).then(function (res) {
      submit.disabled = false;
      submit.textContent = 'Masuk';

      if (res.ok && res.denied) {
        showDenied(true);
        return;
      }
      if (res.ok) {
        root.location.replace(res.redirect || 'pengaturan.php');
        return;
      }
      if (res.locked) setError('Terlalu banyak percobaan. Coba lagi dalam ' + res.locked + ' detik.');
      else if (res.error) setError(res.error);
      else setError('Username atau password salah.');
      shake();
      pass.focus();
      pass.select();
    });
  });

  retry.addEventListener('click', function () {
    var body = new root.FormData();
    body.append('csrf', csrf);
    post('logout.php', body).then(function () {
      params.delete('status');
      showDenied(false);
    });
  });
})(window);

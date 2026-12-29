/* Presentkort (Swish & PDF) av Lentzit AB – order och unik kod skapas på servern. */
(function () {
  'use strict';
  var cfg = window.PKSConfig || {};
  var MIN = parseInt(cfg.min, 10) || 200;
  var MAX = parseInt(cfg.max, 10) || 5000;
  var MIN_LABEL = cfg.minLabel || (MIN + ' kr');
  var MAX_LABEL = cfg.maxLabel || (MAX + ' kr');
  var DEFAULT_AVSER = cfg.defaultAvser || 'Valfri vara eller tjänst';
  var root = document.getElementById('pks-root');
  if (!root) return;
  var $ = function (s) { return root.querySelector(s); };
  var dlg = $('#pks-dialog'), form = $('#pks-form'), opener = $('#pks-open');
  var fmt = function (n) { return Number(n).toLocaleString('sv-SE') + ' kr'; };
  var state = { nonce: '', code: '', token: '', email: '', busy: false };

  function selected() {
    var r = root.querySelector('input[name=pks_amount]:checked');
    if (!r) return '';
    return r.value === 'free' ? ($('#pks-free-amount').value || '').replace(/\D/g, '') : r.value;
  }
  function bind(k, v) { var el = root.querySelector('[data-bind=' + k + ']'); if (el) el.textContent = v; }
  function markChecked() {
    root.querySelectorAll('.pks-amount').forEach(function (l) {
      var i = l.querySelector('input[type=radio]'); l.classList.toggle('is-checked', !!(i && i.checked));
    });
  }
  function updatePreview() {
    var a = selected(); bind('belopp', a ? fmt(a) : '—');
    var av = $('#pks-avser').value.trim(); bind('avser', av || DEFAULT_AVSER);
    markChecked();
  }
  root.querySelectorAll('input[name=pks_amount]').forEach(function (r) { r.addEventListener('change', updatePreview); });
  $('#pks-free-amount').addEventListener('focus', function () { $('#pks-free-radio').checked = true; updatePreview(); });
  $('#pks-free-amount').addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); $('#pks-free-radio').checked = true; updatePreview(); });
  $('#pks-avser').addEventListener('input', updatePreview);

  function api(method, path, body) {
    var headers = { 'Accept': 'application/json' };
    if (body) headers['Content-Type'] = 'application/json';
    if (state.nonce) headers['X-PKS-Nonce'] = state.nonce;
    return fetch(cfg.rest + path, {
      method: method, headers: headers, credentials: 'same-origin', cache: 'no-store',
      body: body ? JSON.stringify(body) : undefined
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
    });
  }
  function getNonce() {
    return api('GET', 'session').then(function (r) { if (r.ok && r.data.nonce) state.nonce = r.data.nonce; return r; });
  }
  function post(path, body) {
    var go = function () { return api('POST', path, body); };
    var p = state.nonce ? go() : getNonce().then(go);
    return p.then(function (r) {
      if (r.status === 403 && r.data && r.data.code === 'pks_bad_nonce') {
        return getNonce().then(go);
      }
      return r;
    });
  }

  function show(step) {
    [1, 2, 3].forEach(function (n) {
      $('#pks-step' + n).hidden = n !== step;
      var l = $('#pks-s' + n + 'l');
      if (n === step) l.setAttribute('aria-current', 'step'); else l.removeAttribute('aria-current');
    });
  }
  function openDialog() {
    $('#pks-belopp').value = selected();
    show(1); clearErrors();
    if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
    $('#pks-avser').focus();
    getNonce();
  }
  opener.addEventListener('click', openDialog);
  function close() { if (dlg.close) dlg.close(); else dlg.removeAttribute('open'); }
  $('#pks-close').addEventListener('click', close);
  $('#pks-close2').addEventListener('click', close);
  dlg.addEventListener('click', function (e) { if (e.target === dlg && !state.busy) close(); });
  dlg.addEventListener('close', function () {
    if (!$('#pks-step3').hidden) { state.code = ''; state.token = ''; form.reset(); updatePreview(); }
    opener.focus();
  });
  $('#pks-back').addEventListener('click', function () { clearErrors(); show(1); $('#pks-avser').focus(); });

  var FIELDS = { avser: 'pks-avser', belopp: 'pks-belopp', namn: 'pks-namn', epost: 'pks-epost' };
  function setErr(id, msg) {
    var i = $('#' + id), e = $('#' + id + '-e');
    if (i) i.setAttribute('aria-invalid', msg ? 'true' : 'false');
    if (e) e.textContent = msg || '';
  }
  function clearErrors() {
    Object.keys(FIELDS).forEach(function (k) { setErr(FIELDS[k], ''); });
    var s = $('#pks-err-summary'); s.hidden = true; s.textContent = '';
  }
  function summary(msg) { var s = $('#pks-err-summary'); s.hidden = false; s.textContent = msg; s.focus(); }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (state.busy || $('#pks-step1').hidden) return;
    clearErrors();
    var errs = [], first = null;
    function fail(id, msg) { setErr(id, msg); errs.push(msg); first = first || id; }
    var avser = $('#pks-avser').value.trim();
    if (!avser) fail('pks-avser', 'Ange vad presentkortet avser.');
    var b = parseInt(($('#pks-belopp').value || '').replace(/\D/g, ''), 10);
    if (!b || b < MIN || b > MAX) fail('pks-belopp', 'Beloppet måste vara minst ' + MIN_LABEL + ' och högst ' + MAX_LABEL + '.');
    if (!$('#pks-namn').value.trim()) fail('pks-namn', 'Ange ditt namn.');
    var em = $('#pks-epost').value.trim();
    if (!em) fail('pks-epost', 'Ange din e-post – dit skickar vi presentkortet.');
    else if (!$('#pks-epost').checkValidity()) fail('pks-epost', 'E-postadressen ser inte rätt ut.');
    if (errs.length) {
      var s = $('#pks-err-summary'); s.hidden = false;
      s.textContent = errs.length === 1 ? errs[0] : 'Kontrollera ' + errs.length + ' fält: ' + errs.join(' ');
      $('#' + first).focus(); return;
    }
    var btn = $('#pks-submit');
    state.busy = true; btn.disabled = true; btn.setAttribute('aria-busy', 'true');
    post('order', {
      avser: avser, belopp: String(b), namn: $('#pks-namn').value.trim(), epost: em,
      tel: $('#pks-tel').value.trim(), halsning: $('#pks-halsning').value.trim(),
      website: form.website.value, code: state.code, token: state.token
    }).then(function (r) {
      if (!r.ok) {
        var d = r.data || {}, f = (d.data && d.data.fields) || {}, firstF = null;
        Object.keys(f).forEach(function (k) { if (FIELDS[k]) { setErr(FIELDS[k], f[k]); firstF = firstF || FIELDS[k]; } });
        summary(d.message || 'Något gick fel. Försök igen.');
        if (firstF) $('#' + firstF).focus();
        return;
      }
      var o = r.data;
      state.code = o.code; state.token = o.token; state.email = em;
      $('#pks-sw-belopp').textContent = o.amount_label || fmt(o.amount);
      if (o.swish_display) $('#pks-sw-num').textContent = o.swish_display;
      $('#pks-sw-ref').textContent = o.code;
      $('#pks-sw-code').textContent = o.code;
      $('#pks-sw-open').setAttribute('href', o.swish_url);
      renderQR(o.swish_url);
      show(2); $('#pks-swish-h').focus();
    }).catch(function () {
      summary('Ingen kontakt med servern. Kontrollera uppkopplingen och försök igen.');
    }).then(function () { state.busy = false; btn.disabled = false; btn.removeAttribute('aria-busy'); });
  });

  function renderQR(text) {
    var box = $('#pks-qr');
    box.textContent = '';
    if (typeof window.qrcode !== 'function') return;
    try {
      var qr = window.qrcode(0, 'M'); qr.addData(text); qr.make();
      box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
      var svg = box.querySelector('svg'); if (svg) { svg.setAttribute('aria-hidden', 'true'); svg.setAttribute('focusable', 'false'); }
    } catch (err) {}
  }

  $('#pks-done').addEventListener('click', function () {
    if (state.busy) return;
    clearErrors();
    var btn = this, back = $('#pks-back'), wait = $('#pks-wait');
    state.busy = true; btn.disabled = true; back.disabled = true; wait.hidden = false;
    var waitText = $('#pks-wait-t');
    $('#pks-live').textContent = waitText ? waitText.textContent : 'Bearbetar din beställning.';
    post('paid', { code: state.code, token: state.token }).then(function (r) {
      if (!r.ok) { summary((r.data && r.data.message) || 'Något gick fel. Försök igen.'); return; }
      var pending = !!(r.data && r.data.pending);
      var mail = r.data.email || state.email;
      root.querySelectorAll('.pks-th-mail').forEach(function (el) { el.textContent = mail; });
      $('#pks-thanks-sent').hidden = pending;
      $('#pks-thanks-pending').hidden = !pending;
      show(3);
      (pending ? $('#pks-pending-h') : $('#pks-thanks-h')).focus();
      $('#pks-live').textContent = pending
        ? 'Beställningen väntar på bekräftelse. Presentkortet mejlas när betalningen är kontrollerad.'
        : 'Presentkortet har skickats till din e-post.';
    }).catch(function () {
      summary('Ingen kontakt med servern. Kontrollera uppkopplingen och försök igen.');
    }).then(function () { state.busy = false; btn.disabled = false; back.disabled = false; wait.hidden = true; });
  });

  updatePreview();
})();

// Gate scanner: keyboard-wedge scanners, camera (html5-qrcode), audible + visual feedback.
(function () {
  'use strict';
  var root = document.getElementById('gate');
  if (!root) return;

  var url = root.dataset.scanUrl;
  var token = document.querySelector('meta[name="csrf-token"]').content;
  var form = document.getElementById('scan-form');
  var input = document.getElementById('payload');
  var stationSel = document.getElementById('station');
  var result = document.getElementById('result');
  var recentBody = document.querySelector('#recent tbody');
  var camBtn = document.getElementById('camera-toggle');
  var readerEl = document.getElementById('reader');
  var busy = false, lastPayload = '', lastAt = 0, resetTimer = null, scanner = null;
  var audio = null;

  try {
    var saved = localStorage.getItem('gate.station');
    if (stationSel && saved) stationSel.value = saved;
    if (stationSel) stationSel.addEventListener('change', function () { localStorage.setItem('gate.station', stationSel.value); });
  } catch (_) {}

  function beep(ok) {
    try {
      audio = audio || new (window.AudioContext || window.webkitAudioContext)();
      var o = audio.createOscillator(), g = audio.createGain();
      o.frequency.value = ok ? 880 : 220; o.type = ok ? 'sine' : 'square';
      g.gain.value = 0.15; o.connect(g); g.connect(audio.destination);
      o.start(); o.stop(audio.currentTime + (ok ? 0.15 : 0.5));
    } catch (_) {}
    if (navigator.vibrate) navigator.vibrate(ok ? 80 : [200, 80, 200]);
  }

  function el(tag, text, cls) { var e = document.createElement(tag); if (text != null) e.textContent = text; if (cls) e.className = cls; return e; }

  function show(state, title, detail, ticket) {
    result.className = 'card result result-' + state;
    result.replaceChildren();
    result.appendChild(el('div', state === 'ok' ? '✔' : state === 'bad' ? '✖' : '⏳', 'result-icon'));
    result.appendChild(el('div', title, 'result-title'));
    if (detail) result.appendChild(el('div', detail, 'result-detail'));
    if (ticket) {
      var dl = el('dl', null, 'kv');
      [['Category', ticket.category], ['Trip', ticket.trip_type], ['Valid', ticket.travel_date], ['Ticket', ticket.code], ['Booking', ticket.booking_no]]
        .forEach(function (p) { if (p[1]) { dl.appendChild(el('dt', p[0])); dl.appendChild(el('dd', p[1])); } });
      if (ticket.requires_id_proof) { dl.appendChild(el('dt', '⚠')); dl.appendChild(el('dd', 'Check passenger ID')); }
      result.appendChild(dl);
    }
    clearTimeout(resetTimer);
    resetTimer = setTimeout(function () { show('idle', 'Ready to scan'); }, 6000);
  }

  function addRecent(data) {
    if (!recentBody) return;
    var tr = document.createElement('tr');
    var t = data.ticket || {};
    [data.scanned_at || new Date().toLocaleTimeString(), t.code || '—', t.category || '—', data.direction, null].forEach(function (v, i) {
      var td = document.createElement('td');
      if (i === 1) td.appendChild(el('code', v));
      else if (i === 4) td.appendChild(el('span', data.message, 'badge badge-' + (data.ok ? 'paid' : 'cancelled')));
      else td.textContent = v;
      tr.appendChild(td);
    });
    recentBody.prepend(tr);
    while (recentBody.children.length > 15) recentBody.lastElementChild.remove();
  }

  function submitPayload(payload) {
    payload = (payload || '').trim();
    if (!payload || busy) return;
    // Ignore the same code re-read by the camera within 3s.
    if (payload === lastPayload && Date.now() - lastAt < 3000) return;
    lastPayload = payload; lastAt = Date.now(); busy = true;
    show('warn', 'Checking…');

    var body = { payload: payload };
    if (stationSel) body.station = stationSel.value;

    fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
      body: JSON.stringify(body)
    }).then(function (r) {
      if (r.status === 419 || r.status === 401) { location.reload(); throw new Error('Session expired'); }
      if (r.status === 429) throw new Error('Too many scans — slow down.');
      if (!r.ok) throw new Error('Server error (' + r.status + ')');
      return r.json();
    }).then(function (data) {
      show(data.ok ? 'ok' : 'bad', data.ok ? 'BOARD' : 'STOP', data.message + (data.detail ? ' ' + data.detail : ''), data.ticket);
      beep(data.ok);
      addRecent(data);
    }).catch(function (err) {
      show('bad', 'Network error', err.message + ' — do not admit until verified.');
      beep(false);
    }).finally(function () {
      busy = false; input.value = ''; input.focus();
    });
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); submitPayload(input.value); });

  // Keep focus on the input so keyboard-wedge scanners always land there.
  document.addEventListener('click', function (e) {
    if (!e.target.closest('input, select, button, a, #reader')) input.focus();
  });

  camBtn.addEventListener('click', function () {
    if (typeof window.Html5Qrcode === 'undefined') { show('bad', 'Camera unavailable', 'Scanner library failed to load.'); return; }
    if (scanner) {
      scanner.stop().finally(function () { scanner.clear(); scanner = null; readerEl.hidden = true; camBtn.textContent = '📷 Use camera'; });
      return;
    }
    readerEl.hidden = false;
    scanner = new window.Html5Qrcode('reader');
    scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 240, height: 240 } },
      function (text) { submitPayload(text); }, function () {}
    ).then(function () { camBtn.textContent = '■ Stop camera'; })
     .catch(function (err) { readerEl.hidden = true; scanner = null; show('bad', 'Camera error', String(err)); });
  });
})();

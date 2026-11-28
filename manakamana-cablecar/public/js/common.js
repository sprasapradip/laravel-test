// Shared behaviours (CSP-safe: no inline handlers).
(function () {
  'use strict';
  document.querySelectorAll('form.js-confirm').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });
  document.querySelectorAll('.js-print').forEach(function (btn) {
    btn.addEventListener('click', function () { window.print(); });
  });
  // Auto-open the print dialog on the ticket page.
  if (document.querySelector('.ticket') && !sessionStorage.getItem('printed:' + location.pathname)) {
    try { sessionStorage.setItem('printed:' + location.pathname, '1'); } catch (_) {}
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
  }
})();

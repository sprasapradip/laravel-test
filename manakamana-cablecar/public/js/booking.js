// Counter sale screen: live totals, steppers, change calculator, double-submit guard.
(function () {
  'use strict';
  var form = document.getElementById('sale-form');
  if (!form) return;

  var fares = JSON.parse(form.dataset.fares || '{}');
  var vatRate = parseFloat(form.dataset.vat || '0');
  var submit = document.getElementById('submit-sale');
  var refField = document.getElementById('ref-field');
  var cashInput = document.getElementById('cash-received');
  var changeEl = document.getElementById('change');
  var currentTotal = 0;

  function fmt(paisa) {
    return 'Rs. ' + (paisa / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function checked(name) {
    var el = form.querySelector('input[name="' + name + '"]:checked');
    return el ? el : null;
  }

  function recalc() {
    var trip = checked('trip_type');
    var tripType = trip ? trip.value : null;
    var total = 0, pax = 0, missingFare = false;

    form.querySelectorAll('tr[data-category]').forEach(function (row) {
      var id = row.dataset.category;
      var qtyInput = row.querySelector('.qty');
      var qty = Math.max(0, parseInt(qtyInput.value, 10) || 0);
      var fare = tripType && fares[id] ? fares[id][tripType] : null;

      row.querySelector('.js-fare').textContent = fare == null ? 'n/a' : fmt(fare);
      qtyInput.disabled = fare == null;
      if (fare == null) { if (qty > 0) missingFare = true; qtyInput.value = 0; qty = 0; }

      var line = (fare || 0) * qty;
      row.querySelector('.js-line').textContent = fmt(line);
      total += line; pax += qty;
    });

    var vat = vatRate > 0 ? Math.round(total * vatRate / (100 + vatRate)) : 0;
    document.getElementById('t-pax').textContent = pax;
    document.getElementById('t-taxable').textContent = fmt(total - vat);
    document.getElementById('t-vat').textContent = fmt(vat);
    document.getElementById('t-total').textContent = fmt(total);
    currentTotal = total;
    submit.disabled = pax < 1 || missingFare;
    updateChange();
  }

  function updateChange() {
    var received = Math.round((parseFloat(cashInput.value) || 0) * 100);
    if (!received || !currentTotal) { changeEl.textContent = ''; changeEl.classList.remove('short'); return; }
    var diff = received - currentTotal;
    changeEl.textContent = diff >= 0 ? 'Change: ' + fmt(diff) : 'Short by ' + fmt(-diff);
    changeEl.classList.toggle('short', diff < 0);
  }

  function toggleRef() {
    var pm = checked('payment_method');
    var needs = pm && pm.dataset.ref === '1';
    refField.hidden = !needs;
    refField.querySelector('input').required = !!needs;
    cashInput.closest('label').hidden = !pm || pm.value !== 'cash';
  }

  form.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-inc, .js-dec');
    if (!btn) return;
    var input = btn.parentElement.querySelector('.qty');
    if (input.disabled) return;
    var v = (parseInt(input.value, 10) || 0) + (btn.classList.contains('js-inc') ? 1 : -1);
    input.value = Math.max(0, Math.min(parseInt(input.max, 10) || 100, v));
    recalc();
  });
  form.addEventListener('input', function (e) {
    if (e.target.classList.contains('qty') || e.target.name === 'trip_type') recalc();
    if (e.target === cashInput) updateChange();
  });
  form.addEventListener('change', function (e) {
    if (e.target.name === 'trip_type') recalc();
    if (e.target.name === 'payment_method') toggleRef();
  });
  form.addEventListener('submit', function (e) {
    if (submit.dataset.busy) { e.preventDefault(); return; }
    submit.dataset.busy = '1';
    submit.disabled = true;
    submit.textContent = 'Issuing tickets…';
  });

  toggleRef();
  recalc();
})();

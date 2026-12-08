/* =====================================================================
   shop.js: wishlist hearts, compare bar, bulk-order and quote totals,
   service forms. Every form still works without JavaScript.
   ===================================================================== */
(function () {
  'use strict';

  function toast(msg, type) { if (window.HS && HS.toast) HS.toast(msg, type); }
  function money(n) {
    return 'GH₵ ' + (Math.round(n * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function post(form) {
    return fetch(form.action, {
      method: 'POST', body: new FormData(form), credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (res) { return res.json().then(function (d) { d.status = res.status; return d; }); });
  }

  /* ---------------- Wishlist ---------------- */
  function initWishlist() {
    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form.matches('[data-wishlist]')) return;
      e.preventDefault();
      var btn = form.querySelector('button');
      btn.classList.add('is-loading');
      post(form).then(function (d) {
        if (d.status === 401 && d.login) { window.location = d.login; return; }
        var pid = form.querySelector('[name=product_id]').value;
        document.querySelectorAll('form[data-wishlist]').forEach(function (f) {
          if (f.querySelector('[name=product_id]').value !== pid) return;
          var b = f.querySelector('button');
          b.classList.toggle('is-saved', d.saved);
          b.setAttribute('aria-pressed', d.saved ? 'true' : 'false');
          var label = f.querySelector('[data-wish-label]');
          if (label) label.textContent = d.saved ? 'Saved to wishlist' : 'Save to wishlist';
        });
        document.querySelectorAll('[data-wish-count]').forEach(function (c) { c.textContent = d.count; c.hidden = !d.count; });
        toast(d.message, 'success');
      }).catch(function () { form.submit(); })
        .finally(function () { btn.classList.remove('is-loading'); });
    });
  }

  /* ---------------- Compare ---------------- */
  var KEY = 'hs_compare', MAX = 4;
  function load() { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } }
  function save(list) { try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {} }
  function compareUrl(list) {
    var go = document.querySelector('[data-compare-go]');
    var base = go ? go.getAttribute('href').split('?')[0] : 'compare.php';
    return base + '?ids=' + list.map(function (p) { return p.id; }).join(',');
  }

  function renderCompare() {
    var list = load();
    document.querySelectorAll('input[data-compare]').forEach(function (cb) {
      cb.checked = list.some(function (p) { return p.id === cb.value; });
    });
    var bar = document.querySelector('[data-compare-bar]');
    if (!bar) return;
    var onComparePage = !!document.querySelector('table.compare');
    bar.hidden = !list.length || onComparePage;
    document.body.classList.toggle('has-compare-bar', !bar.hidden);
    var ul = bar.querySelector('[data-compare-items]');
    ul.innerHTML = '';
    list.forEach(function (p) {
      var li = document.createElement('li');
      var img = document.createElement('img'); img.src = p.image; img.alt = ''; img.width = 40; img.height = 40;
      var span = document.createElement('span'); span.textContent = p.title;
      var x = document.createElement('button'); x.type = 'button'; x.textContent = '×';
      x.setAttribute('aria-label', 'Remove ' + p.title + ' from compare');
      x.addEventListener('click', function () { save(load().filter(function (q) { return q.id !== p.id; })); renderCompare(); });
      li.appendChild(img); li.appendChild(span); li.appendChild(x);
      ul.appendChild(li);
    });
    var go = bar.querySelector('[data-compare-go]');
    go.href = compareUrl(list);
    go.classList.toggle('is-disabled', list.length < 2);
    bar.querySelector('[data-compare-hint]').textContent = list.length < 2 ? 'Add one more to compare' : list.length + ' of ' + MAX;
  }

  function initCompare() {
    document.addEventListener('change', function (e) {
      var cb = e.target;
      if (!cb.matches('input[data-compare]')) return;
      var list = load().filter(function (p) { return p.id !== cb.value; });
      if (cb.checked) {
        if (list.length >= MAX) { cb.checked = false; toast('You can compare up to ' + MAX + ' products. Remove one first.', 'error'); return; }
        list.push({ id: cb.value, title: cb.dataset.title, image: cb.dataset.image });
      }
      save(list);
      renderCompare();
    });
    document.addEventListener('click', function (e) {
      var go = e.target.closest('[data-compare-go]');
      if (go && load().length < 2) { e.preventDefault(); toast('Tick Compare on at least 2 products.', 'info'); return; }
      var rm = e.target.closest('[data-compare-remove]');
      if (rm) {
        var id = rm.dataset.compareRemove;
        var ids = (new URLSearchParams(location.search).get('ids') || '').split(',').filter(function (x) { return x && x !== id; });
        save(load().filter(function (p) { return p.id !== id; }));
        location.search = ids.length ? '?ids=' + ids.join(',') : '';
        return;
      }
      if (e.target.closest('[data-compare-clear]')) {
        save([]);
        if (document.querySelector('table.compare')) location.search = ''; else renderCompare();
      }
    });
    // A shared compare link seeds the list so the ticks match what is on screen.
    var table = document.querySelector('table.compare');
    if (table) {
      var seeded = [];
      table.querySelectorAll('[data-compare-remove]').forEach(function (b) {
        var head = b.closest('.compare__head');
        seeded.push({ id: b.dataset.compareRemove, title: head.querySelector('strong').textContent, image: head.querySelector('img').src });
      });
      save(seeded);
    }
    renderCompare();
    window.addEventListener('storage', function (e) { if (e.key === KEY) renderCompare(); });
  }

  /* ---------------- Bulk order ---------------- */
  function initBulkOrder(form) {
    var rows = form.querySelectorAll('[data-bulk-row]');
    var btns = form.querySelectorAll('[data-bulk-submit]');
    function sync() {
      var lines = 0, units = 0, total = 0;
      rows.forEach(function (r) {
        var q = parseInt(r.querySelector('input').value, 10) || 0;
        if (q < 0) q = 0;
        var line = q * parseFloat(r.dataset.price);
        r.querySelector('[data-line]').textContent = q ? money(line) : '—';
        r.classList.toggle('is-picked', q > 0);
        if (q) { lines++; units += q; total += line; }
      });
      form.querySelector('[data-bulk-lines]').textContent = lines;
      form.querySelector('[data-bulk-units]').textContent = units;
      form.querySelector('[data-bulk-total]').textContent = money(total);
      btns.forEach(function (b) { b.disabled = !lines; });
    }
    form.addEventListener('input', sync);
    sync();
  }

  /* ---------------- Admin quote pricing ---------------- */
  function initQuoteForm(form) {
    var rows = form.querySelectorAll('[data-quote-row]');
    var pct = form.querySelector('[data-quote-pct]');
    var totalEl = form.querySelector('[data-quote-total]');
    var discEl = form.querySelector('[data-quote-discount]');
    function sync() {
      var total = 0, list = 0, complete = true;
      rows.forEach(function (r) {
        var input = r.querySelector('input');
        var qty = parseInt(r.dataset.qty, 10);
        list += qty * parseFloat(r.dataset.list);
        if (!input) return;
        var v = parseFloat(input.value);
        if (isNaN(v) || v <= 0) { complete = false; r.querySelector('[data-line]').textContent = '—'; return; }
        total += v * qty;
        r.querySelector('[data-line]').textContent = money(v * qty);
      });
      if (!totalEl || !rows[0] || !rows[0].querySelector('input')) return;
      totalEl.textContent = complete ? money(total) : '—';
      discEl.textContent = complete && list > 0 ? '(' + Math.round((1 - total / list) * 1000) / 10 + '% below store price)' : '';
    }
    if (pct) pct.addEventListener('input', function () {
      var p = parseFloat(pct.value);
      if (isNaN(p) || p < 0 || p > 50) return;
      rows.forEach(function (r) {
        var input = r.querySelector('input');
        if (input) input.value = Math.round(parseFloat(r.dataset.list) * (100 - p) / 100);
      });
      sync();
    });
    form.addEventListener('input', sync);
    sync();
  }

  /* ---------------- Service forms ---------------- */
  function initService() {
    var radios = document.querySelectorAll('[data-toggle-source]');
    function syncSource() {
      var val = (document.querySelector('[data-toggle-source]:checked') || {}).value;
      document.querySelectorAll('[data-source]').forEach(function (box) {
        var on = box.dataset.source === val;
        box.hidden = !on;
        box.querySelectorAll('input, select').forEach(function (el) { el.disabled = !on; });
      });
    }
    radios.forEach(function (r) { r.addEventListener('change', syncSource); });
    if (radios.length) syncSource();

    var item = document.querySelector('[data-install-item]');
    if (item) item.addEventListener('change', function () {
      var opt = item.selectedOptions[0];
      var a = document.querySelector('[data-install-address]'), p = document.querySelector('[data-install-phone]');
      if (a && opt.dataset.address) a.value = opt.dataset.address;
      if (p && opt.dataset.phone) p.value = opt.dataset.phone;
    });
  }

  /* ---------------- Misc ---------------- */
  function initMisc() {
    // Buttons that need their own confirmation (e.g. "Decline" inside a bigger form).
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-confirm-click]');
      if (b && !window.confirm(b.dataset.confirmClick)) e.preventDefault();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initWishlist();
    initCompare();
    document.querySelectorAll('form[data-bulk-order]').forEach(initBulkOrder);
    document.querySelectorAll('form[data-quote-form]').forEach(initQuoteForm);
    initService();
    initMisc();
  });
})();

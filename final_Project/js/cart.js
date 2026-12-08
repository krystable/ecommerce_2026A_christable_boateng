/* =====================================================================
   cart.js — async cart updates without a full page reload.
   Every form still works without JavaScript (normal POST + redirect).
   ===================================================================== */
(function () {
  'use strict';

  function toast(msg, type) { if (window.HS && HS.toast) HS.toast(msg, type); }

  function post(form) {
    return fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (res) {
      return res.json().catch(function () { throw new Error('Unexpected response'); });
    });
  }

  function setCount(n) {
    document.querySelectorAll('[data-cart-count]').forEach(function (b) {
      b.textContent = n;
      b.hidden = !n;
      b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump');
    });
  }

  function setTotals(t) {
    if (!t) return;
    var map = { subtotal: '[data-subtotal]', delivery: '[data-delivery]', total: '[data-total]' };
    Object.keys(map).forEach(function (k) {
      var el = document.querySelector(map[k]);
      if (el) el.textContent = t[k];
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    // Quantity steppers (+ / −)
    document.querySelectorAll('[data-qty-stepper]').forEach(function (wrap) {
      var input = wrap.querySelector('input');
      wrap.querySelectorAll('[data-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var min = parseInt(input.min || '1', 10), max = parseInt(input.max || '99', 10);
          var v = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + parseInt(btn.dataset.step, 10)));
          if (String(v) !== input.value) {
            input.value = v;
            input.dispatchEvent(new Event('change', { bubbles: true }));
          }
        });
      });
    });

    // Add to cart
    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form.matches('[data-add-to-cart]')) return;
      if (e.submitter && e.submitter.hasAttribute('data-no-ajax')) return; // "Buy now" does a normal POST
      e.preventDefault();
      var btn = e.submitter || form.querySelector('button[type=submit]');
      if (btn) btn.classList.add('is-loading');
      post(form).then(function (data) {
        if (data.count !== undefined) setCount(data.count);
        toast(data.message, data.ok ? 'success' : 'error');
        if (data.ok && btn) {
          btn.classList.add('is-added');
          setTimeout(function () { btn.classList.remove('is-added'); }, 1600);
        }
      }).catch(function () {
        form.submit();
      }).finally(function () {
        if (btn) btn.classList.remove('is-loading');
      });
    });

    // Cart page: quantity changes
    var timers = {};
    document.querySelectorAll('form[data-update-qty]').forEach(function (form) {
      var input = form.querySelector('input[name=qty]');
      var row = form.closest('[data-cart-item]');
      input.addEventListener('change', function () {
        clearTimeout(timers[row.dataset.cartItem]);
        timers[row.dataset.cartItem] = setTimeout(function () {
          post(form).then(function (data) {
            if (!data.ok) toast(data.message, 'error');
            if (data.qty === 0) { window.location.reload(); return; }
            input.value = data.qty;
            var line = row.querySelector('[data-line-total]');
            if (line && data.line) line.textContent = data.line;
            setTotals(data.totals);
            setCount(data.count);
          }).catch(function () { form.submit(); });
        }, 350);
      });
      form.addEventListener('submit', function (e) { e.preventDefault(); input.dispatchEvent(new Event('change')); });
    });

    // Cart page: remove item
    document.querySelectorAll('form[data-remove-item]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var row = form.closest('[data-cart-item]');
        post(form).then(function (data) {
          setCount(data.count);
          setTotals(data.totals);
          row.classList.add('is-removing');
          setTimeout(function () {
            row.remove();
            if (!document.querySelector('[data-cart-item]')) window.location.reload();
          }, 200);
          toast(data.message, 'success');
        }).catch(function () { form.submit(); });
      });
    });
  });
})();

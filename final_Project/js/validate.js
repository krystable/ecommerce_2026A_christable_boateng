/* =====================================================================
   validate.js — client-side form validation with regular expressions.
   Mirrors the server-side rules in controllers/*.php (the server always
   re-validates; this is only for fast feedback).
   Usage: <form data-validate>  +  <input data-rule="email"> etc.
   ===================================================================== */
(function () {
  'use strict';

  var RX = {
    name:     /^[A-Za-zÀ-ÿ' .-]{2,100}$/,
    email:    /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/,
    password: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/,
    phone:    /^(\+233|0)[235][0-9]{8}$/,
    place:    /^[A-Za-zÀ-ÿ' .-]{2,60}$/,
    address:  /^.{5,255}$/,
    taxonomy: /^[A-Za-z0-9&'(),. -]{2,100}$/,
    title:    /^.{3,200}$/,
    price:    /^\d{1,8}(\.\d{1,2})?$/,
    integer:  /^\d{1,6}$/
  };

  var MESSAGES = {
    required: 'This field is required.',
    name:     'Letters only, 2–100 characters.',
    email:    'Enter a valid email address, e.g. ama@example.com',
    password: 'At least 8 characters with upper & lower case letters, a number and a symbol.',
    match:    'Passwords do not match.',
    phone:    'Enter a Ghana number, e.g. 0244123456 or +233244123456.',
    place:    'Letters only, 2–60 characters.',
    address:  'Enter at least 5 characters.',
    taxonomy: '2–100 characters: letters, numbers, spaces, & . , - only.',
    title:    'Title must be 3–200 characters.',
    price:    'Enter a price like 4599 or 4599.99',
    integer:  'Enter a whole number.',
    image:    'Choose a JPG, PNG, WEBP or GIF under 3 MB.',
    delete:   'Type DELETE in capital letters.'
  };

  function isHidden(el) {
    return el.disabled || el.closest('[hidden]') || el.offsetParent === null && el.type !== 'hidden' && getComputedStyle(el).position !== 'fixed';
  }

  function check(el) {
    var rule = el.dataset.rule;
    if (!rule || isHidden(el)) return '';
    var value = el.type === 'file' ? '' : String(el.value || '').trim();
    if (rule === 'phone') value = value.replace(/[\s-]/g, '');

    if (el.type === 'file') {
      var f = el.files && el.files[0];
      if (!f) return el.required ? MESSAGES.required : '';
      return (/^image\/(jpeg|png|webp|gif)$/.test(f.type) && f.size <= 3 * 1024 * 1024) ? '' : MESSAGES.image;
    }
    if (value === '') return el.required ? MESSAGES.required : '';
    if (rule === 'required') return '';
    if (rule === 'match') {
      var other = document.getElementById(el.dataset.match);
      return other && other.value === el.value ? '' : MESSAGES.match;
    }
    if (rule === 'delete') return value === 'DELETE' ? '' : MESSAGES.delete;
    if (rule === 'price' && parseFloat(value) <= 0) return MESSAGES.price;
    return RX[rule] && !RX[rule].test(value) ? MESSAGES[rule] : '';
  }

  function show(el, msg) {
    var field = el.closest('.field');
    if (!field) return;
    var out = field.querySelector('.field__error');
    field.classList.toggle('has-error', !!msg);
    field.classList.toggle('is-valid', !msg && String(el.value || '').trim() !== '' && el.type !== 'file');
    if (out) out.textContent = msg;
    el.setAttribute('aria-invalid', msg ? 'true' : 'false');
  }

  function validateForm(form) {
    var firstBad = null;
    form.querySelectorAll('[data-rule]').forEach(function (el) {
      var msg = check(el);
      show(el, msg);
      if (msg && !firstBad) firstBad = el;
    });
    if (firstBad) firstBad.focus();
    return !firstBad;
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
      form.querySelectorAll('[data-rule]').forEach(function (el) {
        var evt = (el.tagName === 'SELECT' || el.type === 'file') ? 'change' : 'blur';
        el.addEventListener(evt, function () { show(el, check(el)); });
        el.addEventListener('input', function () {
          if (el.closest('.field.has-error')) show(el, check(el));
        });
      });
    });

    // Validation + confirmation on submit (capture phase so it runs before cart.js).
    document.addEventListener('submit', function (e) {
      var form = e.target;
      var submitter = e.submitter;
      var skip = submitter && submitter.hasAttribute('data-skip-validate');
      if (form.matches('[data-validate]') && !skip && !validateForm(form)) {
        e.preventDefault();
        e.stopImmediatePropagation();
        return;
      }
      if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
        e.stopImmediatePropagation();
        return;
      }
      if (!e.defaultPrevented && submitter && submitter.classList.contains('btn') && !form.matches('[data-add-to-cart]')) {
        setTimeout(function () { submitter.classList.add('is-loading'); }, 0);
      }
    }, true);

    // Show / hide password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var input = document.getElementById(btn.dataset.togglePassword);
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Hide' : 'Show';
      });
    });

    // Auto-submitting selects and checkboxes (sort, filters, order status)
    document.querySelectorAll('[data-autosubmit]').forEach(function (sel) {
      sel.addEventListener('change', function () { sel.form.requestSubmit ? sel.form.requestSubmit() : sel.form.submit(); });
    });

    // Payment page: only ask for a MoMo number for mobile money methods
    var momo = document.querySelector('[data-momo-field]');
    if (momo) {
      var sync = function () {
        var checked = document.querySelector('input[name="method"]:checked');
        momo.hidden = checked && checked.value === 'card';
      };
      document.querySelectorAll('input[name="method"]').forEach(function (r) { r.addEventListener('change', sync); });
      sync();
    }
  });

  // Small shared UI helpers used by cart.js and inline scripts
  window.HS = window.HS || {};
  window.HS.toast = function (message, type) {
    var stack = document.querySelector('[data-toasts]');
    if (!stack) return;
    var t = document.createElement('div');
    t.className = 'toast toast--' + (type || 'success');
    t.setAttribute('role', 'status');
    t.textContent = message;
    var close = document.createElement('button');
    close.type = 'button'; close.className = 'toast__close'; close.setAttribute('aria-label', 'Dismiss'); close.textContent = '×';
    t.appendChild(close);
    stack.appendChild(t);
    autoDismiss(t);
  };

  function autoDismiss(t) {
    setTimeout(function () {
      t.classList.add('is-leaving');
      setTimeout(function () { t.remove(); }, 300);
    }, 4500);
  }

  document.addEventListener('click', function (e) {
    if (e.target.classList.contains('toast__close')) e.target.parentElement.remove();
  });
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toast').forEach(autoDismiss);
  });
})();

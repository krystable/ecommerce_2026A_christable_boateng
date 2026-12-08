/* =====================================================================
   site.js: presentation behaviour (carousel, product rails, countdown,
   tabs, header menus). Pages stay usable without it.
   ===================================================================== */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------------- Hero carousel ---------------- */
  function initCarousel(root) {
    var slides = root.querySelectorAll('.hero__slide');
    var dots = root.querySelectorAll('[data-dot]');
    if (slides.length < 2) return;
    var index = 0, timer = null, DELAY = 6000;

    function show(i) {
      index = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) {
        s.classList.toggle('is-active', n === index);
        s.setAttribute('aria-hidden', n === index ? 'false' : 'true');
        s.querySelectorAll('a, button').forEach(function (el) { el.tabIndex = n === index ? 0 : -1; });
      });
      dots.forEach(function (d, n) {
        d.classList.toggle('is-active', n === index);
        d.setAttribute('aria-selected', n === index ? 'true' : 'false');
      });
      root.style.setProperty('--hero-delay', DELAY + 'ms');
    }
    function play() { if (reduceMotion) return; stop(); timer = setInterval(function () { show(index + 1); }, DELAY); root.classList.add('is-playing'); }
    function stop() { clearInterval(timer); root.classList.remove('is-playing'); }

    root.querySelector('[data-prev]').addEventListener('click', function () { show(index - 1); play(); });
    root.querySelector('[data-next]').addEventListener('click', function () { show(index + 1); play(); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.dataset.dot); play(); }); });
    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', play);
    root.addEventListener('focusin', stop);

    // Swipe on touch screens
    var startX = null;
    root.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (startX === null) return;
      var dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 40) { show(index + (dx < 0 ? 1 : -1)); play(); }
      startX = null;
    });

    show(0);
    play();
  }

  /* ---------------- Horizontal product rails ---------------- */
  function initRail(root) {
    var track = root.querySelector('.rail__track');
    var prev = root.querySelector('[data-rail-prev]');
    var next = root.querySelector('[data-rail-next]');
    function step() { return Math.max(240, track.clientWidth * 0.8); }
    function update() {
      prev.disabled = track.scrollLeft <= 4;
      next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
    }
    prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: reduceMotion ? 'auto' : 'smooth' }); });
    next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: reduceMotion ? 'auto' : 'smooth' }); });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  }

  /* ---------------- Countdown ---------------- */
  function initCountdown(root) {
    var end = new Date(root.dataset.countdown).getTime();
    if (isNaN(end)) return;
    var el = { d: root.querySelector('[data-d]'), h: root.querySelector('[data-h]'), m: root.querySelector('[data-m]'), s: root.querySelector('[data-s]') };
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
      var left = Math.max(0, Math.floor((end - Date.now()) / 1000));
      el.d.textContent = Math.floor(left / 86400);
      el.h.textContent = pad(Math.floor(left % 86400 / 3600));
      el.m.textContent = pad(Math.floor(left % 3600 / 60));
      el.s.textContent = pad(left % 60);
    }
    tick();
    setInterval(tick, 1000);
  }

  /* ---------------- Tabs ---------------- */
  function initTabs(root) {
    var tabs = root.querySelectorAll('[role=tab]');
    function select(tab) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) panel.hidden = !on;
      });
    }
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { select(t); });
      t.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        var n = tabs[(i + d + tabs.length) % tabs.length];
        select(n); n.focus();
      });
    });
    // Panels marked data-hide are only hidden once JS is running, so no-JS users see everything.
    root.querySelectorAll('[data-hide]').forEach(function (p) { p.hidden = true; });
    var active = root.querySelector('[role=tab].is-active') || tabs[0];
    // Deep links such as #reviews open the tab that holds them.
    if (location.hash) {
      var target = document.getElementById(location.hash.slice(1));
      var panel = target && target.closest('[role=tabpanel]');
      var owner = panel && root.querySelector('[aria-controls="' + panel.id + '"]');
      if (owner) active = owner;
    }
    if (active) select(active);
    document.querySelectorAll('[data-open-tab]').forEach(function (link) {
      link.addEventListener('click', function () {
        var t = document.getElementById(link.dataset.openTab);
        if (t && root.contains(t)) { select(t); root.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' }); }
      });
    });
  }

  /* ---------------- Header popovers (search, mobile menu) ---------------- */
  function initPopovers() {
    var pops = document.querySelectorAll('details[data-dismissable]');
    pops.forEach(function (d) {
      d.addEventListener('toggle', function () {
        if (!d.open) return;
        pops.forEach(function (o) { if (o !== d) o.open = false; });
        var input = d.querySelector('input[type=search]');
        if (input) setTimeout(function () { input.focus(); input.select(); }, 30);
        document.body.classList.toggle('menu-open', d.classList.contains('mnav'));
      });
    });
    document.addEventListener('click', function (e) {
      pops.forEach(function (d) {
        if (d.open && !d.contains(e.target)) { d.open = false; document.body.classList.remove('menu-open'); }
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      pops.forEach(function (d) {
        if (d.open) { d.open = false; d.querySelector('summary').focus(); }
      });
      document.body.classList.remove('menu-open');
    });
  }

  /* ---------------- Header shadow on scroll ---------------- */
  function initHeader() {
    var header = document.querySelector('[data-header]');
    if (!header) return;
    function onScroll() { header.classList.toggle('is-scrolled', window.scrollY > 8); }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------------- Footer: accordions on small screens, newsletter ---------------- */
  function initFooter() {
    var cols = document.querySelectorAll('[data-fcol]');
    if (cols.length && window.matchMedia) {
      var mq = window.matchMedia('(max-width: 860px)');
      var sync = function () { cols.forEach(function (d) { d.open = !mq.matches; }); };
      sync();
      if (mq.addEventListener) mq.addEventListener('change', sync);
    }

    var form = document.querySelector('[data-newsletter]');
    if (!form) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var say = function (m, t) { if (window.HS && HS.toast) HS.toast(m, t); else alert(m); };
      var channel = e.submitter ? e.submitter.value : 'email';
      var field = channel === 'whatsapp' ? form.phone : form.email;
      var value = field.value.trim();
      var ok = channel === 'whatsapp'
        ? /^0?\d{9}$/.test(value.replace(/[\s-]/g, ''))
        : /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
      if (!ok) {
        say(channel === 'whatsapp' ? 'Enter a valid Ghana number, e.g. 024 123 4567.' : 'Enter a valid email address.', 'error');
        field.focus();
        return;
      }
      if (!form.consent.checked) { say('Please tick the box to agree to receive offers.', 'error'); return; }
      say('Thanks! You\'re on the list. (Demo only: sign-ups are not stored in this course project.)', 'success');
      form.reset();
    });
  }

  /* ---------------- Admin: select rows for bulk actions ---------------- */
  function initBulk(form) {
    var all = document.querySelector('[data-select-all]');
    var items = Array.prototype.slice.call(document.querySelectorAll('[data-select-item][form="' + form.id + '"]'));
    var count = form.querySelector('[data-bulk-count]');
    var btns = form.querySelectorAll('[data-bulk-btn]');
    function sync() {
      var n = items.filter(function (i) { return i.checked; }).length;
      items.forEach(function (i) { var tr = i.closest('tr'); if (tr) tr.classList.toggle('is-selected', i.checked); });
      if (count) count.textContent = n ? n + ' selected' : 'Tick products below';
      btns.forEach(function (b) { b.disabled = n === 0; });
      form.classList.toggle('has-selection', n > 0);
      if (all) { all.checked = n > 0 && n === items.length; all.indeterminate = n > 0 && n < items.length; }
    }
    if (all) all.addEventListener('change', function () { items.forEach(function (i) { i.checked = all.checked; }); sync(); });
    items.forEach(function (i) { i.addEventListener('change', sync); });
    form.addEventListener('submit', function (e) {
      var mode = e.submitter ? e.submitter.value : '';
      var pct = form.percent ? form.percent.value.trim() : '';
      if (mode === 'apply' && !/^\d{1,2}$/.test(pct) || mode === 'apply' && (+pct < 1 || +pct > 90)) {
        e.preventDefault();
        if (window.HS && HS.toast) HS.toast('Enter a discount between 1 and 90 percent.', 'error');
        form.percent.focus();
      }
    });
    sync();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-bulk]').forEach(initBulk);
    document.querySelectorAll('[data-carousel]').forEach(initCarousel);
    document.querySelectorAll('[data-rail]').forEach(initRail);
    document.querySelectorAll('[data-countdown]').forEach(initCountdown);
    document.querySelectorAll('[data-tabs]').forEach(initTabs);
    initPopovers();
    initHeader();
    initFooter();
  });
})();

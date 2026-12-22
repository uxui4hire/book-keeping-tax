(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  // mobile menu
  var top = $('.top'), mb = $('.menu-btn');
  function setMenu(o) {
    if (!top) return;
    top.classList.toggle('open', o); document.body.classList.toggle('menu-open', o);
    if (mb) mb.setAttribute('aria-expanded', o ? 'true' : 'false');
  }
  if (mb) {
    mb.addEventListener('click', function () { setMenu(!top.classList.contains('open')); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
    $$('#site-menu a').forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
    window.addEventListener('resize', function () { if (window.innerWidth > 1060) setMenu(false); });
  }

  // scroll reveal: tag content blocks site-wide, stagger siblings
  var groups = [
    ['.sec-head, .sec .center, .ph .wrap > *, .prose > h2', ''],
    ['.lc, .step, .plan, .card, .faq details, .svc', ''],
    ['.states a', 'rv-s'],
    ['.cities, .cta-band, .prose > p, .prose > ul', '']
  ];
  var tagged = [];
  groups.forEach(function (g) {
    $$(g[0]).forEach(function (el) {
      if (el.closest('.hero, .dash, .top, .foot') || el.classList.contains('rv')) return;
      el.classList.add('rv'); if (g[1]) el.classList.add(g[1]);
      tagged.push(el);
    });
  });
  $$('.rv').forEach(function (el) {
    var sib = el.parentNode ? [].indexOf.call(el.parentNode.children, el) : 0;
    var step = el.matches('.states a') ? 18 : 70;
    el.style.transitionDelay = (Math.min(sib, 10) * step) + 'ms';
  });
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.01 });
    $$('.rv').forEach(function (el) {
      // anything already on screen at load shows immediately
      var r = el.getBoundingClientRect();
      if (r.top < window.innerHeight * 0.92) { el.style.transitionDelay = '0ms'; el.classList.add('in'); } else io.observe(el);
    });
  } else { $$('.rv').forEach(function (el) { el.classList.add('in'); }); }

  // header state, reading progress, hero parallax
  var bar = $('.progress'), hero = $('.hero'), art = $('.hero-art'), ticking = false;
  function onScroll() {
    var y = window.pageYOffset, h = document.documentElement.scrollHeight - window.innerHeight;
    if (top) top.classList.toggle('scrolled', y > 8);
    if (bar) bar.style.setProperty('--p', h > 0 ? Math.min(1, y / h).toFixed(4) : 0);
    if (art && !reduce && y < 900) art.style.transform = 'translate3d(0,' + (y * 0.12).toFixed(1) + 'px,0)';
    ticking = false;
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();
  // pause the hero's idle motion when it is off screen
  if (hero && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { hero.classList.toggle('paused', !es[0].isIntersecting); }).observe(hero);
  }

  // location autocomplete
  $$('input[data-ac]').forEach(function (inp) {
    var box = document.createElement('div'); box.className = 'ac'; box.hidden = true; box.setAttribute('role', 'listbox');
    inp.parentNode.appendChild(box); inp.setAttribute('autocomplete', 'off');
    var timer, items = [], idx = -1;
    function close() { box.hidden = true; idx = -1; }
    function pick(v) { inp.value = v; close(); }
    function draw() {
      box.innerHTML = '';
      items.forEach(function (it, i) {
        var b = document.createElement('button'); b.type = 'button'; b.textContent = it.label; b.setAttribute('role', 'option');
        if (i === idx) b.className = 'on';
        b.addEventListener('mousedown', function (e) { e.preventDefault(); pick(it.value); });
        box.appendChild(b);
      });
      box.hidden = !items.length;
    }
    inp.addEventListener('input', function () {
      clearTimeout(timer);
      var q = inp.value.trim();
      if (q.length < 2) { items = []; draw(); return; }
      timer = setTimeout(function () {
        fetch('/api/places?q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (d) { items = d || []; idx = -1; draw(); }).catch(function () {});
      }, 140);
    });
    inp.addEventListener('keydown', function (e) {
      if (box.hidden) return;
      if (e.key === 'ArrowDown') { idx = Math.min(items.length - 1, idx + 1); draw(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { idx = Math.max(0, idx - 1); draw(); e.preventDefault(); }
      else if (e.key === 'Enter' && idx >= 0) { pick(items[idx].value); e.preventDefault(); }
      else if (e.key === 'Escape') close();
    });
    inp.addEventListener('blur', function () { setTimeout(close, 120); });
  });

  // "use my location"
  $$('[data-geo]').forEach(function (b) {
    if (!('geolocation' in navigator)) { b.hidden = true; return; }
    b.addEventListener('click', function () {
      b.disabled = true;
      navigator.geolocation.getCurrentPosition(function (p) {
        location.href = '/search?lat=' + p.coords.latitude.toFixed(4) + '&lon=' + p.coords.longitude.toFixed(4) + (b.dataset.geo ? '&service=' + b.dataset.geo : '');
      }, function () { b.disabled = false; }, { timeout: 8000 });
    });
  });

  // service-area toggle on listing forms
  $$('[name=service_area]').forEach(function (r) {
    r.addEventListener('change', function () {
      var v = $('[name=service_area]:checked').value;
      $$('[data-when]').forEach(function (el) { el.hidden = el.dataset.when.split(' ').indexOf(v) < 0; });
    });
  });

  // confirm buttons
  $$('[data-confirm]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!window.confirm(b.dataset.confirm)) e.preventDefault(); });
  });
})();

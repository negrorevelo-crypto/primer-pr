/* Revelco Digital — language, menu, device carousel, project carousel, reveal, contact form. */
(function () {
  'use strict';
  var EN = window.RD_EN || {};
  var MSG = window.RD_MSG || { es: {}, en: {} };
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var lang = window.RD_LANG || 'es';
  var esTitle = document.title;

  /* ---------- Language ---------- */
  function applyLang(next, animate) {
    lang = next;
    document.documentElement.lang = next;
    document.querySelectorAll('[data-i18n]').forEach(function (el) {
      var k = el.getAttribute('data-i18n');
      if (el.dataset.es === undefined) el.dataset.es = el.innerHTML;
      el.innerHTML = next === 'en' && EN[k] ? EN[k] : el.dataset.es;
    });
    [['data-i18n-alt', 'alt'], ['data-i18n-ph', 'placeholder'], ['data-i18n-aria', 'aria-label']].forEach(function (p) {
      document.querySelectorAll('[' + p[0] + ']').forEach(function (el) {
        var k = el.getAttribute(p[0]);
        var store = 'es' + p[1].replace(/[^a-z]/g, '');
        if (el.dataset[store] === undefined) el.dataset[store] = el.getAttribute(p[1]) || '';
        el.setAttribute(p[1], next === 'en' && EN[k] ? EN[k] : el.dataset[store]);
      });
    });
    document.querySelectorAll('.lang button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.lang === next)); });
    var hidden = document.querySelector('input[name="lang"]');
    if (hidden) hidden.value = next;
    document.title = next === 'en' ? EN.title : esTitle;
    updateNow();
    if (animate && !reduce) {
      document.body.classList.remove('relang'); void document.body.offsetWidth; document.body.classList.add('relang');
      setTimeout(function () { document.body.classList.remove('relang'); }, 400);
    }
  }
  document.querySelectorAll('.lang button').forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.dataset.lang === lang) return;
      try { localStorage.setItem('rd-lang', b.dataset.lang); } catch (e) {}
      applyLang(b.dataset.lang, true);
    });
  });

  /* ---------- Header ---------- */
  var top = document.querySelector('.top');
  var onScroll = function () { top.classList.toggle('is-stuck', window.scrollY > 8); };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  var menuBtn = document.querySelector('.menu-btn');
  var nav = document.getElementById('nav');
  function setMenu(open) {
    nav.classList.toggle('is-open', open);
    menuBtn.setAttribute('aria-expanded', String(open));
    menuBtn.querySelector('use').setAttribute('href', open ? '#i-close' : '#i-menu');
  }
  menuBtn.addEventListener('click', function () { setMenu(!nav.classList.contains('is-open')); });
  nav.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && nav.classList.contains('is-open')) { setMenu(false); menuBtn.focus(); } });

  /* Active section in the nav */
  if ('IntersectionObserver' in window) {
    var links = {};
    nav.querySelectorAll('a').forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        var a = links[en.target.id];
        if (!a) return;
        if (en.isIntersecting) {
          Object.keys(links).forEach(function (k) { links[k].removeAttribute('aria-current'); });
          a.setAttribute('aria-current', 'true');
        }
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    Object.keys(links).forEach(function (id) { var s = document.getElementById(id); if (s) spy.observe(s); });
  }

  /* ---------- Hero devices: cycle real projects ---------- */
  var names = [
    { es: 'Chelart Construction', en: 'Chelart Construction' },
    { es: 'Revelco S.A.S.', en: 'Revelco S.A.S.' },
    { es: 'Akkos Arquitectura', en: 'Akkos Arquitectura' },
    { es: 'Tinto o Miedo', en: 'Tinto o Miedo' },
    { es: 'Charlie & Co.', en: 'Charlie & Co.' },
    { es: 'ATuRitmo', en: 'ATuRitmo' },
    { es: 'Radar BMC–SECOP', en: 'Radar BMC–SECOP' },
    { es: 'Portal de entrenamiento bursátil', en: 'Trading training portal' }
  ];
  var slide = 0;
  function updateNow() {
    var el = document.querySelector('[data-now]');
    if (el) el.textContent = names[slide][lang];
  }
  function show(i) {
    slide = i;
    ['.screen img', '.phone-screen img'].forEach(function (sel) {
      document.querySelectorAll(sel).forEach(function (img, n) { img.classList.toggle('is-on', n === i); });
    });
    updateNow();
  }
  if (!reduce) {
    var heroVisible = true;
    var hero = document.querySelector('.hero');
    if ('IntersectionObserver' in window) new IntersectionObserver(function (e) { heroVisible = e[0].isIntersecting; }).observe(hero);
    setInterval(function () { if (heroVisible && !document.hidden) show((slide + 1) % names.length); }, 5000);
  }

  /* ---------- Project carousel ---------- */
  var car = document.querySelector('.carousel');
  var dotsBox = document.querySelector('.dots');
  var prev = document.querySelector('[data-car="prev"]');
  var next = document.querySelector('[data-car="next"]');
  if (car) {
    var cards = Array.prototype.slice.call(car.children);
    cards.forEach(function () { dotsBox.appendChild(document.createElement('i')); });
    var step = function () { return cards[1] ? cards[1].offsetLeft - cards[0].offsetLeft : car.clientWidth; };
    var sync = function () {
      var i = Math.round(car.scrollLeft / step());
      dotsBox.querySelectorAll('i').forEach(function (d, n) { d.classList.toggle('on', n === i); });
      prev.disabled = car.scrollLeft <= 2;
      next.disabled = car.scrollLeft + car.clientWidth >= car.scrollWidth - 2;
    };
    prev.addEventListener('click', function () { car.scrollBy({ left: -step(), behavior: reduce ? 'auto' : 'smooth' }); });
    next.addEventListener('click', function () { car.scrollBy({ left: step(), behavior: reduce ? 'auto' : 'smooth' }); });
    car.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); next.click(); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); prev.click(); }
    });
    car.addEventListener('scroll', function () { window.requestAnimationFrame(sync); }, { passive: true });
    window.addEventListener('resize', sync);
    sync();
  }

  /* ---------- Reveal once ---------- */
  var reveals = document.querySelectorAll('.reveal');
  if (reduce || !('IntersectionObserver' in window)) {
    reveals.forEach(function (el) { el.classList.add('is-in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
    }, { threshold: 0.15, rootMargin: '0px 0px -6% 0px' });
    reveals.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 60 + 'ms'; io.observe(el); });
  }

  /* ---------- Contact form ---------- */
  var form = document.querySelector('.form');
  if (form) {
    var status = form.querySelector('.status');
    var btn = form.querySelector('button[type="submit"]');
    var say = function (key, cls) { status.textContent = (MSG[lang] || MSG.es)[key]; status.className = 'status' + (cls ? ' ' + cls : ''); };
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = [];
      ['name', 'email', 'message'].forEach(function (n) {
        var f = form.elements[n];
        var v = f.value.trim();
        var ok = v !== '' && (n !== 'email' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v));
        f.setAttribute('aria-invalid', ok ? 'false' : 'true');
        if (!ok) bad.push(f);
      });
      if (bad.length) { say('invalid', 'is-error'); bad[0].focus(); return; }
      say('sending');
      btn.disabled = true;
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error('send'); }); })
        .then(function () { say('ok', 'is-ok'); form.reset(); form.elements.lang.value = lang; })
        .catch(function () { say('err', 'is-error'); })
        .finally(function () { btn.disabled = false; });
    });
    form.addEventListener('input', function (e) {
      if (e.target.getAttribute('aria-invalid') === 'true' && e.target.value.trim()) e.target.setAttribute('aria-invalid', 'false');
    });
  }

  applyLang(lang, false);
})();

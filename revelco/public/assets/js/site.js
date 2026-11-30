/* Revelco — drawing motion, language switch, project brief. */
(function () {
  'use strict';
  var ES = window.REVELCO_ES || {};
  var EN_MSG = window.REVELCO_EN_MSG || {};
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var lang = window.REVELCO_LANG || 'en';
  var enTitle = document.title;

  function t(key) {
    if (lang === 'es' && ES[key]) return ES[key];
    return EN_MSG[key] || key;
  }

  /* ---------- Language ---------- */
  function applyLang(next, animate) {
    lang = next;
    document.documentElement.lang = next;
    document.querySelectorAll('[data-i18n]').forEach(function (el) {
      var key = el.getAttribute('data-i18n');
      if (el.dataset.en === undefined) el.dataset.en = el.innerHTML;
      el.innerHTML = next === 'es' && ES[key] ? ES[key] : el.dataset.en;
    });
    [['data-i18n-alt', 'alt'], ['data-i18n-ph', 'placeholder'], ['data-i18n-aria', 'aria-label']].forEach(function (pair) {
      document.querySelectorAll('[' + pair[0] + ']').forEach(function (el) {
        var key = el.getAttribute(pair[0]);
        var store = 'en' + pair[1].replace(/[^a-z]/g, '');
        if (el.dataset[store] === undefined) el.dataset[store] = el.getAttribute(pair[1]) || '';
        el.setAttribute(pair[1], next === 'es' && ES[key] ? ES[key] : el.dataset[store]);
      });
    });
    document.querySelectorAll('.lang button').forEach(function (b) {
      b.setAttribute('aria-pressed', String(b.dataset.lang === next));
    });
    var hidden = document.querySelector('input[name="lang"]');
    if (hidden) hidden.value = next;
    document.title = next === 'es' ? ES.title : enTitle;
    updateSlideName();
    if (animate && !reduce) {
      document.body.classList.remove('relettering');
      void document.body.offsetWidth;
      document.body.classList.add('relettering');
      setTimeout(function () { document.body.classList.remove('relettering'); }, 500);
    }
  }
  document.querySelectorAll('.lang button').forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.dataset.lang === lang) return;
      try { localStorage.setItem('revelco-lang', b.dataset.lang); } catch (e) {}
      applyLang(b.dataset.lang, true);
    });
  });

  /* ---------- Hero: draw, then build ---------- */
  var hero = document.querySelector('.hero');
  var slides = [
    { name: 'Chelart Construction', url: 'chelart.com' },
    { name: 'SumaRitmo', url: 'SumaRitmo' },
    { name: 'Broker training portal', es: 'Portal de corredores', url: 'Calibrador · Revelco' }
  ];
  var current = 0;
  var timer = null;
  var heroVisible = true;

  function updateSlideName() {
    var nameEl = document.querySelector('[data-slide-name]');
    var urlEl = document.querySelector('.chrome .url');
    var s = slides[current];
    if (nameEl) nameEl.textContent = lang === 'es' && s.es ? s.es : s.name;
    if (urlEl) urlEl.textContent = s.url;
  }

  function show(index) {
    var prev = current;
    current = index;
    document.querySelectorAll('.hero .fill img').forEach(function (img) {
      var n = Number(img.dataset.slide);
      img.classList.remove('is-out');
      if (n === prev && prev !== index) { img.classList.remove('is-on'); img.classList.add('is-out'); }
      if (n === index) img.classList.add('is-on');
      else if (n !== prev) img.classList.remove('is-on');
    });
    updateSlideName();
  }

  function cycle() {
    clearInterval(timer);
    if (reduce) return;
    timer = setInterval(function () {
      if (!heroVisible || document.hidden) return;
      show((current + 1) % slides.length);
    }, 5200);
  }

  if (hero) {
    var drawing = hero.querySelector('.drawing');
    if (drawing) drawing.classList.add('draw');
    if (reduce) {
      hero.classList.add('is-drawn', 'is-built');
      if (drawing) drawing.classList.add('is-drawn');
      show(0);
    } else {
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          if (drawing) drawing.classList.add('is-drawn');
          setTimeout(function () { hero.classList.add('is-built'); show(0); cycle(); }, 1250);
        });
      });
    }
    if ('IntersectionObserver' in window) {
      var bar = document.querySelector('.bar');
      var tb = hero.querySelector('.titleblock');
      new IntersectionObserver(function (entries) { heroVisible = entries[0].isIntersecting; }).observe(hero);
      if (bar && tb) new IntersectionObserver(function (entries) { bar.classList.toggle('show-lang', !entries[0].isIntersecting); }).observe(tb);
    }

    /* Crosshair + coordinates in the title block */
    var xEl = hero.querySelector('[data-x]');
    var yEl = hero.querySelector('[data-y]');
    if (window.matchMedia('(pointer: fine)').matches) {
      var raf = 0;
      hero.addEventListener('pointermove', function (e) {
        if (raf) return;
        raf = requestAnimationFrame(function () {
          raf = 0;
          var r = hero.getBoundingClientRect();
          var x = Math.max(0, Math.round(e.clientX - r.left));
          var y = Math.max(0, Math.round(e.clientY - r.top));
          hero.style.setProperty('--cx', x + 'px');
          hero.style.setProperty('--cy', y + 'px');
          if (xEl) xEl.textContent = String(x).padStart(4, '0');
          if (yEl) yEl.textContent = String(y).padStart(4, '0');
        });
      });
      hero.addEventListener('pointerenter', function () { hero.classList.add('is-aiming'); });
      hero.addEventListener('pointerleave', function () { hero.classList.add('is-leaving'); hero.classList.remove('is-aiming'); });
    }
  }

  /* ---------- Revision clouds for pending sheets ---------- */
  function cloudPath(w, h, r) {
    var d = '';
    function edge(x1, y1, x2, y2) {
      var len = Math.hypot(x2 - x1, y2 - y1);
      var n = Math.max(2, Math.round(len / (r * 2)));
      for (var i = 1; i <= n; i++) {
        var x = x1 + (x2 - x1) * i / n;
        var y = y1 + (y2 - y1) * i / n;
        d += ' A ' + r + ' ' + r + ' 0 0 1 ' + x.toFixed(1) + ' ' + y.toFixed(1);
      }
    }
    d = 'M 0 0';
    edge(0, 0, w, 0); edge(w, 0, w, h); edge(w, h, 0, h); edge(0, h, 0, 0);
    return d + ' Z';
  }
  function drawClouds() {
    document.querySelectorAll('svg.cloud').forEach(function (svg) {
      var b = svg.getBoundingClientRect();
      if (!b.width) return;
      var pad = 4;
      var w = b.width - pad * 2, h = b.height - pad * 2;
      svg.setAttribute('viewBox', -pad + ' ' + -pad + ' ' + b.width + ' ' + b.height);
      svg.innerHTML = '<path pathLength="1" d="' + cloudPath(w, h, 13) + '"/>';
    });
  }
  drawClouds();
  var rT;
  window.addEventListener('resize', function () { clearTimeout(rT); rT = setTimeout(drawClouds, 150); });

  /* ---------- Draw sheets as they enter ---------- */
  var drawables = document.querySelectorAll('.detail, .sequence, .pending-sheet');
  drawables.forEach(function (el) { el.classList.add('draw'); });
  if (reduce || !('IntersectionObserver' in window)) {
    drawables.forEach(function (el) { el.classList.add('is-drawn'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-drawn'); io.unobserve(en.target); }
      });
    }, { threshold: 0.25, rootMargin: '0px 0px -8% 0px' });
    drawables.forEach(function (el) { io.observe(el); });
  }

  /* ---------- Project brief ---------- */
  var form = document.querySelector('.brief-form');
  if (form) {
    var status = form.querySelector('.status');
    var btn = form.querySelector('button[type="submit"]');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = [];
      ['name', 'email', 'message'].forEach(function (n) {
        var f = form.elements[n];
        var ok = f.value.trim() !== '' && (n !== 'email' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.value.trim()));
        f.setAttribute('aria-invalid', ok ? 'false' : 'true');
        if (!ok) bad.push(f);
      });
      if (bad.length) {
        status.textContent = t('msg.invalid');
        status.classList.add('is-error');
        bad[0].focus();
        return;
      }
      status.classList.remove('is-error');
      status.textContent = t('msg.sending');
      btn.disabled = true;
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j.ok, j: j }; }); })
        .then(function (res) {
          if (!res.ok) throw new Error('send');
          form.classList.add('is-sent');
          status.textContent = t('msg.ok');
          form.reset();
          form.elements.lang.value = lang;
        })
        .catch(function () {
          status.textContent = t('msg.err');
          status.classList.add('is-error');
        })
        .finally(function () { btn.disabled = false; });
    });
    form.addEventListener('input', function (e) {
      if (e.target.getAttribute('aria-invalid') === 'true' && e.target.value.trim()) e.target.setAttribute('aria-invalid', 'false');
    });
  }

  applyLang(lang, false);
})();

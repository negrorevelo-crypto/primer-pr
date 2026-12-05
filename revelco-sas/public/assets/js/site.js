/* Revelco S.A.S. — menú, diálogos de servicios, galería, aparición al desplazarse y formularios. */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Encabezado */
  var top = document.querySelector('.top');
  var onScroll = function () { top.classList.toggle('is-stuck', window.scrollY > 8); };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* Menú móvil */
  var btn = document.querySelector('.menu-btn');
  var nav = document.getElementById('nav');
  function setMenu(open) {
    nav.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', String(open));
    btn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    btn.innerHTML = open
      ? '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>'
      : '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>';
  }
  if (btn && nav) {
    btn.addEventListener('click', function () { setMenu(!nav.classList.contains('is-open')); });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) { setMenu(false); btn.focus(); }
    });
    window.addEventListener('resize', function () { if (window.innerWidth > 960) setMenu(false); });
  }

  /* Sección activa en el menú */
  if ('IntersectionObserver' in window && nav) {
    var map = {};
    nav.querySelectorAll('a[href*="#"]:not(.btn)').forEach(function (a) {
      var id = a.getAttribute('href').split('#')[1];
      if (id && document.getElementById(id)) map[id] = a;
    });
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        Object.keys(map).forEach(function (k) { map[k].removeAttribute('aria-current'); });
        map[en.target.id].setAttribute('aria-current', 'true');
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    Object.keys(map).forEach(function (id) { spy.observe(document.getElementById(id)); });
  }

  /* Diálogos de servicios */
  document.querySelectorAll('[data-dialog]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.getAttribute('data-dialog'));
      if (d && d.showModal) d.showModal();
    });
  });
  document.querySelectorAll('dialog.dlg').forEach(function (d) {
    d.addEventListener('click', function (e) {
      if (e.target === d) d.close();
      var c = e.target.closest('[data-close]');
      if (!c) return;
      var svc = c.getAttribute('data-servicio');
      if (svc) {
        var sel = document.querySelector('#form-contacto select[name="servicio"]');
        if (sel) Array.prototype.forEach.call(sel.options, function (o) { if (o.text === svc) sel.value = o.value || o.text; });
      }
      d.close();
    });
  });

  /* Galería de proyecto */
  var lb = document.querySelector('.lightbox');
  var gal = document.querySelector('[data-gallery]');
  if (lb && gal) {
    var items = Array.prototype.slice.call(gal.querySelectorAll('.gitem'));
    var img = lb.querySelector('img');
    var count = lb.querySelector('.lb-count');
    var i = 0;
    var showAt = function (n) {
      i = (n + items.length) % items.length;
      img.src = items[i].getAttribute('href');
      img.alt = items[i].querySelector('img').alt;
      count.textContent = (i + 1) + ' / ' + items.length;
    };
    items.forEach(function (a, n) {
      a.addEventListener('click', function (e) { e.preventDefault(); showAt(n); lb.showModal(); });
    });
    lb.querySelector('.lb-prev').addEventListener('click', function () { showAt(i - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { showAt(i + 1); });
    lb.querySelector('[data-close]').addEventListener('click', function () { lb.close(); });
    lb.addEventListener('click', function (e) { if (e.target === lb) lb.close(); });
    lb.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') showAt(i - 1);
      if (e.key === 'ArrowRight') showAt(i + 1);
    });
    var sx = null;
    lb.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 40) showAt(i + (dx < 0 ? 1 : -1));
      sx = null;
    });
    if (items.length < 2) { lb.querySelector('.lb-prev').hidden = true; lb.querySelector('.lb-next').hidden = true; }
  }

  /* Aparición progresiva */
  var rv = document.querySelectorAll('.reveal');
  if (reduce || !('IntersectionObserver' in window)) {
    rv.forEach(function (el) { el.classList.add('is-in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    rv.forEach(function (el) {
      var sib = el.parentElement ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
      el.style.transitionDelay = Math.min(sib, 4) * 70 + 'ms';
      io.observe(el);
    });
  }

  /* Mapas: contorno en SVG de inmediato; mapa satelital (Leaflet) cuando hay conexión */
  var maps = document.querySelectorAll('[data-map]');
  function svgOutline(el, shapes) {
    var all = []; shapes.forEach(function (s) { all = all.concat(s.points); });
    var la = all.map(function (p) { return p[0]; }), lo = all.map(function (p) { return p[1]; });
    var minLa = Math.min.apply(0, la), maxLa = Math.max.apply(0, la), minLo = Math.min.apply(0, lo), maxLo = Math.max.apply(0, lo);
    var k = Math.cos((minLa + maxLa) / 2 * Math.PI / 180);
    var w = (maxLo - minLo) * k || 1e-6, h = (maxLa - minLa) || 1e-6, W = 600, H = 400, pad = 40;
    var sc = Math.min((W - 2 * pad) / w, (H - 2 * pad) / h);
    var ox = (W - w * sc) / 2, oy = (H - h * sc) / 2;
    var paths = shapes.map(function (s) {
      return '<polygon points="' + s.points.map(function (p) {
        return ((p[1] - minLo) * k * sc + ox).toFixed(1) + ',' + ((maxLa - p[0]) * sc + oy).toFixed(1);
      }).join(' ') + '"/>';
    }).join('');
    el.innerHTML = '<svg class="map-svg" viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true"><defs><pattern id="mg" width="24" height="24" patternUnits="userSpaceOnUse"><path d="M24 0H0V24" fill="none" stroke="rgba(255,255,255,.07)"/></pattern></defs><rect width="100%" height="100%" fill="url(#mg)"/>' + paths + '</svg>' +
      '<a class="map-link" href="https://www.google.com/maps?q=' + ((minLa + maxLa) / 2).toFixed(5) + ',' + ((minLo + maxLo) / 2).toFixed(5) + '&t=k" target="_blank" rel="noopener">Ver en Google Maps</a>';
  }
  /* Leaflet se sirve desde el propio sitio (assets/vendor), sin depender de un CDN */
  var assetBase = (function () {
    var sc = document.querySelector('script[src*="assets/js/site.js"]');
    return sc ? sc.src.replace(/assets\/js\/site\.js.*$/, 'assets/') : 'assets/';
  })();
  var leafletP = null;
  function loadLeaflet() {
    if (window.L) return Promise.resolve(window.L);
    if (leafletP) return leafletP;
    leafletP = new Promise(function (ok, fail) {
      var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = assetBase + 'vendor/leaflet-1.9.4/leaflet.css'; document.head.appendChild(css);
      var js = document.createElement('script'); js.src = assetBase + 'vendor/leaflet-1.9.4/leaflet.js';
      js.onload = function () { window.L ? ok(window.L) : fail(); }; js.onerror = fail; document.head.appendChild(js);
      setTimeout(fail, 10000);
    });
    return leafletP;
  }
  function initMap(el) {
    var shapes; try { shapes = JSON.parse(el.getAttribute('data-map')); } catch (e) { return; }
    svgOutline(el, shapes); // contorno visible de inmediato; se mantiene si el satélite no carga
    loadLeaflet().then(function (L) {
      // El contenedor se inserta ANTES de crear el mapa, para que Leaflet conozca su tamaño real
      var box = document.createElement('div'); box.className = 'map-leaflet';
      el.appendChild(box);
      var map = L.map(box, { scrollWheelZoom: false, attributionControl: true, zoomSnap: 0.25 });
      var bounds = null;
      shapes.forEach(function (s) {
        var poly = L.polygon(s.points, { color: '#e31e24', weight: 2.5, fillColor: '#e31e24', fillOpacity: .18 }).addTo(map).bindTooltip(s.name);
        bounds = bounds ? bounds.extend(poly.getBounds()) : poly.getBounds();
      });
      map.fitBounds(bounds, { padding: [30, 30] });
      var tiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 18, attribution: 'Imágenes © Esri' });
      // Solo se oculta el contorno cuando al menos una tesela satelital se dibujó de verdad
      tiles.once('tileload', function () { el.classList.add('is-live'); });
      tiles.addTo(map);
      window.addEventListener('resize', function () { map.invalidateSize(); });
    }).catch(function () {});
  }
  if (maps.length) {
    if ('IntersectionObserver' in window) {
      var mo = new IntersectionObserver(function (en) { en.forEach(function (e) { if (e.isIntersecting) { initMap(e.target); mo.unobserve(e.target); } }); }, { rootMargin: '300px 0px' });
      maps.forEach(function (m) { mo.observe(m); });
    } else maps.forEach(initMap);
  }

  /* Formularios */
  var MSG = {
    sending: 'Enviando…',
    ok: 'Gracias. Recibimos su solicitud y nos comunicaremos con usted pronto.',
    err: 'No se pudo enviar. Revise su conexión e intente de nuevo.',
    invalid: 'Revise los campos marcados.',
    rate: 'Ha enviado varias solicitudes seguidas. Intente de nuevo más tarde.'
  };
  document.querySelectorAll('form.form').forEach(function (form) {
    var status = form.querySelector('.status');
    var submit = form.querySelector('button[type="submit"]');
    var say = function (k, cls) { status.textContent = MSG[k]; status.className = 'status' + (cls ? ' ' + cls : ''); };
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = [];
      form.querySelectorAll('[required]').forEach(function (f) {
        var v = f.value.trim();
        var ok = v !== '';
        if (ok && f.type === 'email') ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
        if (ok && f.type === 'tel') ok = v.replace(/\D/g, '').length >= 7;
        f.setAttribute('aria-invalid', ok ? 'false' : 'true');
        if (!ok) bad.push(f);
      });
      if (bad.length) { say('invalid', 'is-error'); bad[0].focus(); return; }
      say('sending');
      submit.disabled = true;
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (j) {
            if (r.status === 429) throw new Error('rate');
            if (!r.ok || !j.ok) throw new Error('err');
          });
        })
        .then(function () {
          say('ok', 'is-ok');
          form.querySelectorAll('input:not([type=hidden]), textarea, select').forEach(function (f) { f.value = ''; });
        })
        .catch(function (er) { say(er.message === 'rate' ? 'rate' : 'err', 'is-error'); })
        .finally(function () { submit.disabled = false; });
    });
    form.addEventListener('input', function (e) {
      if (e.target.getAttribute('aria-invalid') === 'true' && e.target.value.trim()) e.target.setAttribute('aria-invalid', 'false');
    });
  });
})();

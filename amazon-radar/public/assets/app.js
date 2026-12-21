// Radar Amazon · mejoras progresivas. Todo funciona también sin JavaScript (formularios normales).
(function () {
  'use strict';
  var csrfMeta = document.querySelector('meta[name="csrf"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var S = {};
  try { S = JSON.parse((document.getElementById('js-strings') || {}).textContent || '{}'); } catch (e) { S = {}; }
  function tx(key, fallback) { return S[key] || fallback; }
  var toastEl = document.querySelector('.toast');
  var toastTimer;

  function toast(message, isError) {
    if (!toastEl) return;
    toastEl.textContent = message;
    toastEl.classList.toggle('is-error', !!isError);
    toastEl.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.hidden = true; }, 2600);
  }

  // Menú en el celular
  var toggle = document.querySelector('.menu-toggle');
  var rail = document.getElementById('menu');
  if (toggle && rail) {
    var setOpen = function (open) {
      rail.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { var first = rail.querySelector('a'); if (first) first.focus(); }
    };
    toggle.addEventListener('click', function () { setOpen(!rail.classList.contains('is-open')); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && rail.classList.contains('is-open')) { setOpen(false); toggle.focus(); } });
    document.addEventListener('click', function (e) {
      if (rail.classList.contains('is-open') && !rail.contains(e.target) && !toggle.contains(e.target)) setOpen(false);
    });
  }

  // Menús desplegables de la barra superior (idioma y cuenta): se cierran al tocar fuera o con Escape.
  var pops = document.querySelectorAll('details.pop');
  document.addEventListener('click', function (e) {
    pops.forEach(function (d) { if (d.open && !d.contains(e.target)) d.open = false; });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    pops.forEach(function (d) { if (d.open) { d.open = false; d.querySelector('summary').focus(); } });
  });
  pops.forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (d.open) pops.forEach(function (o) { if (o !== d) o.open = false; });
    });
  });

  // Listas que se aplican al elegir (gráfica del panel)
  document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { if (s.form) s.form.submit(); });
  });

  // Guardar / quitar sin salir del radar
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.classList || !form.classList.contains('save-form') || !window.fetch) return;
    e.preventDefault();
    var button = form.querySelector('.btn-save');
    var actionInput = form.querySelector('input[name="accion"]');
    if (!button || button.getAttribute('aria-busy') === 'true') return;
    button.setAttribute('aria-busy', 'true');
    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf },
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json().then(function (data) { return { status: r.status, data: data }; });
    }).then(function (res) {
      if (!res.data.ok) throw new Error(res.data.error || tx('saveFailed', 'Error'));
      var saved = res.data.saved;
      button.setAttribute('aria-pressed', saved ? 'true' : 'false');
      button.querySelector('span').textContent = saved ? tx('saved', 'Saved') : tx('save', 'Save');
      actionInput.value = saved ? 'quitar' : 'guardar';
      var label = form.closest('.label');
      if (label) label.classList.toggle('is-saved', saved);
      toast(saved ? tx('toastSaved', '✓') : tx('toastRemoved', '✓'));
    }).catch(function (err) {
      toast(err.message || tx('saveFailed', 'Error'), true);
    }).then(function () {
      button.removeAttribute('aria-busy');
    });
  });

  // Confirmaciones antes de borrar
  document.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (el && !window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
  });

  // Copiar enlaces
  document.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('.copy') : null;
    if (!el) return;
    var text = el.getAttribute('data-copy');
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () { toast(el.getAttribute('data-copied') || tx('copied', '✓')); }, function () { window.prompt(tx('copyPrompt', ''), text); });
    } else {
      window.prompt(tx('copyPrompt', ''), text);
    }
  });

  // Filtros: abiertos en computador; en el celular se pliegan si no hay filtros activos
  document.querySelectorAll('details[data-collapse-mobile="1"]').forEach(function (d) {
    if (window.matchMedia('(max-width: 900px)').matches) d.removeAttribute('open');
  });

  // Selector de archivos en español
  document.querySelectorAll('.file-field').forEach(function (field) {
    var input = field.querySelector('input[type=file]');
    var out = field.querySelector('.file-name');
    if (!input || !out) return;
    input.addEventListener('change', function () {
      var n = input.files.length;
      out.textContent = n === 0 ? tx('noFile', '') : (n === 1 ? input.files[0].name : tx('filesChosen', '{n}').replace('{n}', n));
    });
  });

  // Contador de caracteres
  document.querySelectorAll('textarea[data-count]').forEach(function (ta) {
    var out = document.getElementById(ta.getAttribute('data-count'));
    if (!out) return;
    ta.addEventListener('input', function () { out.textContent = ta.value.length; });
  });

  // Comparar: máximo 4
  document.querySelectorAll('.pick-list[data-max]').forEach(function (list) {
    var max = parseInt(list.getAttribute('data-max'), 10);
    list.addEventListener('change', function (e) {
      if (e.target.type !== 'checkbox') return;
      if (list.querySelectorAll('input:checked').length > max) {
        e.target.checked = false;
        toast(tx('compareMax', '{n}').replace('{n}', max), true);
      }
    });
  });

  // Cambiar de idioma sin perder lo que se escribió (manual de imagen, sección 13).
  // Se guarda solo en esta pestaña (sessionStorage) y solo para volver a la misma página.
  var DRAFT = 'radar-lang-draft';
  function pageKey() {
    var params = new URLSearchParams(location.search);
    params.delete('lang');
    return location.pathname + '?' + params.toString();
  }
  function fieldsOf(form) {
    return Array.prototype.filter.call(form.elements, function (el) {
      return el.name && el.name !== '_csrf' && !/^(password|file|hidden|submit|button)$/.test(el.type);
    });
  }
  document.querySelectorAll('.lang-switch a').forEach(function (link) {
    link.addEventListener('click', function () {
      var forms = [];
      document.querySelectorAll('main form[method="post"], main form[method="POST"]').forEach(function (form, i) {
        var values = {};
        fieldsOf(form).forEach(function (el) {
          var key = el.name + (el.type === 'checkbox' || el.type === 'radio' ? '=' + el.value : '');
          values[key] = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value;
        });
        forms.push(values);
      });
      try { sessionStorage.setItem(DRAFT, JSON.stringify({ page: pageKey(), forms: forms })); } catch (e) { /* sin espacio: se cambia igual */ }
    });
  });
  try {
    var draft = JSON.parse(sessionStorage.getItem(DRAFT) || 'null');
    sessionStorage.removeItem(DRAFT);
    if (draft && draft.page === pageKey()) {
      document.querySelectorAll('main form[method="post"], main form[method="POST"]').forEach(function (form, i) {
        var values = draft.forms[i];
        if (!values) return;
        fieldsOf(form).forEach(function (el) {
          var key = el.name + (el.type === 'checkbox' || el.type === 'radio' ? '=' + el.value : '');
          if (!(key in values)) return;
          if (el.type === 'checkbox' || el.type === 'radio') el.checked = values[key];
          else el.value = values[key];
          el.dispatchEvent(new Event('input', { bubbles: true }));
        });
      });
    }
  } catch (e) { /* sessionStorage no disponible */ }
})();

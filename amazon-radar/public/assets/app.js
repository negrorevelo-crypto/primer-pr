// Radar Amazon · mejoras progresivas. Todo funciona también sin JavaScript (formularios normales).
(function () {
  'use strict';
  var csrfMeta = document.querySelector('meta[name="csrf"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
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
      if (!res.data.ok) throw new Error(res.data.error || 'No se pudo guardar.');
      var saved = res.data.saved;
      button.setAttribute('aria-pressed', saved ? 'true' : 'false');
      button.querySelector('span').textContent = saved ? 'Guardado' : 'Guardar';
      actionInput.value = saved ? 'quitar' : 'guardar';
      var label = form.closest('.label');
      if (label) label.classList.toggle('is-saved', saved);
      toast(saved ? 'Guardado en tu lista' : 'Quitado de guardados');
    }).catch(function (err) {
      toast(err.message || 'No se pudo guardar. Revisa tu conexión.', true);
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
      navigator.clipboard.writeText(text).then(function () { toast('Enlace copiado'); }, function () { window.prompt('Copia el enlace:', text); });
    } else {
      window.prompt('Copia el enlace:', text);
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
      out.textContent = n === 0 ? 'Ningún archivo elegido' : (n === 1 ? input.files[0].name : n + ' archivos elegidos');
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
        toast('Puedes comparar hasta ' + max + ' productos', true);
      }
    });
  });
})();

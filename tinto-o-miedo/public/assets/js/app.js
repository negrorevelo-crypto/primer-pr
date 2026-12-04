/* Tinto o Miedo · JavaScript progresivo. Todo funciona sin él; esto solo ahorra pasos. */
(function () {
  'use strict';

  // Confirmación antes de acciones que no se deshacen fácilmente.
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    var msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      ev.preventDefault();
    }
  });

  // Formulario de plan: muestra solo los campos de la modalidad elegida.
  document.querySelectorAll('[data-plan-form]').forEach(function (form) {
    var radios = form.querySelectorAll('input[name="kind"]');
    function sync() {
      var kind = (form.querySelector('input[name="kind"]:checked') || {}).value || 'in_person';
      form.querySelectorAll('[data-kind]').forEach(function (block) {
        var on = block.getAttribute('data-kind') === kind;
        block.hidden = !on;
        block.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = !on; });
      });
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  });

  // Buscador de ciudad del catálogo local (sin geolocalización).
  var search = document.querySelector('[data-city-search]');
  var results = document.querySelector('[data-city-results]');
  if (search && results) {
    var timer = null;
    var last = '';
    var button = document.querySelector('[data-city-button]');
    if (button) { button.hidden = true; }
    search.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(run, 220);
    });
    search.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') { ev.preventDefault(); run(); }
    });
    function run() {
      var term = search.value.trim();
      if (term === last) { return; }
      last = term;
      if (term.length < 2) { results.innerHTML = ''; return; }
      fetch('/api/ciudades?q=' + encodeURIComponent(term), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : []; })
        .then(function (rows) { paint(rows, term); })
        .catch(function () { results.textContent = 'No pudimos buscar ahora. Intenta de nuevo.'; });
    }
    function paint(rows, term) {
      results.innerHTML = '';
      if (!rows.length) {
        var p = document.createElement('p');
        p.className = 'hint';
        p.textContent = 'No encontramos «' + term + '» en el catálogo. Prueba con otra escritura.';
        results.appendChild(p);
        return;
      }
      rows.forEach(function (row) {
        var label = document.createElement('label');
        label.className = 'choice';
        var input = document.createElement('input');
        input.type = 'radio';
        input.name = 'city_choice';
        input.value = String(row.id);
        var span = document.createElement('span');
        span.textContent = row.label;
        label.appendChild(input);
        label.appendChild(span);
        results.appendChild(label);
      });
    }
  }
})();

(() => {
  'use strict';
  const pesos = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0, maximumFractionDigits: 0 });
  const gramos = new Intl.NumberFormat('es-CO');

  // Igual que en el servidor: 1.250 son mil doscientos cincuenta; 12,5 lleva decimales.
  function numero(texto) {
    let valor = String(texto || '').replace(/[\s$]/g, '');
    if (/^\d{1,3}(\.\d{3})+$/.test(valor)) valor = valor.replace(/\./g, '');
    valor = valor.replace(',', '.');
    return valor === '' || isNaN(Number(valor)) ? NaN : Number(valor);
  }

  function redondear(valor, paso) {
    return paso > 0 ? Math.round(valor / paso) * paso : Math.round(valor * 100) / 100;
  }

  document.querySelectorAll('[data-calculo]').forEach((form) => {
    const paso = Number(form.dataset.redondeo) || 0;
    const precioGramo = form.querySelector('[data-precio-gramo]');
    const peso = form.querySelector('[data-peso]');
    const resultado = form.querySelector('[data-resultado]');
    const lista = form.querySelector('[data-pesos]');
    const vista = form.querySelector('[data-vista-previa]');
    const tipos = form.querySelectorAll('[data-tipo]');

    function calcular() {
      const pg = numero(precioGramo && precioGramo.value);
      if (resultado) {
        const g = numero(peso && peso.value);
        resultado.textContent = pg > 0 && g > 0 ? pesos.format(redondear(pg * g, paso)) : '—';
      }
      if (lista && vista) {
        const filas = lista.value.split(/[\n,;]+/).map((t) => t.trim().replace(/\s*(g|gr|grs|gramos)\.?$/i, '').replace(/[\s.]/g, '')).filter(Boolean);
        const body = vista.querySelector('tbody');
        body.replaceChildren();
        filas.forEach((t) => {
          const g = Number(t);
          const tr = document.createElement('tr');
          const a = document.createElement('td');
          const b = document.createElement('td');
          a.textContent = Number.isInteger(g) && g > 0 ? `${gramos.format(g)} g` : `«${t}» no es un peso`;
          b.textContent = Number.isInteger(g) && g > 0 && pg > 0 ? pesos.format(redondear(pg * g, paso)) : '—';
          tr.append(a, b);
          body.append(tr);
        });
        vista.hidden = filas.length === 0;
      }
    }

    function mostrarTipo() {
      const marcado = form.querySelector('[data-tipo]:checked');
      const tipo = marcado ? marcado.value : 'peso';
      form.querySelectorAll('[data-solo]').forEach((bloque) => { bloque.hidden = bloque.dataset.solo !== tipo; });
    }

    [precioGramo, peso, lista].forEach((campo) => campo && campo.addEventListener('input', calcular));
    tipos.forEach((radio) => radio.addEventListener('change', mostrarTipo));
    if (tipos.length) mostrarTipo();
    calcular();
  });

  // Vista previa de la foto elegida o subida.
  document.querySelectorAll('.foto').forEach((caja) => {
    const vista = caja.querySelector('[data-vista-foto]');
    const subir = caja.querySelector('[data-subir-foto]');
    const elegir = caja.querySelector('[data-elegir-foto]');
    const original = vista.src;
    subir.addEventListener('change', () => {
      if (subir.files && subir.files[0]) { vista.src = URL.createObjectURL(subir.files[0]); elegir.value = ''; }
    });
    elegir.addEventListener('change', () => {
      const opcion = elegir.selectedOptions[0];
      vista.src = opcion && opcion.dataset.url ? opcion.dataset.url : original;
    });
  });

  document.querySelectorAll('[data-confirmar]').forEach((form) => {
    form.addEventListener('submit', (event) => { if (!window.confirm(form.dataset.confirmar)) event.preventDefault(); });
  });

  // Evita el doble envío al tocar dos veces en el celular.
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;
      if (form.dataset.enviando) { event.preventDefault(); return; }
      form.dataset.enviando = '1';
    });
  });
  // «Avisar por WhatsApp» abre el chat en otra pestaña; aquí se marca como avisado sin recargar.
  document.querySelectorAll('[data-avisar]').forEach((form) => {
    form.addEventListener('submit', () => {
      const boton = form.querySelector('button');
      const estado = form.closest('footer') && form.closest('footer').querySelector('.estado-pedido');
      window.setTimeout(() => {
        boton.textContent = 'Avisar otra vez';
        boton.classList.remove('boton-whatsapp');
        boton.classList.add('boton-claro');
        if (estado && !estado.querySelector('.avisado')) {
          const marca = document.createElement('span');
          marca.className = 'avisado';
          marca.textContent = 'cliente avisado ✓';
          estado.append(' · ', marca);
        }
      }, 300);
    });
  });
})();

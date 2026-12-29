(() => {
  'use strict';

  const currency = new Intl.NumberFormat('es-CO', {
    style: 'currency', currency: 'COP', minimumFractionDigits: 0, maximumFractionDigits: 0
  });
  const state = { products: [], groups: [], cart: new Map(), category: 'Todos', csrfToken: '', season: { navidad: false, categoria: '' } };
  const grams = new Intl.NumberFormat('es-CO');
  const grid = document.getElementById('product-grid');
  const status = document.getElementById('catalog-status');
  const filters = document.getElementById('category-filters');
  const cartItems = document.getElementById('cart-items');
  const cartTotal = document.getElementById('cart-total');
  const cartItemsLabel = document.getElementById('cart-items-label');
  const submitButton = document.getElementById('submit-order');

  function categoryFor(product) {
    if (product.categoria) return String(product.categoria);
    const name = String(product.nombre || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    if (name.includes('mermelada')) return 'Mermeladas';
    if (name.includes('churry') || name.includes('chimichurri')) return 'Charlie Churry';
    if (name.includes('caldo')) return 'Caldos';
    if (name.includes('salsa') || name.includes('mignon') || name.includes('bbq')) return 'Salsas';
    if (name.includes('limon') || name.includes('zumo')) return 'Zumos';
    return 'Otros';
  }

  function labelDetailsFor(product) {
    // Si el producto trae sus ingredientes desde el administrador, mandan esos.
    const own = String(product.ingredientes || '').trim();
    if (own) return { lines: own.split(/\n+/).map((line) => line.trim()).filter(Boolean) };
    const name = String(product.nombre || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    if (name.includes('mignon') || name.includes('filet')) return {
      ingredients: 'Caldo de carne, crema de leche, mantequilla, vino blanco, pectina de manzana, pasta de tomate, especias naturales, sal y pimienta.',
      use: 'Saltea champiñones frescos en mantequilla a fuego medio. Agrega Charlie Mignon y calienta suavemente sin dejar hervir. Sirve sobre filet mignon o el corte que prefieras.'
    };
    if (name.includes('caldo') && name.includes('hueso')) return {
      ingredients: 'Huesos de res y pollo, especias naturales.',
      use: 'Agita el frasco. Mide 150 ml de concentrado, añade 200 ml de agua caliente y mezcla suavemente. Una porción preparada es de 350 ml.'
    };
    if (name.includes('mora')) return { ingredients: 'Mora 100%, jugo de limón natural, azúcar y extracto de vainilla.' };
    if (name.includes('maracuya')) return { ingredients: 'Maracuyá 100%, jugo de limón natural, azúcar y extracto de vainilla.' };
    if (name.includes('fresa')) return { ingredients: 'Fresa 100%, jugo de limón natural, azúcar y extracto de vainilla.' };
    if (name.includes('chimichurri') || name.includes('churry')) return {
      ingredients: 'Aceite, vinagre, sal, ajo, limón, pimentón, cebolla, orégano y picante (Capsicum annuum).',
      use: 'La etiqueta muestra estas opciones de picor: suave, medio, picante y extra picante.'
    };
    if (name.includes('taquera') && name.includes('roja')) return { ingredients: 'Chile de árbol, tomate, cebolla, ajo, cilantro y sal.' };
    if (name.includes('taquera') && name.includes('verde')) return { ingredients: 'Chile jalapeño (serrano), tomatillo, ajo, cilantro y sal.' };
    if (name.includes('chipotle')) return { ingredients: 'Chipotle rojo, chile ancho, chile pasilla, cebolla, ajo, tomate, orégano, pimienta, clavo, hierbas de olor, aceite de oliva, vinagre y sal.' };
    return null;
  }

  function makeProductDetails(details) {
    const disclosure = document.createElement('details');
    disclosure.className = 'product-details';
    const summary = document.createElement('summary');
    summary.textContent = details.use ? 'Ingredientes y uso' : 'Ingredientes';
    disclosure.append(summary);
    if (details.lines) {
      // «Proteína: …» → «Proteína:» en negrita y el resto normal.
      details.lines.forEach((line) => {
        const row = document.createElement('p');
        const match = line.match(/^([^:]{1,40}):\s*(.+)$/);
        if (match) {
          const label = document.createElement('b');
          label.textContent = `${match[1]}: `;
          row.append(label, document.createTextNode(match[2]));
        } else {
          row.textContent = line;
        }
        disclosure.append(row);
      });
      return disclosure;
    }
    const ingredients = document.createElement('p');
    const ingredientsLabel = document.createElement('b');
    ingredientsLabel.textContent = 'Ingredientes: ';
    ingredients.append(ingredientsLabel, document.createTextNode(details.ingredients));
    disclosure.append(ingredients);
    if (details.use) {
      const use = document.createElement('p');
      const useLabel = document.createElement('b');
      useLabel.textContent = 'Uso: ';
      use.append(useLabel, document.createTextNode(details.use));
      disclosure.append(use);
    }
    return disclosure;
  }

  function imagePath(raw) {
    const path = String(raw || '').trim();
    if (!path) return 'Images/logo300.png';
    if (/^(https?:)?\/\//i.test(path) || path.startsWith('data:') || path.startsWith('javascript:')) return 'Images/logo300.png';
    return path.replace(/^\/+/, '').split('/').map((part) => encodeURIComponent(part)).join('/');
  }

  // Versión liviana (uploads/web/<nombre>.webp). Si no existe, se usa la foto original.
  function lightPath(original) {
    const match = original.match(/^uploads\/([^/]+)\.(png|jpe?g|webp)$/i);
    return match ? `uploads/web/${match[1]}.webp` : original;
  }

  // Las fotos de la carpeta Images/ se reemplazan con el mismo nombre (p. ej. el set de regalo, 9-dic-2026).
  // Subir este número cuando se cambie una de ellas, para que el navegador no muestre la vieja.
  const IMAGES_VERSION = '20261209';
  function versioned(path) {
    return path.startsWith('Images/') ? `${path}?v=${IMAGES_VERSION}` : path;
  }

  function setProductImage(image, raw) {
    const original = imagePath(raw);
    const light = lightPath(original);
    image.onerror = () => {
      if (light !== original && image.getAttribute('src') === light) { image.src = original; return; }
      image.onerror = null;
      image.src = 'Images/logo300.png';
    };
    image.src = versioned(light);
  }

  const SIZE_RE = /\s*(\d+(?:[.,]\d+)?)\s*(c\.?\s*c\.?|cc|lt\.?|l\.?|ml)\s*\.?\s*$/i;
  const SMALL_WORDS = new Set(['de', 'del', 'la', 'el', 'y', 'con', 'en']);
  const SPELLING = { colageno: 'colágeno', maracuya: 'maracuyá', limon: 'limón' };

  function splitName(raw) {
    const name = String(raw || '').trim();
    const match = name.match(SIZE_RE);
    if (!match) return { base: name, size: '', amount: 0 };
    const amount = parseFloat(match[1].replace(',', '.'));
    const unit = /^l/i.test(match[2]) ? 'L' : 'cc';
    const number = match[1].replace('.', ',');
    return { base: name.slice(0, match.index).trim(), size: `${number} ${unit}`, number, unit, amount: unit === 'L' ? amount * 1000 : amount };
  }

  function prettyName(base) {
    return base.split(/\s+/).map((word, index) => {
      const plain = word.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
      const fixed = SPELLING[plain] || word.toLowerCase();
      if (index > 0 && SMALL_WORDS.has(plain)) return fixed;
      return fixed.charAt(0).toUpperCase() + fixed.slice(1);
    }).join(' ');
  }

  function isByWeight(product) { return product && product.tipo === 'peso' && Number(product.peso_gramos) > 0; }

  // Nombre que ve el cliente: «Costilla ahumada · 305 g» o «Mermelada de mora · 250 cc».
  function displayName(product) {
    if (isByWeight(product)) return `${product.nombre} · ${grams.format(Number(product.peso_gramos))} g`;
    const parts = splitName(product.nombre);
    return parts.size ? `${prettyName(parts.base)} · ${parts.size}` : prettyName(parts.base);
  }

  function groupProducts(products) {
    const groups = new Map();
    products.forEach((product, index) => {
      const weight = isByWeight(product);
      const parts = weight
        ? { base: String(product.nombre).trim(), size: `${grams.format(Number(product.peso_gramos))} g`, number: grams.format(Number(product.peso_gramos)), unit: 'g', amount: Number(product.peso_gramos) }
        : splitName(product.nombre);
      const category = categoryFor(product);
      const key = `${category}|${weight ? 'peso' : 'fijo'}|${parts.base.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()}`;
      if (!groups.has(key)) groups.set(key, { key, name: weight ? parts.base : prettyName(parts.base), category, weight, first: index, sample: product, variants: [] });
      groups.get(key).variants.push({ product, ...parts });
    });
    const order = [state.season.categoria, 'Navideño Gourmet', 'Gourmet', 'Mermeladas', 'Charlie Churry', 'Salsas', 'Caldos', 'Zumos', 'Otros'];
    const rank = (category) => { const i = order.indexOf(category); return i === -1 ? order.length : i; };
    return [...groups.values()]
      .map((group) => { group.variants.sort((a, b) => a.amount - b.amount); return group; })
      .sort((a, b) => (rank(a.category) - rank(b.category)) || (a.first - b.first) || a.name.localeCompare(b.name, 'es'));
  }

  function makeProductCard(group) {
    const card = document.createElement('article');
    card.className = 'product-card';
    card.dataset.group = group.key;
    let current = group.variants[group.weight ? 0 : Math.min(1, group.variants.length - 1)];

    const photo = document.createElement('div');
    photo.className = 'product-photo';
    const image = document.createElement('img');
    image.alt = group.name;
    image.loading = 'lazy';
    image.decoding = 'async';
    photo.append(image);

    const info = document.createElement('div');
    info.className = 'product-info';
    const tag = document.createElement('span');
    tag.className = 'product-tag';
    const TAGS = { Mermeladas: 'Mermelada', 'Charlie Churry': 'Chimichurri', Salsas: 'Salsa', Caldos: 'Caldo', Zumos: 'Zumo natural', 'Navideño Gourmet': 'Edición de Navidad', Gourmet: 'Gourmet' };
    tag.textContent = TAGS[group.category] || 'Charlie & Co.';
    const title = document.createElement('h3');
    title.textContent = group.name;
    info.append(tag, title);
    if (group.sample.descripcion) {
      const description = document.createElement('p');
      description.className = 'product-description';
      description.textContent = group.sample.descripcion;
      info.append(description);
    }

    const price = document.createElement('p');
    price.className = 'product-price';
    const add = document.createElement('button');
    add.className = 'add-button';
    add.type = 'button';

    const sizeButtons = [];
    if (group.variants.length > 1) {
      const picker = document.createElement('fieldset');
      picker.className = 'size-picker';
      const legend = document.createElement('legend');
      const units = new Set(group.variants.map((variant) => variant.unit));
      const shared = units.size === 1 && !units.has(undefined) ? [...units][0] : '';
      legend.textContent = group.weight ? 'Peso de cada paquete (g)' : shared ? `Tamaño (${shared === 'L' ? 'litros' : 'cc'})` : 'Tamaño';
      const options = document.createElement('div');
      options.className = 'size-options';
      picker.append(legend, options);
      group.variants.forEach((variant) => {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'size-option';
        option.textContent = shared ? variant.number : (variant.size || variant.product.nombre);
        option.setAttribute('aria-label', variant.size || variant.product.nombre);
        option.addEventListener('click', () => { current = variant; update(); });
        sizeButtons.push([option, variant]);
        options.append(option);
      });
      info.append(picker);
    } else if (current.size) {
      const single = document.createElement('p');
      single.className = 'size-single';
      single.textContent = current.size;
      info.append(single);
    }

    let weightNote = null;
    if (group.weight) {
      weightNote = document.createElement('p');
      weightNote.className = 'weight-note';
      info.append(weightNote);
    }

    const bottom = document.createElement('div');
    bottom.className = 'price-and-add';
    bottom.append(price, add);
    info.append(bottom);

    let addedTimer = 0;
    add.addEventListener('click', () => {
      if (group.weight && state.cart.has(String(current.product.id))) return;
      changeQuantity(String(current.product.id), 1);
      add.textContent = 'Agregado ✓';
      add.classList.add('is-added');
      clearTimeout(addedTimer);
      addedTimer = setTimeout(update, 1400);
    });

    function update() {
      setProductImage(image, current.product.imagen);
      price.textContent = currency.format(Number(current.product.precio) || 0);
      const inCart = group.weight && state.cart.has(String(current.product.id));
      add.textContent = inCart ? 'En tu pedido ✓' : 'Agregar +';
      add.classList.toggle('is-added', inCart);
      add.disabled = inCart;
      if (weightNote) weightNote.textContent = `Pieza única de ${current.size} · ${currency.format(Number(current.product.precio_gramo) || 0)} el gramo`;
      add.setAttribute('aria-label', `Agregar ${group.name}${current.size ? ' de ' + current.size : ''} al pedido`);
      sizeButtons.forEach(([button, variant]) => button.setAttribute('aria-pressed', String(variant === current)));
    }
    update();
    card.refresh = update;

    card.append(photo, info);
    const details = labelDetailsFor(group.sample);
    if (details) card.append(makeProductDetails(details));
    return card;
  }

  function renderProducts() {
    grid.replaceChildren();
    const shown = state.category === 'Todos'
      ? state.groups
      : state.groups.filter((group) => group.category === state.category);
    document.getElementById('shop-count').textContent = shown.length ? `${shown.length} ${shown.length === 1 ? 'producto' : 'productos'}${state.category === 'Todos' ? '' : ' · ' + state.category}` : '';
    if (!shown.length) {
      const empty = document.createElement('p');
      empty.className = 'catalog-empty';
      empty.textContent = 'No hay productos en esta selección por el momento.';
      grid.append(empty);
      return;
    }
    shown.forEach((group) => grid.append(makeProductCard(group)));
  }

  // «La mesa merece algo especial»: una tarjeta por producto de la categoría de temporada.
  function renderSeason() {
    const section = document.getElementById('navidad');
    const holder = document.getElementById('navidad-grid');
    if (!section || !holder) return;
    const groups = state.season.navidad ? state.groups.filter((group) => group.category === state.season.categoria) : [];
    holder.replaceChildren();
    section.hidden = groups.length === 0;
    groups.forEach((group) => {
      const card = document.createElement('article');
      card.className = 'navidad-card';
      const figure = document.createElement('div');
      figure.className = 'navidad-photo';
      const image = document.createElement('img');
      image.alt = '';
      image.loading = 'lazy';
      image.decoding = 'async';
      setProductImage(image, group.sample.imagen);
      figure.append(image);
      const body = document.createElement('div');
      body.className = 'navidad-body';
      const title = document.createElement('h3');
      title.textContent = group.name;
      const lead = document.createElement('p');
      lead.className = 'navidad-lead';
      lead.textContent = String(group.sample.descripcion || '').split('.')[0];
      const prices = group.variants.map((variant) => Number(variant.product.precio) || 0);
      const price = document.createElement('p');
      price.className = 'navidad-price';
      price.textContent = group.variants.length > 1 && Math.min(...prices) !== Math.max(...prices) ? `Desde ${currency.format(Math.min(...prices))}` : currency.format(prices[0]);
      const go = document.createElement('a');
      go.className = 'button button-dark';
      go.href = '#productos';
      go.textContent = 'Ver promoción';
      go.setAttribute('aria-label', `Ver promoción: ${group.name}`);
      go.addEventListener('click', (event) => {
        event.preventDefault();
        state.category = group.category;
        renderFilters();
        renderProducts();
        const target = grid.querySelector(`[data-group="${CSS.escape(group.key)}"]`);
        if (target) {
          target.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
          target.classList.remove('is-spotlit');
          void target.offsetWidth;
          target.classList.add('is-spotlit');
        }
      });
      if (lead.textContent) body.append(title, lead, price, go);
      else body.append(title, price, go);
      card.append(figure, body);
      holder.append(card);
    });
  }

  function renderFilters() {
    const categories = ['Todos', ...new Set(state.groups.map((group) => group.category))];
    filters.replaceChildren();
    filters.hidden = categories.length < 3;
    categories.forEach((name) => {
      const chip = document.createElement('button');
      chip.className = 'filter-chip';
      chip.type = 'button';
      chip.textContent = name;
      chip.setAttribute('aria-pressed', String(state.category === name));
      chip.addEventListener('click', () => {
        state.category = name;
        renderFilters();
        renderProducts();
      });
      filters.append(chip);
    });
  }

  function changeQuantity(id, delta) {
    const current = state.cart.get(id) || 0;
    const product = state.products.find((item) => String(item.id) === id);
    const max = isByWeight(product) ? 1 : 99;
    const next = Math.min(max, Math.max(0, current + delta));
    if (next === 0) state.cart.delete(id);
    else state.cart.set(id, next);
    renderCart();
    grid.querySelectorAll('.product-card').forEach((card) => card.refresh && card.refresh());
    try {
      localStorage.setItem('charlieCoCart', JSON.stringify([...state.cart.entries()]));
    } catch (_) { /* The cart remains available for this visit. */ }
  }

  function renderCart() {
    cartItems.replaceChildren();
    let itemCount = 0;
    let total = 0;
    const selected = [];
    state.cart.forEach((quantity, id) => {
      const product = state.products.find((item) => String(item.id) === id);
      if (!product) return;
      const price = Number(product.precio) || 0;
      itemCount += quantity;
      total += price * quantity;
      selected.push({ id, quantity, product, price });

      const row = document.createElement('div');
      row.className = 'cart-row';
      const name = document.createElement('span');
      name.className = 'cart-row-name';
      name.textContent = displayName(product);
      const sum = document.createElement('span');
      sum.className = 'cart-row-price';
      sum.textContent = currency.format(price * quantity);
      const controls = document.createElement('div');
      controls.className = 'quantity-control';
      controls.append(quantityButton('−', `Reducir cantidad de ${product.nombre}`, () => changeQuantity(id, -1)));
      const value = document.createElement('span');
      value.className = 'quantity-value';
      value.textContent = String(quantity);
      controls.append(value);
      const plus = quantityButton('+', `Aumentar cantidad de ${product.nombre}`, () => changeQuantity(id, 1));
      if (isByWeight(product)) { plus.disabled = true; plus.title = 'Pieza única'; }
      controls.append(plus);
      row.append(name, sum, controls);
      cartItems.append(row);
    });
    if (selected.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'cart-empty';
      empty.textContent = 'Todavía no has agregado productos.';
      cartItems.append(empty);
    }
    cartTotal.textContent = currency.format(total);
    cartItemsLabel.textContent = `${itemCount} ${itemCount === 1 ? 'producto' : 'productos'}`;
    document.querySelectorAll('.cart-count').forEach((node) => {
      node.textContent = String(itemCount);
      node.hidden = itemCount === 0;
      node.setAttribute('aria-label', `${itemCount} ${itemCount === 1 ? 'producto' : 'productos'}`);
    });
    submitButton.disabled = selected.length === 0;
  }

  function quantityButton(text, label, action) {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = text;
    button.setAttribute('aria-label', label);
    button.addEventListener('click', action);
    return button;
  }

  function restoreCart() {
    try {
      const saved = JSON.parse(localStorage.getItem('charlieCoCart') || '[]');
      if (Array.isArray(saved)) saved.forEach(([id, quantity]) => {
        if (Number.isInteger(Number(quantity)) && Number(quantity) > 0) state.cart.set(String(id), Math.min(99, Number(quantity)));
      });
    } catch (_) { state.cart.clear(); }
  }

  async function loadCatalog() {
    try {
      const response = await fetch('cargar-productos.php', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      const data = await response.json();
      if (!response.ok) throw new Error('No fue posible consultar el catálogo.');
      const list = Array.isArray(data) ? data : (Array.isArray(data.productos) ? data.productos : []);
      if (data && data.temporada) {
        state.season = { navidad: Boolean(data.temporada.navidad), categoria: String(data.temporada.categoria || '') };
        document.documentElement.classList.toggle('es-navidad', state.season.navidad);
      }
      state.products = list;
      state.groups = groupProducts(state.products);
      state.csrfToken = String(response.headers.get('X-CSRF-Token') || '');
      document.getElementById('csrf-token').value = state.csrfToken;
      restoreCart();
      state.cart = new Map([...state.cart].filter(([id]) => state.products.some((product) => String(product.id) === id))
        .map(([id, quantity]) => [id, isByWeight(state.products.find((product) => String(product.id) === id)) ? 1 : quantity]));
      renderSeason();
      renderFilters();
      renderProducts();
      renderCart();
      status.textContent = state.products.length ? '' : 'Estamos actualizando el catálogo. Escríbenos por WhatsApp para consultar productos.';
    } catch (_) {
      status.textContent = 'No pudimos cargar el catálogo ahora. Inténtalo más tarde o contáctanos por WhatsApp.';
      grid.replaceChildren();
      submitButton.disabled = true;
    }
  }

  async function submitOrder(event) {
    event.preventDefault();
    const error = document.getElementById('form-error');
    error.hidden = true;
    if (state.cart.size === 0) {
      error.textContent = 'Agrega al menos un producto a tu pedido.';
      error.hidden = false;
      return;
    }
    const form = event.currentTarget;
    const body = new URLSearchParams(new FormData(form));
    state.cart.forEach((quantity, id) => {
      body.append('productos[]', id);
      body.append('cantidades[]', String(quantity));
    });
    submitButton.disabled = true;
    submitButton.textContent = 'Enviando…';
    try {
      const response = await fetch(form.action, {
        method: 'POST', body,
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'No pudimos registrar el pedido. Revisa los datos e inténtalo de nuevo.');
      try { localStorage.removeItem('charlieCoCart'); } catch (_) { /* Ignore unavailable storage. */ }
      state.cart.clear();
      renderCart();
      const panel = form.closest('.order-card') || form.parentElement;
      const success = document.createElement('div');
      success.className = 'order-success';
      const title = document.createElement('h3');
      title.textContent = 'Tu pedido quedó registrado';
      const message = document.createElement('p');
      message.textContent = `Gracias, ${result.nombre}. Puedes continuar por WhatsApp para confirmar los detalles de entrega.`;
      const number = document.createElement('p');
      number.className = 'order-number';
      number.append('Tu número de pedido es ');
      const code = document.createElement('strong');
      code.textContent = result.codigo || '';
      number.append(code, '. Guárdalo para consultar cómo va.');
      const link = document.createElement('a');
      link.className = 'button button-red';
      link.href = result.whatsappUrl;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = 'Continuar por WhatsApp';
      const track = document.createElement('a');
      track.className = 'order-track';
      track.href = result.consultaUrl || 'pedido/';
      track.textContent = 'Consultar el estado de mi pedido';
      success.append(title, message);
      if (result.codigo) success.append(number);
      success.append(link, track);
      if (panel) {
        panel.replaceChildren(success);
      } else {
        window.location.href = result.whatsappUrl;
      }
    } catch (exception) {
      error.textContent = exception.message || 'No pudimos registrar el pedido. Inténtalo de nuevo.';
      error.hidden = false;
      submitButton.disabled = state.cart.size === 0;
      submitButton.textContent = 'Enviar pedido';
    }
  }

  const menuButton = document.querySelector('.menu-toggle');
  const nav = document.getElementById('site-nav');
  menuButton.addEventListener('click', () => {
    const open = menuButton.getAttribute('aria-expanded') !== 'true';
    menuButton.setAttribute('aria-expanded', String(open));
    menuButton.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    nav.classList.toggle('is-open', open);
  });
  const productsToggle = document.querySelector('.nav-products-toggle');
  const setProductsMenu = (open) => productsToggle.setAttribute('aria-expanded', String(open));
  productsToggle.addEventListener('click', () => setProductsMenu(productsToggle.getAttribute('aria-expanded') !== 'true'));
  document.addEventListener('click', (event) => { if (!event.target.closest('.nav-products')) setProductsMenu(false); });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (productsToggle.getAttribute('aria-expanded') === 'true') { setProductsMenu(false); productsToggle.focus(); }
    else if (nav.classList.contains('is-open')) { menuButton.click(); menuButton.focus(); }
  });
  nav.addEventListener('click', (event) => {
    if (event.target.closest('a')) {
      setProductsMenu(false);
      menuButton.setAttribute('aria-expanded', 'false');
      menuButton.setAttribute('aria-label', 'Abrir menú');
      nav.classList.remove('is-open');
    }
  });
  document.querySelectorAll('[data-category-link]').forEach((link) => {
    link.addEventListener('click', () => {
      const category = link.getAttribute('data-category-link');
      if (!category) return;
      state.category = category;
      renderFilters();
      renderProducts();
    });
  });
  document.getElementById('order-form').addEventListener('submit', submitOrder);
  document.getElementById('year').textContent = String(new Date().getFullYear());
  renderCart();
  loadCatalog();
})();

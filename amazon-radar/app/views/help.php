<?php
/** @var array $user @var bool $hasTags @var string $publicUrl */
$publicOn = !empty($user['public_enabled']);
?>
<header class="page-head">
  <div>
    <h1>Ayuda</h1>
    <p class="page-sub">Cómo encontrar productos, guardar tus preferidos y publicarlos en Instagram y TikTok para ganar comisión.</p>
  </div>
</header>

<nav class="help-toc" aria-label="En esta página">
  <a href="#empezar">Antes de empezar</a>
  <a href="#dia">Día a día</a>
  <a href="#instagram">Instagram</a>
  <a href="#tiktok">TikTok</a>
  <a href="#reglas">Reglas de Afiliados</a>
  <a href="#preguntas">Preguntas</a>
</nav>

<section class="panel help" id="empezar">
  <h2>Antes de empezar <small>(una sola vez)</small></h2>

  <h3>1. Pon tu identificador de afiliado</h3>
  <?php if ($hasTags): ?>
    <p class="help-status"><span class="badge">Listo</span> Ya tienes al menos un identificador guardado.</p>
  <?php else: ?>
    <p class="help-status"><span class="badge badge-pending">Afiliación pendiente</span> Todavía no tienes identificador: tus enlaces no generan comisión.</p>
  <?php endif; ?>
  <ol class="steps">
    <li>Entra a <a href="<?= e(url('afiliacion')) ?>">Afiliación</a>.</li>
    <li>Elige el mercado (por ejemplo amazon.com) y escribe tu identificador tal cual aparece en tu cuenta de Afiliados de Amazon (algo como <code>tunombre-20</code>).</li>
    <li>Toca <b>Guardar identificador</b>.</li>
  </ol>
  <p class="help-tip">En tu cuenta de Afiliados de Amazon, agrega tus perfiles de Instagram y TikTok en la lista de sitios donde compartes enlaces. Amazon lo pide.</p>

  <h3>2. Arma tu página pública</h3>
  <?php if ($publicOn): ?>
    <p class="help-status"><span class="badge">Activa</span> Esta es la dirección para tu biografía:</p>
    <p class="linkline"><span><?= e($publicUrl) ?></span> <button type="button" class="btn-quiet copy" data-copy="<?= e($publicUrl) ?>">Copiar enlace</button></p>
  <?php else: ?>
    <p class="help-status"><span class="badge badge-pending">Sin activar</span> Tu página todavía no es pública.</p>
  <?php endif; ?>
  <ol class="steps">
    <li>Entra a <a href="<?= e(url('mi_perfil')) ?>">Mi perfil</a>.</li>
    <li>Sube tu foto o logo, tu nombre y una descripción corta (por ejemplo: «Pruebo productos de cocina y te cuento cuáles valen la pena»).</li>
    <li>En <b>Dirección de tu página</b> elige una palabra sencilla, como <code>carla-cocina</code>.</li>
    <li>Marca <b>Hacer pública mi página de recomendaciones</b> y toca <b>Guardar perfil</b>.</li>
  </ol>
</section>

<section class="panel help" id="dia">
  <h2>Día a día</h2>

  <h3>Paso 1. Busca productos en Amazon</h3>
  <p>Abre Amazon y mira estas listas, que son gratis:</p>
  <ul>
    <li><b>Más vendidos:</b> lo más comprado de cada categoría.</li>
    <li><b>Productos del momento</b> (Movers &amp; Shakers): lo que más subió en el último día. Aquí está lo «viral».</li>
    <li><b>Novedades más vendidas</b> y <b>Más deseados</b>.</li>
  </ul>
  <p>Cuando un producto te guste, toca <b>Compartir → Copiar enlace</b>.</p>
  <p class="help-tip">Si el enlace es corto (<code>amzn.to/…</code>), ábrelo en el navegador y copia el enlace largo de la barra de direcciones. El radar lo necesita para leer el código del producto.</p>

  <h3>Paso 2. Pásalo al radar</h3>
  <ol class="steps">
    <li>Entra a <a href="<?= e(url('importar')) ?>">Importar</a> → <b>Pegar enlaces</b>.</li>
    <li>Pega uno o varios enlaces, uno por línea.</li>
    <li>Elige la <b>fecha en que los viste</b> y escribe <b>dónde los viste</b> (por ejemplo «Productos del momento · Cocina»).</li>
    <li>Toca <b>Ver vista previa</b>. <b>Nuevo</b> entra al radar; <b>Ya está</b> agrega el dato nuevo con su fecha; <b>Con errores</b> no se guarda y te dice qué corregir.</li>
    <li>Completa título, categoría y puesto si los tienes. Si no, déjalos vacíos: el radar dirá «Sin dato».</li>
    <li>Toca <b>Guardar en el radar</b>.</li>
  </ol>

  <h3>Paso 3. Revisa y guarda tus preferidos</h3>
  <ul>
    <li>En <a href="<?= e(url('radar')) ?>">Radar</a> cada producto es una etiqueta con su puesto, la fuente y la fecha. El <b>puesto</b> es la posición en la lista (#1 es el primero), no cuántos se vendieron.</li>
    <li>Si importas el mismo producto otro día, la etiqueta dice si <b>subió</b> o <b>bajó</b>.</li>
    <li>Toca <b>Guardar</b> en los que te gusten: quedan en <a href="<?= e(url('radar', ['guardados' => '1'])) ?>">Guardados</a>.</li>
    <li>¿Dudas entre varios? <a href="<?= e(url('comparar')) ?>">Comparar</a> pone hasta 4 lado a lado.</li>
  </ul>

  <h3>Paso 4. Prepara la publicación</h3>
  <ol class="steps">
    <li>En la etiqueta del producto, toca <b>Publicar</b>.</li>
    <li>Escribe el texto, elige el canal (Instagram o TikTok), la fecha y sube tus fotos.</li>
    <li>Déjala en <b>Borrador</b> mientras la trabajas y pásala a <b>Listo para revisar</b> cuando esté terminada.</li>
    <li>Toca <b>Copiar enlace</b> para llevarte tu enlace de Amazon con tu identificador.</li>
  </ol>
  <p>El radar no publica por ti: tú publicas en tu red.</p>

  <h3 id="instagram">Paso 5. Publica en Instagram</h3>
  <ul>
    <li><b>Publicación o reel:</b> sube tus fotos o video y pega el texto. En Instagram los enlaces del texto no se pueden tocar, así que escribe «Enlace en mi biografía» y pon tu página pública en tu biografía (Editar perfil → Enlaces).</li>
    <li><b>Historia:</b> usa el sticker de <b>Enlace</b> con tu enlace de Amazon. Ahí sí se puede tocar.</li>
  </ul>

  <h3 id="tiktok">Paso 6. Publica en TikTok</h3>
  <ul>
    <li>Sube tu video, pega el texto y escribe «Enlace en mi biografía».</li>
    <li>Pon tu página pública en tu perfil, si TikTok ya te deja poner un enlace en la biografía. Si todavía no, compártela en comentarios o mensajes directos.</li>
  </ul>

  <h3>Paso 7. Márcala como publicada</h3>
  <ol class="steps">
    <li>Vuelve a <a href="<?= e(url('publicaciones')) ?>">Publicaciones</a> y abre la que publicaste.</li>
    <li>Cambia el estado a <b>Publicado</b> y pega el enlace de tu reel o video.</li>
    <li>Marca <b>Mostrar en mi perfil público</b> y toca <b>Guardar</b>.</li>
  </ol>
  <p>Así aparece en tu página pública con el botón <b>Ver en Amazon</b>. Cuando alguien compra por ahí, Amazon te registra la comisión.</p>
</section>

<section class="panel help" id="reglas">
  <h2>Reglas para no perder tu cuenta de afiliado</h2>
  <ul>
    <li><b>Di siempre que es enlace de afiliado</b>, por ejemplo: «Como afiliado de Amazon, gano una comisión por las compras que cumplen los requisitos». Tu página pública ya lo dice sola; en tus publicaciones agrégalo tú (también sirve <code>#afiliado</code> o <code>#publicidad</code>).</li>
    <li><b>No escribas precios ni estrellas.</b> Cambian todo el tiempo y Amazon no permite mostrarlos copiados a mano.</li>
    <li><b>Usa tus propias fotos y videos.</b> No copies las de Amazon.</li>
    <li><b>No inventes ventas.</b> Puedes decir «está en el #3 de los más vendidos de Cocina» si lo viste.</li>
    <li><b>No publiques productos DEMO:</b> son inventados y no tienen enlace.</li>
  </ul>
</section>

<section class="panel help" id="preguntas">
  <h2>Preguntas rápidas</h2>
  <dl class="help-faq">
    <dt>¿El radar trae los productos solo?</dt>
    <dd>No. Tú pegas los enlaces de lo que ves en Amazon. Las condiciones de Amazon no permiten que un programa saque datos de sus páginas.</dd>
    <dt>¿Por qué dice «Sin dato»?</dt>
    <dd>Ese dato no se escribió al importar, y el radar nunca lo inventa. Puedes agregarlo en la ficha del producto con <b>Añadir una captura nueva</b>.</dd>
    <dt>¿Por qué dice «Afiliación pendiente»?</dt>
    <dd>Falta tu identificador para ese mercado. Agrégalo en <a href="<?= e(url('afiliacion')) ?>">Afiliación</a>.</dd>
    <dt>Tengo un enlace de SiteStripe (<code>amzn.to/…</code>), ¿sirve?</dt>
    <dd>Sí. Pégalo en la ficha del producto, en <b>Tu enlace de afiliado para este producto</b>. Se usa tal cual.</dd>
    <dt>¿Quién ve mi radar?</dt>
    <dd>Solo tú. Lo único público es tu página de recomendaciones, y solo con las publicaciones que marcaste.</dd>
  </dl>
</section>

<?php $err = fn ($k) => !empty($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : ''; ?>
<header class="page-head">
  <div>
    <h1>Afiliación</h1>
    <p class="page-sub">Para cobrar comisión necesitas una cuenta aprobada en el programa de Afiliados de Amazon de cada mercado y su identificador (Tracking ID o Store ID, por ejemplo <code>minombre-20</code>). Mientras no lo tengas, el radar funciona igual: los enlaces salen sin afiliado.</p>
  </div>
</header>

<section class="panel">
  <h2>Estado</h2>
  <?php if (!$rows && !$ownLinks): ?>
    <p><span class="badge badge-pending">Afiliación pendiente</span> No hay identificadores configurados. Puedes seguir guardando productos y preparando publicaciones.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th scope="col">Mercado</th><th scope="col">Identificador</th><th scope="col">Actualizado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr><td data-th="Mercado"><?= e($r['marketplace']) ?></td><td data-th="Identificador"><code><?= e($r['tag']) ?></code></td><td data-th="Actualizado"><?= e(fecha($r['updated_at'])) ?></td>
              <td data-th=""><form method="post" action="<?= e(url('afiliacion')) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="quitar"><input type="hidden" name="marketplace" value="<?= e($r['marketplace']) ?>"><button class="btn-icon" type="submit" aria-label="Quitar el identificador de <?= e($r['marketplace']) ?>" data-confirm="¿Quitar este identificador?"><?= icon('trash') ?></button></form></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($ownLinks): ?><p class="muted"><?= (int) $ownLinks ?> producto(s) usan un enlace de afiliado propio, guardado en su ficha.</p><?php endif; ?>
    <?php $missing = array_diff($usedMarkets, array_column($rows, 'marketplace')); if ($missing): ?>
      <p><span class="badge badge-pending">Pendiente</span> Tienes productos de <?= e(implode(', ', $missing)) ?> sin identificador: esos enlaces no generan comisión.</p>
    <?php endif; ?>
  <?php endif; ?>
</section>

<form method="post" action="<?= e(url('afiliacion')) ?>" class="panel form-grid">
  <h2 class="span-2">Agregar o cambiar un identificador</h2>
  <?= csrf_field() ?>
  <label class="field"><span>Mercado</span><select name="marketplace" required><?php foreach (marketplaces() as $k => $m): ?><option value="<?= e($k) ?>"<?= in_array($k, $usedMarkets, true) && !in_array($k, array_column($rows, 'marketplace'), true) ? ' selected' : '' ?>><?= e($k . ' · ' . $m['name']) ?></option><?php endforeach; ?></select><?= $err('marketplace') ?></label>
  <label class="field"><span>Identificador de afiliado</span><input type="text" name="tag" maxlength="64" required autocomplete="off" spellcheck="false" placeholder="minombre-20"><?= $err('tag') ?></label>
  <p class="hint span-2">El radar no puede comprobar con Amazon que el identificador es válido: cópialo exacto de tu cuenta. Los enlaces se arman como <code>https://www.amazon.com/dp/ASIN?tag=tu-identificador</code>, sin otros parámetros. Si prefieres el enlace que te da SiteStripe, pégalo en la ficha de cada producto y se usará tal cual.</p>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="guardar">Guardar identificador</button></div>
</form>

<aside class="panel panel-quiet">
  <h2>Qué hace falta para ganar comisión</h2>
  <ul class="plain-list">
    <li>Registrarte en el programa de Afiliados del mercado donde comprará tu público (Amazon.com, Amazon.es, Amazon.com.mx…). Cada mercado tiene su cuenta e identificador.</li>
    <li>Conseguir las ventas que el programa exige en los primeros 180 días para que aprueben la cuenta.</li>
    <li>Decir en cada publicación que el enlace es de afiliado.</li>
    <li>No mostrar precios ni estrellas copiados a mano: el programa solo los permite con datos actualizados de su API.</li>
  </ul>
</aside>

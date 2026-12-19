<header class="page-head"><div><h1>Invitaciones</h1><p class="page-sub">Solo entra quien tenga un código. Cada código sirve una vez.</p></div></header>
<?php if ($newCode): $link = rtrim((string) cfg('base_url', ''), '/') . '/index.php?r=registro&codigo=' . $newCode; ?>
  <section class="panel panel-ok">
    <h2>Código creado</h2>
    <p class="code-big"><code><?= e($newCode) ?></code></p>
    <p class="linkline"><span><?= e($link) ?></span> <button type="button" class="btn-quiet copy" data-copy="<?= e($link) ?>">Copiar enlace</button></p>
  </section>
<?php endif; ?>
<form method="post" action="<?= e(url('invitaciones')) ?>" class="panel form-grid">
  <?= csrf_field() ?>
  <label class="field"><span>Para quién (nota)</span><input type="text" name="nota" maxlength="120" placeholder="Ej. Laura, cuenta de cocina"></label>
  <label class="field"><span>Vence en (días)</span><input type="number" name="dias" min="1" max="60" value="14" inputmode="numeric"></label>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="crear"><?= icon('plus') ?><span>Crear código</span></button></div>
</form>
<section class="panel">
  <h2>Códigos</h2>
  <?php if ($invites): ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th scope="col">Código</th><th scope="col">Nota</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
    <tbody><?php foreach ($invites as $i): $expired = !$i['used_by'] && strtotime($i['expires_at']) < time(); ?>
      <tr><td data-th="Código"><code><?= e($i['code']) ?></code></td><td data-th="Nota"><?= or_missing($i['note']) ?></td>
        <td data-th="Estado"><?= $i['used_by'] ? 'Usado por ' . e($i['used_name']) . ' el ' . e(fecha($i['used_at'])) : ($expired ? 'Vencido' : 'Disponible hasta el ' . e(fecha($i['expires_at']))) ?></td>
        <td data-th=""><?php if (!$i['used_by']): ?><form method="post" action="<?= e(url('invitaciones')) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="anular"><input type="hidden" name="id" value="<?= (int) $i['id'] ?>"><button class="btn-icon" type="submit" aria-label="Anular código" data-confirm="¿Anular este código?"><?= icon('trash') ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php else: ?><p class="muted">Todavía no has creado códigos.</p><?php endif; ?>
</section>
<section class="panel">
  <h2>Cuentas</h2>
  <div class="table-wrap"><table class="table"><thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Desde</th><th scope="col">Perfil público</th></tr></thead>
    <tbody><?php foreach ($users as $u): ?><tr><td data-th="Nombre"><?= e($u['display_name']) ?><?= (int) $u['is_admin'] ? ' <span class="badge">Administración</span>' : '' ?></td><td data-th="Correo"><?= e($u['email']) ?></td><td data-th="Desde"><?= e(fecha($u['created_at'])) ?></td><td data-th="Perfil público"><?= (int) $u['public_enabled'] ? 'Sí' : 'No' ?></td></tr><?php endforeach; ?></tbody></table></div>
</section>

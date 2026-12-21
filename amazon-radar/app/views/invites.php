<header class="page-head"><div><h1><?= e(t('nav.invites')) ?></h1><p class="page-sub"><?= e(t('inv.sub')) ?></p></div></header>
<?php if ($newCode): $link = rtrim((string) cfg('base_url', ''), '/') . '/' . url('registro', ['codigo' => $newCode] + (locale() !== default_locale() ? ['lang' => locale()] : [])); ?>
  <section class="panel panel-ok">
    <h2><?= e(t('inv.created')) ?></h2>
    <p class="code-big"><code><?= e($newCode) ?></code></p>
    <p class="linkline"><span><?= e($link) ?></span> <button type="button" class="btn-quiet copy" data-copy="<?= e($link) ?>"><?= e(t('common.copy_link')) ?></button></p>
  </section>
<?php endif; ?>
<form method="post" action="<?= e(url('invitaciones')) ?>" class="panel form-grid">
  <?= csrf_field() ?>
  <label class="field"><span><?= e(t('inv.note')) ?></span><input type="text" name="nota" maxlength="120" placeholder="<?= e(t('inv.note_ph')) ?>"></label>
  <label class="field"><span><?= e(t('inv.days')) ?></span><input type="number" name="dias" min="1" max="60" value="14" inputmode="numeric"></label>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="crear"><?= icon('plus') ?><span><?= e(t('inv.create')) ?></span></button></div>
</form>
<section class="panel">
  <h2><?= e(t('inv.codes')) ?></h2>
  <?php if ($invites): ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th scope="col"><?= e(t('inv.code')) ?></th><th scope="col"><?= e(t('inv.note_col')) ?></th><th scope="col"><?= e(t('common.status')) ?></th><th scope="col"><span class="sr-only"><?= e(t('common.actions')) ?></span></th></tr></thead>
    <tbody><?php foreach ($invites as $i): $expired = !$i['used_by'] && strtotime($i['expires_at']) < time(); ?>
      <tr><td data-th="<?= e(t('inv.code')) ?>"><code><?= e($i['code']) ?></code></td><td data-th="<?= e(t('inv.note_col')) ?>"><?= or_missing($i['note']) ?></td>
        <td data-th="<?= e(t('common.status')) ?>"><?= e($i['used_by'] ? t('inv.used', ['name' => $i['used_name'], 'date' => fecha($i['used_at'])]) : ($expired ? t('inv.expired') : t('inv.available', ['date' => fecha($i['expires_at'])]))) ?></td>
        <td data-th=""><?php if (!$i['used_by']): ?><form method="post" action="<?= e(url('invitaciones')) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="anular"><input type="hidden" name="id" value="<?= (int) $i['id'] ?>"><button class="btn-icon" type="submit" aria-label="<?= e(t('inv.cancel')) ?>" data-confirm="<?= e(t('inv.cancel_confirm')) ?>"><?= icon('trash') ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php else: ?><p class="muted"><?= e(t('inv.none')) ?></p><?php endif; ?>
</section>
<section class="panel">
  <h2><?= e(t('inv.accounts')) ?></h2>
  <div class="table-wrap"><table class="table"><thead><tr><th scope="col"><?= e(t('inv.name')) ?></th><th scope="col"><?= e(t('inv.email')) ?></th><th scope="col"><?= e(t('inv.since')) ?></th><th scope="col"><?= e(t('inv.public')) ?></th></tr></thead>
    <tbody><?php foreach ($users as $u): ?><tr><td data-th="<?= e(t('inv.name')) ?>"><?= e($u['display_name']) ?><?= (int) $u['is_admin'] ? ' <span class="badge">' . e(t('inv.admin')) . '</span>' : '' ?></td><td data-th="<?= e(t('inv.email')) ?>"><?= e($u['email']) ?></td><td data-th="<?= e(t('inv.since')) ?>"><?= e(fecha($u['created_at'])) ?></td><td data-th="<?= e(t('inv.public')) ?>"><?= e((int) $u['public_enabled'] ? t('common.yes') : t('common.no')) ?></td></tr><?php endforeach; ?></tbody></table></div>
</section>

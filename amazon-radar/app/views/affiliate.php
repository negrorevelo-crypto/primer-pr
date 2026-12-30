<?php $err = fn ($k) => !empty($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : ''; ?>
<header class="page-head">
  <div>
    <h1><?= e(t('nav.affiliate')) ?></h1>
    <p class="page-sub"><?= t('aff.sub') ?></p>
  </div>
</header>

<section class="panel">
  <h2><?= e(t('common.status')) ?></h2>
  <?php if (!$rows && !$ownLinks): ?>
    <p><span class="badge badge-pending"><?= e(t('aff.pending')) ?></span> <?= e(t('aff.none')) ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th scope="col"><?= e(t('common.market')) ?></th><th scope="col"><?= e(t('aff.id')) ?></th><th scope="col"><?= e(t('aff.updated')) ?></th><th scope="col"><span class="sr-only"><?= e(t('common.actions')) ?></span></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr><td data-th="<?= e(t('common.market')) ?>"><?= e($r['marketplace']) ?></td><td data-th="<?= e(t('aff.id')) ?>"><code><?= e($r['tag']) ?></code></td><td data-th="<?= e(t('aff.updated')) ?>"><?= e(fecha($r['updated_at'])) ?></td>
              <td data-th=""><form method="post" action="<?= e(url('afiliacion')) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="quitar"><input type="hidden" name="marketplace" value="<?= e($r['marketplace']) ?>"><button class="btn-icon" type="submit" aria-label="<?= e(t('aff.remove_aria', ['market' => $r['marketplace']])) ?>" data-confirm="<?= e(t('aff.remove_confirm')) ?>"><?= icon('trash') ?></button></form></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($ownLinks): ?><p class="muted"><?= e(tn('aff.own_links', (int) $ownLinks)) ?></p><?php endif; ?>
    <?php $missingMarkets = array_diff($usedMarkets, array_column($rows, 'marketplace')); if ($missingMarkets): ?>
      <p><span class="badge badge-pending"><?= e(t('aff.pending_short')) ?></span> <?= e(t('aff.missing', ['markets' => implode(', ', $missingMarkets)])) ?></p>
    <?php endif; ?>
  <?php endif; ?>
</section>

<form method="post" action="<?= e(url('afiliacion')) ?>" class="panel form-grid">
  <h2 class="span-2"><?= e(t('aff.form_title')) ?></h2>
  <?= csrf_field() ?>
  <label class="field"><span><?= e(t('common.market')) ?></span><select name="marketplace" required><?php foreach (marketplaces() as $k => $m): ?><option value="<?= e($k) ?>"<?= in_array($k, $usedMarkets, true) && !in_array($k, array_column($rows, 'marketplace'), true) ? ' selected' : '' ?>><?= e($k . ' · ' . $m['name']) ?></option><?php endforeach; ?></select><?= $err('marketplace') ?></label>
  <label class="field"><span><?= e(t('aff.id_label')) ?></span><input type="text" name="tag" maxlength="64" required autocomplete="off" spellcheck="false" placeholder="<?= e(t('aff.id_ph')) ?>"><?= $err('tag') ?></label>
  <p class="hint span-2"><?= t('aff.hint') ?></p>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="guardar"><?= e(t('aff.save')) ?></button></div>
</form>

<aside class="panel panel-quiet">
  <h2><?= e(t('aff.need_title')) ?></h2>
  <ul class="plain-list">
    <li><?= e(t('aff.need_1')) ?></li>
    <li><?= e(t('aff.need_2')) ?></li>
    <li><?= e(t('aff.need_3')) ?></li>
    <li><?= e(t('aff.need_4')) ?></li>
  </ul>
</aside>

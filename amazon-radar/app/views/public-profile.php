<?php $channels = channels(); ?>
<div class="pub">
  <div class="pub-top">
    <?php partial('lang-switch', ['class' => 'lang-public', 'href' => fn ($code) => public_profile_url($owner['slug'], $code)]); ?>
  </div>
  <?php if ($isOwner && !(int) $owner['public_enabled']): ?><p class="notice notice-error"><?= e(t('pub.preview_notice')) ?></p><?php endif; ?>
  <header class="pub-head">
    <?php if ($owner['avatar_path']): ?><img class="avatar avatar-lg" src="<?= e(media_url($owner['avatar_path'])) ?>" alt="" width="112" height="112"><?php else: ?><span class="avatar avatar-lg avatar-empty" aria-hidden="true"><?= e(mb_substr($owner['display_name'], 0, 1)) ?></span><?php endif; ?>
    <div>
      <h1><?= e($owner['display_name']) ?></h1>
      <?php if ($owner['bio']): ?><p class="pub-bio"><?= nl2br(e($owner['bio'])) ?></p><?php endif; ?>
    </div>
  </header>
  <?php if ($hasAffiliate): ?>
    <p class="disclosure"><?= e(t('pub.disclosure')) ?></p>
  <?php endif; ?>
  <?php if ($posts): ?>
    <ul class="pub-list">
      <?php foreach ($posts as $post): ?>
        <li class="label pub-item">
          <header class="label-head">
            <span class="label-market"><?= $post['marketplace'] ? e($post['marketplace']) : e(t('pub.recommendation')) ?></span>
            <span class="label-rank pub-channel"><small><?= e(t('common.channel')) ?></small><b><?= e($channels[$post['channel']] ?? $channels['otro']) ?></b></span>
          </header>
          <div class="pub-body">
            <?php if ($post['media']): ?><img class="pub-img" src="<?= e(media_url($post['media'][0]['path'])) ?>" alt="" loading="lazy"><?php endif; ?>
            <div class="pub-text">
              <h2><?= e($post['product_title'] ?: $post['title']) ?></h2>
              <?php if ($post['body']): ?><p><?= nl2br(e(mb_strimwidth($post['body'], 0, 600, '…'))) ?></p><?php endif; ?>
            </div>
          </div>
          <footer class="label-foot">
            <?php if ($post['asin']): ?><div class="label-code"><?= barcode_svg($post['asin']) ?><span class="label-asin">ASIN <?= e($post['asin']) ?></span></div><?php endif; ?>
            <p class="pub-links">
              <?php if (!empty($post['link']['url'])): ?><a class="btn" href="<?= e($post['link']['url']) ?>" target="_blank" rel="noopener noreferrer sponsored"><?= icon('external') ?><span><?= e(t('pub.view_amazon')) ?></span></a><?php endif; ?>
              <?php if ($post['published_url']): ?><a class="btn-quiet" href="<?= e($post['published_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(t('pub.view_on', ['channel' => $channels[$post['channel']] ?? $channels['otro']])) ?></a><?php endif; ?>
            </p>
          </footer>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="empty"><?= e(t('pub.empty')) ?></p>
  <?php endif; ?>
  <footer class="pub-foot">
    <?php if ($isOwner): ?><a href="<?= e(url('mi_perfil')) ?>"><?= e(t('pub.back_panel')) ?></a><?php endif; ?>
    <?php partial('credit'); ?>
  </footer>
</div>

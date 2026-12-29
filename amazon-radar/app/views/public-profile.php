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
  <?php if ($isOwner && (!$posts || array_sum($gaps) > 0)): $pub = t('status.publicado'); ?>
    <aside class="notice owner-note" aria-label="<?= e(t('pubo.title')) ?>">
      <p><strong><?= e(t('pubo.title')) ?>.</strong> <?= e(t('pubo.intro', ['published' => $pub])) ?></p>
      <?php if (array_sum($gaps) > 0): ?>
        <ul>
          <?php if ($gaps['saved']): ?><li><?= e(tn('pubo.saved', $gaps['saved'])) ?></li><?php endif; ?>
          <?php if ($gaps['draft']): ?><li><?= e(tn('pubo.draft', $gaps['draft'])) ?></li><?php endif; ?>
          <?php if ($gaps['hidden']): ?><li><?= e(tn('pubo.hidden', $gaps['hidden'], ['published' => $pub])) ?></li><?php endif; ?>
          <?php if ($gaps['demo']): ?><li><?= e(tn('pubo.demo', $gaps['demo'])) ?></li><?php endif; ?>
          <?php if ($gaps['nophoto']): ?><li><?= e(tn('pubo.nophoto', $gaps['nophoto'])) ?></li><?php endif; ?>
        </ul>
      <?php endif; ?>
      <p class="owner-links"><a href="<?= e(url('publicaciones')) ?>"><?= e(t('pubo.go_posts')) ?></a><?php if ($gaps['saved']): ?> · <a href="<?= e(url('radar', ['guardados' => '1'])) ?>"><?= e(t('pubo.go_saved')) ?></a><?php endif; ?></p>
    </aside>
  <?php endif; ?>
  <?php if ($posts): ?>
    <ul class="pub-list">
      <?php foreach ($posts as $post): ?>
        <li class="label pub-item">
          <header class="label-head">
            <span class="label-market"><?= $post['marketplace'] ? e($post['marketplace']) : e(t('pub.recommendation')) ?></span>
            <span class="label-rank pub-channel"><small><?= e(t('common.channel')) ?></small><b><?= e($channels[$post['channel']] ?? $channels['otro']) ?></b></span>
          </header>
          <div class="pub-body<?= ($post['media'] || $isOwner) ? ' has-media' : '' ?>">
            <?php if ($post['media']): ?>
              <div class="pub-media">
                <a href="<?= e(media_url($post['media'][0]['path'])) ?>" target="_blank" rel="noopener"><img class="pub-img" src="<?= e(media_url($post['media'][0]['path'])) ?>" alt="<?= e($post['product_title'] ?: $post['title']) ?>" loading="lazy"></a>
                <?php if (count($post['media']) > 1): ?>
                  <div class="pub-thumbs">
                    <?php foreach (array_slice($post['media'], 1) as $i => $m): ?><a href="<?= e(media_url($m['path'])) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('pub.photo_n', ['n' => $i + 2])) ?>"><img src="<?= e(media_url($m['path'])) ?>" alt="" loading="lazy"></a><?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php elseif ($isOwner): ?>
              <a class="pub-media pub-nophoto" href="<?= e(url('publicacion', ['id' => $post['id']])) ?>"><?= icon('camera') ?><span><?= e(t('pubo.add_photo')) ?></span></a>
            <?php endif; ?>
            <div class="pub-text">
              <h2><?= e($post['product_title'] ?: $post['title']) ?></h2>
              <?php if ($post['product_category']): ?><p class="pub-cat"><?= e($post['product_category']) ?></p><?php endif; ?>
              <?php if ($post['body']): ?><div class="pub-desc"><?= nl2br(e($post['body'])) ?></div><?php endif; ?>
            </div>
          </div>
          <footer class="label-foot">
            <?php if ($post['asin']): ?><span class="pub-asin">ASIN <?= e($post['asin']) ?></span><?php endif; ?>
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

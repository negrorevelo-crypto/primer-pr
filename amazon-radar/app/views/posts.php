<?php
$statuses = post_statuses();
$channels = channels();
?>
<header class="page-head">
  <div>
    <h1><?= e(t('nav.posts')) ?></h1>
    <p class="page-sub"><?= e(t('posts.sub')) ?></p>
  </div>
  <a class="btn" href="<?= e(url('publicacion')) ?>"><?= icon('plus') ?><span><?= e(t('posts.new')) ?></span></a>
</header>
<nav class="tabs" aria-label="<?= e(t('common.status')) ?>">
  <a href="<?= e(url('publicaciones')) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>><?= e(t('posts.all')) ?> <span class="count"><?= e(numero(array_sum(array_map('intval', $counts)))) ?></span></a>
  <?php foreach ($statuses as $k => $label): ?>
    <a href="<?= e(url('publicaciones', ['estado' => $k])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="count"><?= e(numero($counts[$k] ?? 0)) ?></span></a>
  <?php endforeach; ?>
</nav>
<?php if ($posts): ?>
  <div class="table-wrap">
    <table class="table posts-table">
      <thead><tr><th scope="col"><?= e(t('posts.post')) ?></th><th scope="col"><?= e(t('common.channel')) ?></th><th scope="col"><?= e(t('common.date')) ?></th><th scope="col"><?= e(t('common.status')) ?></th><th scope="col"><?= e(t('common.product')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($posts as $post): ?>
          <tr>
            <td data-th="<?= e(t('posts.post')) ?>"><a href="<?= e(url('publicacion', ['id' => $post['id']])) ?>"><strong><?= e($post['title']) ?></strong></a><?= (int) $post['media_count'] ? '<br><span class="muted small">' . e(tn('posts.images', (int) $post['media_count'])) . '</span>' : '' ?></td>
            <td data-th="<?= e(t('common.channel')) ?>"><?= e($channels[$post['channel']] ?? $post['channel']) ?></td>
            <td data-th="<?= e(t('common.date')) ?>" class="nowrap"><?= $post['scheduled_at'] ? e(fecha($post['scheduled_at'], true)) : missing(t('posts.no_date')) ?></td>
            <td data-th="<?= e(t('common.status')) ?>"><span class="badge badge-<?= e($post['status']) ?>"><?= e($statuses[$post['status']] ?? $post['status']) ?></span><?= (int) $post['show_on_profile'] ? '<br><span class="muted small">' . e(t('posts.on_profile')) . '</span>' : '' ?></td>
            <td data-th="<?= e(t('common.product')) ?>"><?= $post['product_title'] || $post['asin'] ? e(mb_strimwidth($post['product_title'] ?: $post['asin'], 0, 60, '…')) . ((int) $post['product_is_demo'] ? ' <span class="tag-demo">DEMO</span>' : '') : missing(t('posts.no_product')) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <section class="empty">
    <h2><?= e($status === '' ? t('posts.empty_title') : t('posts.empty_status', ['status' => $statuses[$status] ?? ''])) ?></h2>
    <p><?= e(t('posts.empty_text')) ?></p>
    <p><a class="btn" href="<?= e(url('radar', ['guardados' => '1'])) ?>"><?= e(t('posts.see_saved')) ?></a></p>
  </section>
<?php endif; ?>

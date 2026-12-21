<?php
/** @var string $content */
$nav = [
    'radar' => [t('nav.radar'), url('radar'), 'radar'],
    'guardados' => [t('nav.saved'), url('radar', ['guardados' => '1']), 'saved'],
    'comparar' => [t('nav.compare'), url('comparar'), 'compare'],
    'importar' => [t('nav.import'), url('importar'), 'import'],
    'publicaciones' => [t('nav.posts'), url('publicaciones'), 'posts'],
    'mi_perfil' => [t('nav.profile'), url('mi_perfil'), 'profile'],
    'afiliacion' => [t('nav.affiliate'), url('afiliacion'), 'link'],
];
if (!empty($user['is_admin'])) {
    $nav['invitaciones'] = [t('nav.invites'), url('invitaciones'), 'users'];
}
$nav['ayuda'] = [t('nav.help'), url('ayuda'), 'help'];
$active = $active ?? '';
?><!DOCTYPE html>
<html lang="<?= e(html_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#7a5230">
<meta name="robots" content="noindex">
<title><?= e($pageTitle ?? t('nav.radar')) ?> · <?= e(t('brand.app')) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<script src="<?= e(asset('app.js')) ?>" defer></script>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head>
<body class="shell">
<a class="skip" href="#contenido"><?= e(t('nav.skip')) ?></a>
<header class="topbar">
  <a class="brand" href="<?= e(url('radar')) ?>"><?php partial('brand'); ?></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu"><?= icon('menu') ?><span><?= e(t('nav.menu')) ?></span></button>
</header>
<aside class="rail" id="menu">
  <a class="brand brand-rail" href="<?= e(url('radar')) ?>"><?php partial('brand'); ?></a>
  <nav aria-label="<?= e(t('nav.aria')) ?>">
    <ul>
      <?php foreach ($nav as $key => [$label, $href, $ic]): ?>
      <li><a href="<?= e($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <div class="rail-foot">
    <p class="rail-user"><?= e($user['display_name'] ?? '') ?></p>
    <?php if (!empty($user['public_enabled'])): ?>
      <a class="rail-public" href="<?= e(url('perfil', ['u' => $user['slug']] + (locale() !== default_locale() ? ['lang' => locale()] : []))) ?>"><?= icon('external') ?><span><?= e(t('nav.public_profile')) ?></span></a>
    <?php endif; ?>
    <form method="post" action="<?= e(url('salir')) ?>"><?= csrf_field() ?><button class="rail-logout" type="submit"><?= icon('logout') ?><span><?= e(t('nav.logout')) ?></span></button></form>
    <?php partial('lang-switch', ['class' => 'lang-rail']); ?>
    <?php partial('credit', ['onDark' => true]); ?>
  </div>
</aside>
<main class="main" id="contenido" tabindex="-1">
  <?php partial('flashes', ['flashes' => $flashes]); ?>
  <?= $content ?>
</main>
<div class="toast" role="status" aria-live="polite" hidden></div>
<?php partial('js-strings'); ?>
</body>
</html>

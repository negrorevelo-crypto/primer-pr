<?php
/** @var string $content */
$nav = [
    'panel' => [t('nav.dashboard'), url('panel'), 'home'],
    'radar' => [t('nav.products'), url('radar'), 'box'],
    'importar' => [t('nav.import'), url('importar'), 'camera'],
    'guardados' => [t('nav.saved'), url('radar', ['guardados' => '1']), 'saved'],
    'comparar' => [t('nav.compare'), url('comparar'), 'compare'],
    'publicaciones' => [t('nav.posts'), url('publicaciones'), 'posts'],
];
$account = [
    'mi_perfil' => [t('nav.profile'), url('mi_perfil'), 'profile'],
    'afiliacion' => [t('nav.affiliate'), url('afiliacion'), 'link'],
];
if (!empty($user['is_admin'])) {
    $account['invitaciones'] = [t('nav.invites'), url('invitaciones'), 'users'];
}
$active = $active ?? '';
$navList = function (array $items) use ($active) {
    foreach ($items as $key => [$label, $href, $ic]) {
        echo '<li><a href="' . e($href) . '"' . ($key === $active ? ' aria-current="page"' : '') . '>' . icon($ic) . '<span>' . e($label) . '</span></a></li>';
    }
};
$name = (string) ($user['display_name'] ?? '');
$initials = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($name)) ?: [], 0, 2)))) ?: '·';
$publicHref = url('perfil', ['u' => $user['slug']] + (locale() !== default_locale() ? ['lang' => locale()] : []));
?><!DOCTYPE html>
<html lang="<?= e(html_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b1b3f">
<meta name="robots" content="noindex">
<title><?= e($pageTitle ?? t('nav.dashboard')) ?> · <?= e(t('brand.app')) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<script src="<?= e(asset('app.js')) ?>" defer></script>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head>
<body class="shell">
<a class="skip" href="#contenido"><?= e(t('nav.skip')) ?></a>
<aside class="rail" id="menu">
  <a class="brand brand-rail" href="<?= e(url('panel')) ?>"><?php partial('brand'); ?></a>
  <nav aria-label="<?= e(t('nav.aria')) ?>">
    <ul><?php $navList($nav); ?></ul>
    <ul class="rail-group"><?php $navList($account); ?></ul>
    <ul class="rail-group"><?php $navList(['ayuda' => [t('nav.help_long'), url('ayuda'), 'help']]); ?></ul>
  </nav>
  <div class="rail-foot"><?php partial('credit', ['onDark' => true, 'productOf' => true]); ?></div>
</aside>
<div class="workspace">
  <header class="topbar">
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu"><?= icon('menu') ?><span class="sr-only"><?= e(t('nav.menu')) ?></span></button>
    <a class="brand brand-top" href="<?= e(url('panel')) ?>"><?php partial('brand'); ?></a>
    <div class="topbar-tools">
      <?php partial('lang-switch', ['menu' => true]); ?>
      <details class="pop user-pop">
        <summary><span class="avatar-chip" aria-hidden="true"><?= e($initials) ?></span><span class="user-name"><?= e($name) ?></span><?= icon('chevron') ?></summary>
        <div class="pop-menu">
          <?php if (!empty($user['public_enabled'])): ?>
            <a class="rail-public" href="<?= e($publicHref) ?>"><?= icon('external') ?><span><?= e(t('nav.public_profile')) ?></span></a>
          <?php endif; ?>
          <a href="<?= e(url('mi_perfil')) ?>"><?= icon('profile') ?><span><?= e(t('nav.profile')) ?></span></a>
          <form method="post" action="<?= e(url('salir')) ?>"><?= csrf_field() ?><button class="rail-logout" type="submit"><?= icon('logout') ?><span><?= e(t('nav.logout')) ?></span></button></form>
        </div>
      </details>
    </div>
  </header>
  <main class="main" id="contenido" tabindex="-1">
    <?php partial('flashes', ['flashes' => $flashes]); ?>
    <?= $content ?>
  </main>
</div>
<div class="toast" role="status" aria-live="polite" hidden></div>
<?php partial('js-strings'); ?>
</body>
</html>

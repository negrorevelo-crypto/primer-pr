<?php
/** @var string $content */
$nav = [
    'radar' => ['Radar', url('radar'), 'radar'],
    'guardados' => ['Guardados', url('radar', ['guardados' => '1']), 'saved'],
    'comparar' => ['Comparar', url('comparar'), 'compare'],
    'importar' => ['Importar', url('importar'), 'import'],
    'publicaciones' => ['Publicaciones', url('publicaciones'), 'posts'],
    'mi_perfil' => ['Mi perfil', url('mi_perfil'), 'profile'],
    'afiliacion' => ['Afiliación', url('afiliacion'), 'link'],
];
if (!empty($user['is_admin'])) {
    $nav['invitaciones'] = ['Invitaciones', url('invitaciones'), 'users'];
}
$nav['ayuda'] = ['Ayuda', url('ayuda'), 'help'];
$active = $active ?? '';
?><!DOCTYPE html>
<html lang="es-CO">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#7a5230">
<meta name="robots" content="noindex">
<title><?= e($pageTitle ?? 'Radar') ?> · Radar Amazon</title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<script src="<?= e(asset('app.js')) ?>" defer></script>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head>
<body class="shell">
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="topbar">
  <a class="brand" href="<?= e(url('radar')) ?>"><?php partial('brand'); ?></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu"><?= icon('menu') ?><span>Menú</span></button>
</header>
<aside class="rail" id="menu">
  <a class="brand brand-rail" href="<?= e(url('radar')) ?>"><?php partial('brand'); ?></a>
  <nav aria-label="Secciones">
    <ul>
      <?php foreach ($nav as $key => [$label, $href, $ic]): ?>
      <li><a href="<?= e($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <div class="rail-foot">
    <p class="rail-user"><?= e($user['display_name'] ?? '') ?></p>
    <?php if (!empty($user['public_enabled'])): ?>
      <a class="rail-public" href="<?= e(url('perfil', ['u' => $user['slug']])) ?>"><?= icon('external') ?><span>Ver mi perfil público</span></a>
    <?php endif; ?>
    <form method="post" action="<?= e(url('salir')) ?>"><?= csrf_field() ?><button class="rail-logout" type="submit"><?= icon('logout') ?><span>Salir</span></button></form>
  </div>
</aside>
<main class="main" id="contenido" tabindex="-1">
  <?php partial('flashes', ['flashes' => $flashes]); ?>
  <?= $content ?>
</main>
<div class="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>

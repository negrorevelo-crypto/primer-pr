<!DOCTYPE html>
<html lang="es-CO">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#7a5230">
<meta name="robots" content="noindex">
<title><?= e($pageTitle ?? 'Radar') ?> · Radar Amazon</title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body class="plain">
<main class="plain-main" id="contenido">
  <a class="brand brand-plain" href="<?= e(url('entrar')) ?>"><?php partial('brand'); ?></a>
  <?php partial('flashes', ['flashes' => $flashes]); ?>
  <?= $content ?>
</main>
</body>
</html>

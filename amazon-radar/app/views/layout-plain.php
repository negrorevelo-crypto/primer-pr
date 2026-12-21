<!DOCTYPE html>
<html lang="<?= e(html_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b1b3f">
<meta name="robots" content="noindex">
<title><?= e($pageTitle ?? t('nav.radar')) ?> · <?= e(t('brand.app')) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body class="plain">
<main class="plain-main" id="contenido">
  <div class="plain-top">
    <a class="brand brand-plain" href="<?= e(url('entrar')) ?>"><?php partial('brand'); ?></a>
    <?php partial('lang-switch', ['class' => 'lang-plain']); ?>
  </div>
  <?php partial('flashes', ['flashes' => $flashes]); ?>
  <?= $content ?>
  <footer class="plain-foot"><?php partial('credit', ['onDark' => true]); ?></footer>
</main>
</body>
</html>

<?php /** @var array $alternates código => URL absoluta; @var string $canonical */ ?>
<!DOCTYPE html>
<html lang="<?= e(html_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#f3f6fb">
<title><?= e($pageTitle ?? t('brand.public_suffix')) ?> · <?= e(t('brand.public_suffix')) ?></title>
<?php if (!empty($metaDescription)): ?><meta name="description" content="<?= e($metaDescription) ?>"><?php endif; ?>
<?php if (!empty($canonical)): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<?php foreach ($alternates ?? [] as $code => $href): ?>
<link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e($href) ?>">
<?php endforeach; ?>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body class="public">
<?= $content ?>
</body>
</html>

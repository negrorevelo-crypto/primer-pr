<?php /** Selector de idioma por nombre (sin banderas). Conserva la página y sus filtros. @var string $class */ ?>
<nav class="lang-switch <?= e($class ?? '') ?>" aria-label="<?= e(t('lang.label')) ?>">
  <?php foreach (available_locales() as $code => $name): ?>
    <?php if ($code === locale()): ?>
      <span class="lang-current" lang="<?= e($code) ?>" aria-current="true"><?= e($name) ?></span>
    <?php else: ?>
      <a href="<?= e(($href ?? null) ? $href($code) : switch_locale_url($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"><?= e($name) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>

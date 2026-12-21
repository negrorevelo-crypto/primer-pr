<?php
/**
 * Selector de idioma por nombre (sin banderas, manual de imagen sección 13). Conserva la página y sus filtros.
 * @var string $class @var callable|null $href @var bool $menu  (menú desplegable de la barra superior)
 */
$menu = $menu ?? false;
$codeOf = fn (string $c) => strtoupper(substr($c, 0, 2));
$links = function () use ($href, $menu, $codeOf) {
    foreach (available_locales() as $code => $name) {
        $short = $menu ? '<span class="lang-code">' . e($codeOf($code)) . '</span>' : '';
        if ($code === locale()) {
            echo '<span class="lang-current" lang="' . e($code) . '" aria-current="true">' . $short . '<span class="lang-name">' . e($name) . '</span>' . ($menu ? icon('check') : '') . '</span>';
        } else {
            $to = ($href ?? null) ? $href($code) : switch_locale_url($code);
            echo '<a href="' . e($to) . '" lang="' . e($code) . '" hreflang="' . e($code) . '">' . $short . '<span class="lang-name">' . e($name) . '</span></a>';
        }
    }
};
?>
<?php if ($menu): ?>
<details class="pop lang-pop">
  <summary aria-label="<?= e(t('lang.label')) ?>: <?= e(available_locales()[locale()] ?? locale()) ?>"><?= icon('globe') ?><span><?= e($codeOf(locale())) ?></span><?= icon('chevron') ?></summary>
  <nav class="lang-switch pop-menu" aria-label="<?= e(t('lang.label')) ?>"><?php $links(); ?></nav>
</details>
<?php else: ?>
<nav class="lang-switch <?= e($class ?? '') ?>" aria-label="<?= e(t('lang.label')) ?>"><?php $links(); ?></nav>
<?php endif; ?>

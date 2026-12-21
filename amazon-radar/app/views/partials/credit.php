<?php /** Crédito discreto de Revelco Digital. @var bool $onDark */ $onDark = $onDark ?? false; ?>
<a class="credit<?= $onDark ? ' credit-dark' : '' ?>" href="https://digital.revelco.com.co/" target="_blank" rel="noopener" aria-label="<?= e(t('credit.aria')) ?>">
  <span class="credit-by"><?= e(t('credit.by')) ?></span>
  <img src="assets/<?= $onDark ? 'revelco-digital-blanco.png' : 'revelco-digital.png' ?>" alt="Revelco Digital" width="100" height="28" loading="lazy">
</a>

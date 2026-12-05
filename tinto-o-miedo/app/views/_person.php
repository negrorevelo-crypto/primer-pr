<?php /** @var array $p @var array $mine etiquetas de intereses propios */ ?>
<div class="person">
    <?= avatar($p['display_name'], (int) $p['id'], 'md') ?>
    <div>
        <p class="person__name"><?= e($p['display_name']) ?></p>
        <p class="person__city"><?= icon('pin') ?><?= e($p['city_label'] ?? 'Sin ciudad') ?></p>
        <?php if (!empty($p['interests'])): ?>
            <ul class="tags" aria-label="Intereses">
                <?php foreach ($p['interests'] as $label): $shared = in_array($label, $mine ?? [], true); ?>
                    <li<?= $shared ? ' class="is-shared"' : '' ?>><?= e($label) ?><?= $shared ? '<span class="visually-hidden"> (en común)</span>' : '' ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Sin intereses elegidos</p>
        <?php endif; ?>
    </div>
</div>

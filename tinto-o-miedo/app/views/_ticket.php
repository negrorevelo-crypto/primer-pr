<?php
/** @var array $plan @var ?array $other */
$closed = !$other || ($other['status'] ?? '') === 'closed';
$stampClass = ['confirmed' => 'stamp--confirmed', 'proposed' => 'stamp--pending', 'awaiting_link' => 'stamp--pending'][$plan['status']] ?? 'stamp--off';
?>
<article class="ticket ticket--link">
    <div class="ticket__top">
        <span class="stamp <?= $stampClass ?>"><?= e(planStatusLabel($plan['status'])) ?></span>
        <p class="ticket__kind"><?= $plan['kind'] === 'call' ? icon('video') . ' Llamada · ' . e(providerLabel($plan['call_provider'])) : icon('cup') . ' Tinto en persona' ?></p>
        <?php if ($closed && $plan['scheduled_at'] <= nowUtc()): ?>
            <p class="ticket__when">Hubo un encuentro</p>
        <?php else: ?>
            <p class="ticket__when"><?= e(ucfirst(fechaCita($plan['scheduled_at'], $plan['timezone']))) ?></p>
            <?php if ($plan['kind'] === 'in_person' && $plan['place_name']): ?><p class="ticket__where"><?= e($plan['place_name']) ?><?= !empty($plan['city_name']) ? ' · ' . e($plan['city_name']) : '' ?></p><?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="ticket__tear"></div>
    <div class="ticket__stub">
        <?php if ($closed): ?>
            <span class="muted">Cuenta cerrada</span>
        <?php else: ?>
            <div class="ticket__who"><?= avatar($other['display_name'], (int) $other['id'], 'sm') ?><strong><?= e($other['display_name']) ?></strong></div>
        <?php endif; ?>
    </div>
    <a class="ticket__cover" href="/plan?id=<?= (int) $plan['id'] ?>"><span class="visually-hidden">Ver plan</span></a>
</article>

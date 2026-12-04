<div class="head"><h1>Planes</h1><p class="lead">Tus propuestas, planes confirmados e historial. Solo tú ves tu historial.</p></div>
<section>
    <h2>Próximos</h2>
    <?php if (!$upcoming): ?>
        <div class="empty actions"><h3>No hay planes próximos</h3><p>Propón uno desde una de tus conexiones.</p><a class="btn btn--ghost" href="/conexiones">Ir a conexiones</a></div>
    <?php else: ?>
        <div class="actions">
        <?php foreach ($upcoming as $plan): $other = $people[(int) $plan['other_id']] ?? null; require __DIR__ . '/_ticket.php'; endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<section class="section">
    <h2>Historial</h2>
    <?php if (!$past): ?>
        <p class="muted actions">Aquí quedarán tus encuentros y llamadas pasados.</p>
    <?php else: ?>
        <ul class="list actions">
            <?php foreach ($past as $pl): $o = $people[(int) $pl['other_id']] ?? null; $closed = !$o || $o['status'] === 'closed'; ?>
                <li class="row">
                    <?= icon($pl['kind'] === 'call' ? 'video' : 'cup') ?>
                    <div class="row__main">
                        <a class="row__cover" href="/plan?id=<?= (int) $pl['id'] ?>">
                            <p class="row__title"><?= $closed ? 'Encuentro con una cuenta cerrada' : e($o['display_name']) ?></p>
                        </a>
                        <p class="row__meta"><?= $closed ? '' : e(fechaCorta($pl['scheduled_at'], $pl['timezone'])) . ' · ' ?><?= e(planStatusLabel($pl['status'])) ?><?= !$closed && feedbackWindowOpen($pl) && !myFeedback($me['id'], (int) $pl['id']) ? ' · <strong>¿cómo les fue?</strong>' : '' ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php $mine = interestLabelsFor([$me['id']])[$me['id']] ?? []; ?>
<div class="head"><h1>Solicitudes</h1><p class="lead">Las solicitudes vencen a las 24 horas. Nada se confirma sin que las dos personas acepten.</p></div>

<section>
    <h2>Te invitaron</h2>
    <?php if (!$incoming): ?>
        <p class="muted actions">No tienes solicitudes por responder.</p>
    <?php else: ?>
    <ul class="list actions">
        <?php foreach ($incoming as $r): $p = ['id' => $r['other_id'], 'display_name' => $r['display_name'], 'city_label' => $r['city_label'], 'interests' => $r['interests']]; ?>
            <li class="ticket">
                <div class="ticket__top">
                    <span class="stamp stamp--pending"><?= e(faltan($r['expires_at'])) ?></span>
                    <div class="actions"><?php require __DIR__ . '/_person.php'; ?></div>
                </div>
                <div class="ticket__tear"></div>
                <div class="ticket__stub">
                    <form method="post" action="/solicitudes/responder" class="inline"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="accept"><button class="btn btn--sm" type="submit"><?= icon('check') ?>Aceptar</button></form>
                    <form method="post" action="/solicitudes/responder" class="inline"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="reject"><button class="btn btn--ghost btn--sm" type="submit">No, gracias</button></form>
                </div>
                <div class="ticket__caption"><?php $targetId = (int) $r['other_id']; require __DIR__ . '/_safety.php'; ?></div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<section class="section">
    <h2>Enviaste</h2>
    <?php if (!$outgoing): ?>
        <p class="muted actions">No tienes solicitudes esperando respuesta.</p>
    <?php else: ?>
    <ul class="list actions">
        <?php foreach ($outgoing as $r): ?>
            <li class="row">
                <?= avatar($r['display_name'], $r['other_id'], 'sm') ?>
                <div class="row__main"><p class="row__title"><?= e($r['display_name']) ?></p><p class="row__meta">Esperando respuesta · <?= e(faltan($r['expires_at'])) ?></p></div>
                <form method="post" action="/solicitudes/retirar" class="inline" data-confirm="¿Retirar esta solicitud?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn--quiet btn--sm" type="submit">Retirar</button></form>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

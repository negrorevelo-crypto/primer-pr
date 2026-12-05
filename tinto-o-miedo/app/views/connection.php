<a class="back" href="/conexiones"><?= icon('back') ?>Conexiones</a>
<article class="ticket">
    <div class="ticket__top">
        <?php $p = $other; $mine = interestLabelsFor([$me['id']])[$me['id']] ?? []; require __DIR__ . '/_person.php'; ?>
    </div>
    <div class="ticket__tear"></div>
    <div class="ticket__stub">
        <span class="muted small">Conectados <?= e(haceCuanto($conn['created_at'])) ?></span>
        <form method="post" action="/conexion/favorito" class="inline">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $conn['id'] ?>">
            <button class="btn btn--quiet btn--sm" type="submit" aria-pressed="<?= $favorite ? 'true' : 'false' ?>"><?= icon('star') ?><?= $favorite ? 'En favoritos' : 'Guardar en favoritos' ?></button>
        </form>
    </div>
    <div class="ticket__caption"><?php $targetId = (int) $other['id']; require __DIR__ . '/_safety.php'; ?></div>
</article>

<section class="section">
    <?php if ($canPropose): ?>
        <h2>Proponer un plan</h2>
        <p class="muted actions">Sin chat: propones fecha, hora y lugar (o una llamada) y la otra persona confirma, sugiere otro momento o rechaza. Tiene 24 horas.</p>
        <div class="panel actions">
            <?php $formAction = '/plan/proponer'; $hidden = ['connection' => $conn['id']]; $fixedKind = null; $defaultCity = $myCity; $submitLabel = 'Enviar propuesta'; require __DIR__ . '/_plan_form.php'; ?>
        </div>
    <?php else: ?>
        <h2>Plan en curso</h2>
        <p class="muted actions">Ya hay una propuesta o un plan próximo con esta persona.</p>
    <?php endif; ?>
</section>

<?php if ($plans): ?>
<section class="section">
    <h2>Propuestas y planes</h2>
    <ul class="list">
        <?php foreach ($plans as $pl): ?>
            <li class="row">
                <?= icon($pl['kind'] === 'call' ? 'video' : 'cup') ?>
                <div class="row__main"><a class="row__cover" href="/plan?id=<?= (int) $pl['id'] ?>"><p class="row__title"><?= e(ucfirst(fechaCita($pl['scheduled_at'], $pl['timezone']))) ?></p></a>
                    <p class="row__meta"><?= e(planStatusLabel($pl['status'])) ?><?= (int) $pl['proposer_id'] === $me['id'] ? ' · propuesta tuya' : '' ?></p></div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

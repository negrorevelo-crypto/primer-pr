<?php $mine = interestLabelsFor([$me['id']])[$me['id']] ?? []; ?>
<a class="back" href="/inicio"><?= icon('back') ?>Inicio</a>
<div class="head">
    <h1>SORPRÉNDEME</h1>
    <p class="lead">Te presentamos a una sola persona disponible, priorizando tu ciudad y tus intereses. Si hay empate, decide el azar.</p>
</div>
<?php if ($blocked): ?>
    <div class="empty"><h2>Aún no podemos sorprenderte</h2><p><?= e($blocked) ?></p><a class="btn" href="<?= $me['city_id'] ? '/inicio' : '/perfil#ciudad' ?>"><?= $me['city_id'] ? 'Activar disponibilidad' : 'Elegir ciudad' ?></a></div>
<?php elseif ($pick): $p = $pick; ?>
    <article class="ticket">
        <div class="ticket__top"><?php require __DIR__ . '/_person.php'; ?></div>
        <div class="ticket__tear"></div>
        <div class="ticket__stub">
            <form method="post" action="/solicitudes/enviar" class="inline">
                <?= csrfField() ?>
                <input type="hidden" name="user" value="<?= (int) $p['id'] ?>"><input type="hidden" name="mode" value="surprise">
                <button class="btn" type="submit"><?= icon('cup') ?>Invitar a un tinto</button>
            </form>
            <form method="post" action="/sorprendeme" class="inline"><?= csrfField() ?><button class="btn btn--ghost" type="submit">Otra persona</button></form>
        </div>
        <div class="ticket__caption"><?php $targetId = (int) $p['id']; require __DIR__ . '/_safety.php'; ?></div>
    </article>
<?php else: ?>
    <div class="empty">
        <?php if ($drawn): ?>
            <h2>Nadie disponible por ahora</h2>
            <p>No encontramos a alguien disponible en este momento. Vuelve más tarde.</p>
        <?php else: ?>
            <h2>¿Listo para un tinto?</h2>
            <p>Toca el botón y te presentamos a alguien. Nada se envía hasta que tú lo invites.</p>
        <?php endif; ?>
        <form method="post" action="/sorprendeme"><?= csrfField() ?><button class="btn" type="submit"><?= icon('shuffle') ?>Sorpréndeme</button></form>
    </div>
<?php endif; ?>

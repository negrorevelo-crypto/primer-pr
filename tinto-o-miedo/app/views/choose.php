<?php $mine = interestLabelsFor([$me['id']])[$me['id']] ?? []; ?>
<a class="back" href="/inicio"><?= icon('back') ?>Inicio</a>
<div class="head">
    <h1>YO ELIJO</h1>
    <p class="lead">Personas disponibles ahora, primero las de tu ciudad y con intereses en común. No es un directorio: ves una ronda de hasta 10.</p>
</div>
<?php if ($blocked): ?>
    <div class="empty"><h2>Aún no puedes ver sugerencias</h2><p><?= e($blocked) ?></p><a class="btn" href="<?= $me['city_id'] ? '/inicio' : '/perfil#ciudad' ?>"><?= $me['city_id'] ? 'Activar disponibilidad' : 'Elegir ciudad' ?></a></div>
<?php elseif (!$round): ?>
    <div class="empty">
        <h2>Nadie disponible por ahora</h2>
        <p>Vuelve más tarde o prueba SORPRÉNDEME. Tu disponibilidad sigue activa para que otras personas te encuentren.</p>
        <form method="post" action="/yo-elijo/nueva-ronda"><?= csrfField() ?><button class="btn btn--ghost" type="submit">Buscar de nuevo</button></form>
    </div>
<?php else: ?>
    <ul class="list">
        <?php foreach ($round as $p): ?>
            <li class="ticket">
                <div class="ticket__top"><?php require __DIR__ . '/_person.php'; ?></div>
                <div class="ticket__tear"></div>
                <div class="ticket__stub">
                    <form method="post" action="/solicitudes/enviar" class="inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="user" value="<?= (int) $p['id'] ?>"><input type="hidden" name="mode" value="choose">
                        <button class="btn btn--sm" type="submit"><?= icon('cup') ?>Invitar a un tinto</button>
                    </form>
                    <?php if (!empty($p['same_city'])): ?><span class="muted small">Tu ciudad</span><?php endif; ?>
                </div>
                <div class="ticket__caption"><?php $targetId = (int) $p['id']; require __DIR__ . '/_safety.php'; ?></div>
            </li>
        <?php endforeach; ?>
    </ul>
    <form method="post" action="/yo-elijo/nueva-ronda" class="actions"><?= csrfField() ?><button class="btn btn--ghost btn--block" type="submit"><?= icon('shuffle') ?>Nueva ronda</button></form>
<?php endif; ?>

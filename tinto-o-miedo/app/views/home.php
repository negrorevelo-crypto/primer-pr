<?php $on = $me['availability'] === 'available'; ?>
<div class="hello">
    <?= avatar($me['display_name'], $me['id'], 'md') ?>
    <div><h1>Hola, <?= e($me['display_name']) ?></h1><p class="muted"><?= $city ? e(cityLabel($city)) : 'Aún sin ciudad' ?></p></div>
</div>

<?php if ($restrictionNotice && $restrictionNotice['action'] === 'warning' && $restrictionNotice['appeal_deadline'] > nowUtc()): ?>
    <p class="note note--warn">Recibiste una advertencia de moderación. <a href="/cuenta-restringida">Ver detalles o apelar</a></p>
<?php endif; ?>

<section class="availability" aria-labelledby="disp-title">
    <div class="availability__row">
        <div>
            <p class="availability__state" id="disp-title"><?= $on ? 'Disponible para un tinto' : 'En pausa' ?></p>
            <p class="availability__sub"><?= $on ? 'Apareces en sugerencias de tu ciudad.' : 'No apareces en sugerencias.' ?></p>
        </div>
        <?php if ($me['city_id']): ?>
            <form method="post" action="/disponibilidad">
                <?= csrfField() ?>
                <input type="hidden" name="availability" value="<?= $on ? 'paused' : 'available' ?>">
                <button class="switch" type="submit" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>" aria-labelledby="disp-title"><span class="visually-hidden"><?= $on ? 'Pausar disponibilidad' : 'Activar disponibilidad' ?></span></button>
            </form>
        <?php endif; ?>
    </div>
    <?php if (!$me['city_id']): ?>
        <p class="availability__sub">Para activar tu disponibilidad elige primero una ciudad. <a href="/perfil#ciudad">Elegir ciudad</a></p>
    <?php endif; ?>
</section>

<h2 class="section">Conocer a alguien</h2>
<div class="modes">
    <a class="mode<?= $on ? '' : ' is-off' ?>" href="/yo-elijo"<?= $on ? '' : ' aria-disabled="true" tabindex="-1"' ?>>
        <?= icon('hand') ?>
        <div><p class="mode__name">YO ELIJO</p><p class="mode__sub">Hasta 10 sugerencias por ronda</p></div>
    </a>
    <a class="mode mode--surprise<?= $on ? '' : ' is-off' ?>" href="/sorprendeme"<?= $on ? '' : ' aria-disabled="true" tabindex="-1"' ?>>
        <?= icon('shuffle') ?>
        <div><p class="mode__name">SORPRÉNDEME</p><p class="mode__sub">Te presentamos a una persona</p></div>
    </a>
</div>
<?php if (!$on): ?><p class="muted small actions">Activa tu disponibilidad para usar los dos modos.</p><?php endif; ?>

<?php if ($incoming || $actionPlans): ?>
<div class="counters">
    <?php if ($incoming): ?><a class="counter" href="/solicitudes"><?= icon('people') ?>Solicitudes por responder<b><?= $incoming ?></b></a><?php endif; ?>
    <?php if ($actionPlans): ?><a class="counter" href="/planes"><?= icon('cup') ?>Planes que esperan tu respuesta<b><?= $actionPlans ?></b></a><?php endif; ?>
</div>
<?php endif; ?>

<section class="section">
    <div class="section__head"><h2>Tu próximo tinto</h2><?php if ($next): ?><a href="/planes">Ver planes</a><?php endif; ?></div>
    <?php if ($next): ?>
        <?php $plan = $next; $other = $nextOther; require __DIR__ . '/_ticket.php'; ?>
    <?php else: ?>
        <div class="empty">
            <h3>Todavía no hay planes</h3>
            <p>Cuando alguien acepte tu solicitud podrán proponer fecha, hora y un lugar público, o una llamada.</p>
        </div>
    <?php endif; ?>
</section>

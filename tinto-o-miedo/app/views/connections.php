<div class="head"><h1>Conexiones</h1><p class="lead">Personas con las que hubo aceptación mutua. Desde aquí proponen un plan.</p></div>
<?php if ($incomingCount): ?><a class="counter" href="/solicitudes"><?= icon('people') ?>Solicitudes por responder<b><?= $incomingCount ?></b></a><?php else: ?><p><a href="/solicitudes">Ver solicitudes enviadas y recibidas</a></p><?php endif; ?>
<?php if (!$connections): ?>
    <div class="empty section"><h2>Aún no tienes conexiones</h2><p>Invita a alguien desde YO ELIJO o SORPRÉNDEME. Cuando acepte, aparecerá aquí.</p><a class="btn" href="/inicio">Conocer a alguien</a></div>
<?php else: ?>
<ul class="list section">
    <?php foreach ($connections as $c): $o = $c['other']; ?>
        <li class="row">
            <?= avatar($o['display_name'], $o['id'], 'md') ?>
            <div class="row__main">
                <a class="row__cover" href="/conexion?id=<?= (int) $c['id'] ?>"><p class="row__title"><?= e($o['display_name']) ?><?= $c['favorite'] ? ' <span class="stamp stamp--ok">' . icon('star') . 'Favorito</span>' : '' ?></p></a>
                <p class="row__meta"><?php if ($c['open_plan']): ?><?= e(planStatusLabel($c['open_plan']['status'])) ?> · <?= e(fechaCita($c['open_plan']['scheduled_at'], $c['open_plan']['timezone'])) ?><?php else: ?>Sin plan · conectados <?= e(haceCuanto($c['created_at'])) ?><?php endif; ?></p>
            </div>
            <a class="btn btn--ghost btn--sm" href="/conexion?id=<?= (int) $c['id'] ?>"><?= $c['open_plan'] ? 'Ver' : 'Proponer' ?></a>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>

<?php
$labels = ['warning' => 'Advertencia', 'suspension' => 'Suspensión temporal', 'closure' => 'Cuenta cerrada por moderación'];
$canAppeal = $action && $action['appeal_status'] === null && $action['appeal_deadline'] > nowUtc();
?>
<div class="head">
    <h1>Estado de tu cuenta</h1>
    <?php if ($user['status'] === 'suspended'): ?>
        <p class="lead">Tu cuenta está suspendida<?= $user['suspended_until'] ? ' hasta el ' . e(fechaCita($user['suspended_until'], 'America/Bogota')) : '' ?>. Mientras tanto solo puedes ver este aviso y apelar.</p>
    <?php elseif ($user['status'] === 'banned'): ?>
        <p class="lead">Tu cuenta fue cerrada tras una revisión. Solo puedes ver este aviso y apelar.</p>
    <?php else: ?>
        <p class="lead">Recibiste una advertencia tras una revisión. Puedes seguir usando la app.</p>
    <?php endif; ?>
</div>
<?php if ($action): ?>
<div class="panel stack">
    <dl class="facts">
        <div><dt>Decisión</dt><dd><?= e($labels[$action['action']] ?? $action['action']) ?></dd></div>
        <div><dt>Fecha</dt><dd><?= e(fechaCita($action['created_at'], 'America/Bogota')) ?></dd></div>
        <div><dt>Apelación</dt><dd><?= $action['appeal_status'] === 'open' ? 'En revisión por otra persona del equipo' : ($action['appeal_status'] === 'upheld' ? 'Revisada: se mantiene la decisión (final)' : ($canAppeal ? 'Puedes apelar hasta el ' . e(fechaCita($action['appeal_deadline'], 'America/Bogota')) : 'Plazo vencido')) ?></dd></div>
    </dl>
    <p class="muted small">Por confidencialidad no compartimos quién hizo la denuncia.</p>
</div>
<?php if ($canAppeal): ?>
<form class="form panel section" method="post" action="/cuenta-restringida/apelar">
    <?= csrfField() ?><input type="hidden" name="action" value="<?= (int) $action['id'] ?>">
    <div class="field"><label for="ap">Tu apelación</label><textarea id="ap" name="body" minlength="10" maxlength="1000" required></textarea><span class="hint">Explica por qué crees que la decisión debe revisarse. La revisará otra persona del equipo, con un objetivo de 7 días.</span></div>
    <button class="btn" type="submit">Enviar apelación</button>
</form>
<?php endif; ?>
<?php endif; ?>
<?php if ($user['status'] === 'active'): ?><p class="actions"><a class="btn btn--ghost" href="/inicio">Volver al inicio</a></p><?php endif; ?>

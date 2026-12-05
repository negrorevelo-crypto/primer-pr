<a class="back" href="/perfil"><?= icon('back') ?>Perfil</a>
<div class="head"><h1>Ajustes</h1></div>

<section class="panel stack">
    <h2>Recordatorios</h2>
    <p class="muted small">Te avisamos 24 horas y 1 hora antes de cada plan confirmado. Los avisos dentro de la app siempre están activos; el correo es opcional y nunca incluye detalles ni enlaces de llamada.</p>
    <form method="post" action="/ajustes/correo" class="form">
        <?= csrfField() ?>
        <label class="check"><input type="checkbox" name="email_reminders" value="1"<?= (int) $me['email_reminders'] === 1 ? ' checked' : '' ?>><span>Recibir también un correo de recordatorio</span></label>
        <?php if (!$mailOn): ?><p class="note note--warn">El envío de correos aún no está activo en este servidor.</p><?php endif; ?>
        <div><button class="btn btn--ghost btn--sm" type="submit">Guardar</button></div>
    </form>
</section>

<section class="panel stack section">
    <h2>Contraseña</h2>
    <form method="post" action="/ajustes/contrasena" class="form">
        <?= csrfField() ?>
        <div class="field"><label for="cp">Contraseña actual</label><input id="cp" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="field"><label for="np">Contraseña nueva</label><input id="np" name="new_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div>
        <div class="field"><label for="np2">Repite la contraseña nueva</label><input id="np2" name="new_password_confirm" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div>
        <div><button class="btn btn--ghost btn--sm" type="submit">Cambiar contraseña</button></div>
    </form>
</section>

<section class="panel stack section">
    <h2>Personas bloqueadas</h2>
    <?php if (!$blocked): ?>
        <p class="muted small">No has bloqueado a nadie.</p>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($blocked as $b): ?>
                <li class="row"><?= avatar($b['display_name'], (int) $b['blocked_id'], 'sm') ?><div class="row__main"><p class="row__title"><?= e($b['display_name']) ?></p><p class="row__meta">Bloqueada <?= e(haceCuanto($b['created_at'])) ?></p></div>
                    <form method="post" action="/desbloquear" class="inline" data-confirm="¿Desbloquear a esta persona?"><?= csrfField() ?><input type="hidden" name="user" value="<?= (int) $b['blocked_id'] ?>"><button class="btn btn--quiet btn--sm" type="submit">Desbloquear</button></form></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="panel stack section">
    <h2>Cerrar cuenta</h2>
    <p class="muted small">Tu perfil se oculta de inmediato, se cancelan tus planes futuros (avisamos a la otra persona) y borramos tu nombre, ciudad, intereses, favoritos y respuestas privadas. En el historial de otras personas solo quedará una marca neutra de que hubo un encuentro. Si hay una denuncia o apelación abierta, el caso puede terminar con los datos imprescindibles.</p>
    <form method="post" action="/ajustes/cerrar-cuenta" class="form" data-confirm="Esta acción no se puede deshacer. ¿Cerrar tu cuenta?">
        <?= csrfField() ?>
        <div class="field"><label for="pw">Tu contraseña</label><input id="pw" name="password" type="password" autocomplete="current-password" required></div>
        <div class="field"><label for="ct">Escribe CERRAR para confirmar</label><input id="ct" name="confirm_text" type="text" autocomplete="off" required></div>
        <div><button class="btn btn--danger btn--sm" type="submit">Cerrar mi cuenta</button></div>
    </form>
</section>

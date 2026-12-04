<?php if (!$valid): ?>
<div class="empty"><h1>Este enlace ya no sirve</h1><p>Venció o ya se usó.</p><a class="btn" href="/recuperar">Pedir otro</a></div>
<?php else: ?>
<div class="head"><h1>Elige una contraseña nueva</h1><p class="lead">Al guardarla cerraremos tus sesiones abiertas en otros dispositivos.</p></div>
<form class="form panel" method="post" action="/restablecer">
    <?= csrfField() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field"><label for="password">Contraseña nueva</label><input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required><span class="hint">Al menos 12 caracteres.</span></div>
    <div class="field"><label for="password_confirm">Repite la contraseña</label><input id="password_confirm" name="password_confirm" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div>
    <button class="btn btn--block" type="submit">Guardar contraseña</button>
</form>
<?php endif; ?>

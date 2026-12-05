<div class="head"><h1>Qué bueno verte</h1><p class="lead">Entra para ver tus solicitudes y planes.</p></div>
<form class="form panel" method="post" action="/entrar">
    <?= csrfField() ?>
    <div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" maxlength="254" autocomplete="email" required></div>
    <div class="field"><label for="password">Contraseña</label><input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required></div>
    <button class="btn btn--block" type="submit">Entrar</button>
    <p class="small"><a href="/recuperar">Olvidé mi contraseña</a> · <a href="/reenviar">No me llegó el correo de confirmación</a></p>
</form>
<p class="muted actions">¿Primera vez? <a href="/registro">Crea tu cuenta</a></p>

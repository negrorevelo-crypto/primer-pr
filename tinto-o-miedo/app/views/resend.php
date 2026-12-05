<div class="head"><h1>Reenviar confirmación</h1><p class="lead">Escribe el correo con el que te registraste.</p></div>
<form class="form panel" method="post" action="/reenviar">
    <?= csrfField() ?>
    <div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="email" required></div>
    <button class="btn btn--block" type="submit">Enviar enlace</button>
</form>

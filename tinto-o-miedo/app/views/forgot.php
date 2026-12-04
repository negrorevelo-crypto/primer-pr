<div class="head"><h1>Recupera tu acceso</h1><p class="lead">Te enviaremos un enlace para elegir una contraseña nueva. Sirve una sola vez y vence en 1 hora.</p></div>
<form class="form panel" method="post" action="/recuperar">
    <?= csrfField() ?>
    <div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="email" required></div>
    <button class="btn btn--block" type="submit">Enviar enlace</button>
</form>

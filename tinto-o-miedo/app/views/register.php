<?php $old = $_SESSION['register_old'] ?? []; unset($_SESSION['register_old']); ?>
<div class="head">
    <h1>Crea tu cuenta</h1>
    <p class="lead">Solo cuatro cosas. Ciudad, intereses y lo demás los completas después.</p>
</div>
<form class="form panel" method="post" action="/registro/datos">
    <?= csrfField() ?>
    <div class="field">
        <label for="profile_name">Nombre de perfil</label>
        <input id="profile_name" name="profile_name" type="text" minlength="2" maxlength="40" autocomplete="nickname" value="<?= e($old['name'] ?? '') ?>" required>
        <span class="hint">Así te verán las demás personas. Puede ser solo tu nombre o un apodo.</span>
    </div>
    <div class="field">
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= e($old['email'] ?? '') ?>" required>
        <span class="hint">Nadie más lo ve. Te enviaremos un enlace para confirmarlo.</span>
    </div>
    <div class="field">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
        <span class="hint">Al menos 12 caracteres. Una frase corta funciona bien.</span>
    </div>
    <label class="check"><input type="checkbox" name="accept_terms" value="1" required>
        <span>Soy mayor de edad y acepto las <a href="/condiciones" target="_blank" rel="noopener">condiciones</a> y la <a href="/privacidad" target="_blank" rel="noopener">política de privacidad</a>.</span></label>
    <button class="btn btn--block" type="submit">Crear cuenta</button>
</form>

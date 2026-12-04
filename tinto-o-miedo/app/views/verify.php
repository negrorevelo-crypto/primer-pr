<div class="empty">
    <?php if ($ok): ?>
        <h1>Correo confirmado</h1>
        <p>Tu cuenta está lista. Entra, elige tu ciudad y activa tu disponibilidad.</p>
        <a class="btn" href="/entrar">Entrar</a>
    <?php else: ?>
        <h1>Este enlace no sirve</h1>
        <p>Puede que haya vencido, que ya se haya usado o que esté incompleto.</p>
        <a class="btn" href="/reenviar">Pedir un enlace nuevo</a>
    <?php endif; ?>
</div>

<div class="ticket">
    <div class="ticket__top stack">
        <span class="stamp stamp--pending">Pendiente</span>
        <h1>Revisa tu correo</h1>
        <p class="lead">Si los datos son correctos, te llegó un enlace para confirmar tu cuenta. Vence en 24 horas.</p>
        <?php if (isLocal()): ?>
            <p class="note note--warn">Entorno local: no se envían correos. El enlace queda en <code>storage/logs/mail.log</code>.</p>
        <?php endif; ?>
    </div>
    <div class="ticket__tear"></div>
    <div class="ticket__stub"><span class="muted small">¿No llegó? Mira en spam o</span> <a href="/reenviar">pide otro enlace</a></div>
</div>

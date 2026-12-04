<section class="hero">
    <div class="hero__inner">
        <div>
            <h1>Menos vueltas. <span>Más tintos.</span></h1>
            <p class="hero__lead">Conoce a alguien para conversar tomando un tinto, en un café o por videollamada. Sin chat eterno, sin perfiles públicos: tú decides cuándo estás disponible y nada pasa si las dos personas no dicen que sí.</p>
            <div class="actions">
                <a class="btn" href="/registro">Crear cuenta</a>
                <a class="btn btn--ghost" href="/entrar">Ya tengo cuenta</a>
            </div>
            <p class="hero__fine">Solo para personas mayores de 18 años. No es una app de citas.</p>
        </div>
        <figure class="hero__ticket ticket" aria-label="Ejemplo de un plan confirmado">
            <div class="ticket__top">
                <span class="stamp stamp--confirmed">Confirmado</span>
                <span class="ticket__kind"><?= icon('cup') ?> Tinto en persona</span>
                <p class="ticket__when">Sábado, 4:00 p. m.</p>
                <p class="ticket__where">Café de la plaza · lugar público</p>
            </div>
            <div class="ticket__tear"></div>
            <div class="ticket__stub">
                <div class="ticket__who"><?= avatar('Laura M', 2, 'sm') ?><div><strong>Laura</strong><div class="muted small">Café de especialidad · Libros</div></div></div>
            </div>
            <figcaption class="small muted ticket__caption">Ejemplo ilustrativo con datos ficticios.</figcaption>
        </figure>
    </div>
</section>

<section class="band">
    <h2>Así funciona</h2>
    <ol class="steps">
        <li class="ticket"><div class="ticket__top"><span class="num">1</span><div><h3>Activa tu disponibilidad</h3><p>Elige tu ciudad y enciende el interruptor cuando tengas ganas de un tinto. Apágalo cuando quieras.</p></div></div></li>
        <li class="ticket"><div class="ticket__top"><span class="num">2</span><div><h3>Yo elijo o Sorpréndeme</h3><p>Mira hasta 10 sugerencias o deja que te presentemos a alguien con tu ciudad e intereses.</p></div></div></li>
        <li class="ticket"><div class="ticket__top"><span class="num">3</span><div><h3>Propongan un plan</h3><p>Si las dos personas aceptan, acuerdan fecha, hora y un lugar público, o una llamada por Zoom, Meet o Teams.</p></div></div></li>
    </ol>
</section>

<section class="band band--tight">
    <h2>Lo que cuidamos</h2>
    <ul class="nots">
        <li><?= icon('shield') ?><span><strong>Aceptación mutua.</strong> Nadie te ve como conexión hasta que ambas personas dicen que sí.</span></li>
        <li><?= icon('pin') ?><span><strong>Solo lugares públicos.</strong> Nunca domicilios, y nunca usamos tu ubicación exacta.</span></li>
        <li><?= icon('ban') ?><span><strong>Bloquear y denunciar</strong> siempre a mano y gratis. Una persona revisa cada denuncia.</span></li>
        <li><?= icon('star') ?><span><strong>Lo tuyo es privado.</strong> Favoritos, historial y tus respuestas después de cada tinto.</span></li>
    </ul>
</section>

<section class="close-cta">
    <div class="band">
        <h2>¿Tinto o miedo?</h2>
        <a class="btn btn--cafe" href="/registro">Crear cuenta en un minuto</a>
    </div>
</section>

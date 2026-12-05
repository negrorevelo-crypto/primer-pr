<section class="hero">
    <div class="hero__inner">
        <p class="hero__brand" aria-hidden="true">Tinto <span class="hero__o">o</span> Miedo</p>
        <div class="hero__copy">
            <p class="hero__kicker">Menos vueltas. Más tintos.</p>
            <h1>No es una cita. <span>Es un tinto.</span></h1>
            <p class="hero__lead"><strong>Una buena conversación puede cambiar tu día.</strong> Comparte un café con alguien nuevo y deja que las ideas fluyan. En un café o por videollamada, sin chat eterno y sin compromiso: nada pasa si las dos personas no dicen que sí.</p>
            <div class="actions">
                <a class="btn" href="/registro">Crear cuenta</a>
                <a class="btn btn--ghost" href="/entrar">Ya tengo cuenta</a>
            </div>
            <p class="hero__fine">Solo para personas mayores de 18 años.</p>
        </div>
        <div class="hero__scene">
            <svg class="bubble bubble--a" viewBox="0 0 64 48" aria-hidden="true"><path d="M8 4h48a6 6 0 0 1 6 6v20a6 6 0 0 1-6 6H26l-12 9 2-9H8a6 6 0 0 1-6-6V10a6 6 0 0 1 6-6Z"/><circle cx="21" cy="20" r="2.6"/><circle cx="32" cy="20" r="2.6"/><circle cx="43" cy="20" r="2.6"/></svg>
            <svg class="bubble bubble--b" viewBox="0 0 64 48" aria-hidden="true"><path d="M8 4h48a6 6 0 0 1 6 6v20a6 6 0 0 1-6 6h-8l2 9-12-9H8a6 6 0 0 1-6-6V10a6 6 0 0 1 6-6Z"/><path d="M14 15h28M14 24h20"/></svg>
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
            <svg class="hero__cup" viewBox="0 0 120 110" aria-hidden="true">
                <g class="steam" fill="none" stroke-linecap="round" stroke-width="4"><path d="M44 30c-6-7 6-11 0-19"/><path d="M60 30c-6-7 6-11 0-19"/><path d="M76 30c-6-7 6-11 0-19"/></g>
                <path class="cup__mug" d="M20 40h76v22a34 34 0 0 1-34 34h-8A34 34 0 0 1 20 62Z"/>
                <ellipse class="cup__coffee" cx="58" cy="44" rx="34" ry="5"/>
                <path class="cup__handle" d="M96 50h6a12 12 0 0 1 0 24h-8" fill="none" stroke-width="7"/>
                <path class="cup__plate" d="M10 104h96" stroke-width="6" stroke-linecap="round"/>
            </svg>
        </div>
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
        <p class="close-cta__lead">Prepárate para tomarte un tinto diferente.</p>
        <a class="btn btn--cafe" href="/registro">Crear cuenta en un minuto</a>
    </div>
</section>

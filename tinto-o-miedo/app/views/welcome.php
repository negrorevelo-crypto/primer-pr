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
            <picture class="hero__photo">
                <source srcset="/assets/img/tazas-520w.webp 520w, /assets/img/tazas-877w.webp 877w" sizes="(min-width: 56rem) 26rem, 90vw" type="image/webp">
                <img src="/assets/img/tazas.jpg" width="877" height="600" alt="Dos tazas de tinto humeante, una negra y una blanca, juntas sobre una mesa de madera en un café." fetchpriority="high">
            </picture>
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
    </div>
</section>

<section class="real">
    <div class="real__inner">
        <picture class="real__photo">
            <source srcset="/assets/img/videollamada-600w.webp 600w, /assets/img/videollamada-893w.webp 893w" sizes="(min-width: 56rem) 24rem, 85vw" type="image/webp">
            <img src="/assets/img/videollamada.jpg" width="893" height="1060" loading="lazy" alt="Un portátil sobre una mesa de madera con una videollamada entre cuatro personas que sonríen; una de ellas toma un tinto.">
        </picture>
        <div class="real__copy">
            <h2>Conversaciones reales con personas reales.</h2>
            <p>Tómate el tinto en un café de tu ciudad o conéctate por videollamada, estés donde estés. Lo importante es la charla.</p>
            <ul class="gains">
                <li><?= icon('chat') ?><span>Comparte ideas</span></li>
                <li><?= icon('people') ?><span>Conoce personas</span></li>
                <li><?= icon('bulb') ?><span>Aprende de otros</span></li>
                <li><?= icon('compass') ?><span>Descubre nuevas perspectivas</span></li>
            </ul>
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

<a class="back" href="/inicio"><?= icon('back') ?>Inicio</a>
<?php if ($sent): ?>
    <div class="ticket">
        <div class="ticket__top stack"><span class="stamp stamp--ok">Recibida</span><h1>Gracias por avisarnos</h1>
            <p>Una persona del equipo revisará la denuncia (objetivo: 48 horas). <?= e($target['display_name']) ?> no sabrá quién la hizo. Te avisaremos cuando se cierre, sin detalles sobre las medidas.</p></div>
        <div class="ticket__tear"></div>
        <div class="ticket__stub">
            <?php if (!$isBlocked): ?>
                <p class="small">Denunciar no bloquea. Si no quieres volver a ver a esta persona, puedes bloquearla:</p>
                <form method="post" action="/bloquear" class="inline"><?= csrfField() ?><input type="hidden" name="user" value="<?= (int) $target['id'] ?>"><input type="hidden" name="then" value="report"><button class="btn btn--ghost btn--sm" type="submit"><?= icon('ban') ?>Bloquear también</button></form>
            <?php else: ?><p class="small muted">Ya tienes bloqueada a esta persona.</p><?php endif; ?>
        </div>
    </div>
    <p class="note note--warn section">Si estás en peligro, llama a la Línea 123 (Policía y emergencias en Colombia).</p>
<?php else: ?>
    <div class="head"><h1>Denunciar a <?= e($target['display_name']) ?></h1><p class="lead">Una persona del equipo revisará el caso. La persona denunciada no sabrá quién la denunció. Denunciar no bloquea: si quieres, puedes bloquear aparte.</p></div>
    <form class="form panel" method="post" action="/denunciar">
        <?= csrfField() ?><input type="hidden" name="user" value="<?= (int) $target['id'] ?>">
        <fieldset class="field"><legend class="legend">¿Qué pasó?</legend>
            <div class="choices">
                <?php foreach (REPORT_CATEGORIES as $k => $label): ?>
                    <label class="choice"><input type="radio" name="category" value="<?= e($k) ?>" required><span><?= e($label) ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="field"><label for="desc">Descripción breve <span class="hint">(opcional)</span></label><textarea id="desc" name="description" maxlength="500"></textarea><span class="hint">Hasta 500 caracteres. No adjuntes archivos ni datos de otras personas.</span></div>
        <button class="btn btn--block" type="submit">Enviar denuncia</button>
    </form>
    <p class="muted small actions">Si estás en peligro, llama a la Línea 123.</p>
<?php endif; ?>

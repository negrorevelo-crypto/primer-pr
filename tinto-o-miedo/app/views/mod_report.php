<a class="back" href="/moderacion"><?= icon('back') ?>Moderación</a>
<div class="head"><h1>Denuncia #<?= (int) $r['id'] ?></h1></div>
<div class="panel">
    <dl class="facts">
        <div><dt>Categoría</dt><dd><?= e(REPORT_CATEGORIES[$r['category']] ?? $r['category']) ?></dd></div>
        <div><dt>Persona denunciada</dt><dd><?= e($r['reported_name']) ?> · cuenta #<?= (int) $r['reported_id'] ?> · <?= e($r['reported_status']) ?> · desde <?= e(fechaCorta($r['reported_since'])) ?></dd></div>
        <div><dt>Recibida</dt><dd><?= e(fechaCita($r['created_at'], 'America/Bogota')) ?></dd></div>
        <div><dt>Descripción</dt><dd><?= $r['description'] ? nl2br(e($r['description'])) : '<span class="muted">Sin descripción</span>' ?></dd></div>
        <div><dt>Historial</dt><dd><?php if (!$history): ?>Sin medidas previas<?php else: foreach ($history as $h): ?><?= e($h['action']) ?> (<?= e(fechaCorta($h['created_at'])) ?><?= $h['reverted_at'] ? ', revertida' : '' ?>) <?php endforeach; endif; ?></dd></div>
    </dl>
    <p class="hint actions">La identidad de quien denunció es confidencial y no se comunica a la persona denunciada.</p>
</div>
<?php if ($r['status'] === 'open'): ?>
<form class="form panel section" method="post" action="/moderacion/denuncia" data-confirm="¿Registrar la decisión?">
    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
    <fieldset class="field"><legend class="legend">Decisión proporcional</legend>
        <div class="choices">
            <label class="choice"><input type="radio" name="outcome" value="no_action" required><span>Cerrar sin medidas</span></label>
            <label class="choice"><input type="radio" name="outcome" value="warning"><span>Advertencia</span></label>
            <label class="choice"><input type="radio" name="outcome" value="suspension"><span>Suspensión temporal</span></label>
            <label class="choice"><input type="radio" name="outcome" value="closure"><span>Cierre de cuenta</span></label>
        </div>
    </fieldset>
    <div class="field"><label for="days">Días de suspensión (solo si aplica)</label><input id="days" name="days" type="number" min="1" max="90" value="7"></div>
    <div class="field"><label for="note">Nota interna</label><textarea id="note" name="note" maxlength="500"></textarea><span class="hint">Solo la ve moderación. No escribas datos innecesarios.</span></div>
    <button class="btn" type="submit">Registrar decisión</button>
</form>
<?php else: ?>
<p class="note note--info section">Cerrada: <?= e($r['outcome']) ?>.</p>
<?php endif; ?>

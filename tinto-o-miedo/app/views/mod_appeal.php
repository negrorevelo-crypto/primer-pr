<a class="back" href="/moderacion"><?= icon('back') ?>Moderación</a>
<div class="head"><h1>Apelación #<?= (int) $a['id'] ?></h1></div>
<div class="panel">
    <dl class="facts">
        <div><dt>Persona</dt><dd><?= e($a['display_name']) ?> · cuenta #<?= (int) $a['user_id'] ?></dd></div>
        <div><dt>Medida</dt><dd><?= e($a['action']) ?><?= $a['suspended_until'] ? ' hasta ' . e(fechaCorta($a['suspended_until'])) : '' ?><?= $a['report_id'] ? ' · denuncia #' . (int) $a['report_id'] : '' ?></dd></div>
        <div><dt>Apelación</dt><dd><?= nl2br(e($a['body'])) ?></dd></div>
    </dl>
</div>
<?php if ($a['status'] !== 'open'): ?>
    <p class="note note--info section">Resuelta: <?= e($a['status']) ?>.</p>
<?php elseif ((int) $a['moderator_id'] === $me['id']): ?>
    <p class="note note--warn section">Tomaste la decisión original: otra persona del equipo debe revisar esta apelación.</p>
<?php else: ?>
    <form class="actions section" method="post" action="/moderacion/apelacion">
        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <button class="btn" type="submit" name="decision" value="revert">Revertir y restablecer acceso</button>
        <button class="btn btn--ghost" type="submit" name="decision" value="uphold">Mantener la decisión</button>
    </form>
    <p class="hint">Tu decisión es final dentro del proceso de apelación de la app.</p>
<?php endif; ?>

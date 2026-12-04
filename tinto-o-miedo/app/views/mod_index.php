<div class="head"><h1>Moderación</h1><p class="lead">Acceso restringido. Objetivo: denuncias en 48 horas y apelaciones en 7 días.</p></div>
<section>
    <h2>Denuncias abiertas</h2>
    <?php if (!$reports): ?><p class="muted actions">No hay denuncias abiertas.</p><?php else: ?>
    <table class="mod actions">
        <thead><tr><th>Caso</th><th>Categoría</th><th>Persona denunciada</th><th>Vence</th></tr></thead>
        <tbody>
        <?php foreach ($reports as $r): ?>
            <tr><td><a href="/moderacion/denuncia?id=<?= (int) $r['id'] ?>">#<?= (int) $r['id'] ?></a></td>
                <td><?= e(REPORT_CATEGORIES[$r['category']] ?? $r['category']) ?></td>
                <td><?= e($r['reported_name']) ?> <span class="muted small">(<?= (int) $r['total_reports'] ?> denuncias)</span></td>
                <td class="<?= $r['due_at'] <= nowUtc() ? 'is-late' : '' ?>"><?= e(faltan($r['due_at'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<section class="section">
    <h2>Apelaciones abiertas</h2>
    <?php if (!$appeals): ?><p class="muted actions">No hay apelaciones abiertas.</p><?php else: ?>
    <table class="mod actions">
        <thead><tr><th>Caso</th><th>Persona</th><th>Medida</th><th>Vence</th></tr></thead>
        <tbody>
        <?php foreach ($appeals as $a): ?>
            <tr><td><a href="/moderacion/apelacion?id=<?= (int) $a['id'] ?>">#<?= (int) $a['id'] ?></a></td><td><?= e($a['display_name']) ?></td><td><?= e($a['action']) ?><?= (int) $a['moderator_id'] === $me['id'] ? ' <span class="muted small">(tu decisión: la revisa otra persona)</span>' : '' ?></td>
                <td class="<?= $a['due_at'] <= nowUtc() ? 'is-late' : '' ?>"><?= e(faltan($a['due_at'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php
$icons = ['request_new' => 'people', 'request_accepted' => 'people', 'request_rejected' => 'people', 'request_expired' => 'clock',
    'plan_proposed' => 'cup', 'plan_confirmed' => 'check', 'plan_rejected' => 'cup', 'plan_expired' => 'clock', 'plan_cancelled' => 'x',
    'plan_link_needed' => 'video', 'link_revoke' => 'video', 'reminder' => 'clock', 'feedback_nudge' => 'star',
    'report_received' => 'shield', 'report_closed' => 'shield', 'report_overdue' => 'shield', 'moderation' => 'flag'];
?>
<div class="head"><h1>Avisos</h1><p class="lead">Solicitudes, planes, recordatorios y seguridad. Los avisos dentro de la app no se pueden desactivar.</p></div>
<?php if (!$items): ?>
    <div class="empty"><h2>Sin avisos</h2><p>Aquí verás cuando alguien te invite o responda a un plan.</p></div>
<?php else: ?>
    <ul class="notice-list">
        <?php foreach ($items as $n): ?>
            <li class="<?= $n['read_at'] === null ? 'is-new' : '' ?>">
                <?= icon($icons[$n['kind']] ?? 'bell') ?>
                <div>
                    <?php if ($n['link']): ?><a href="<?= e($n['link']) ?>"><?= e($n['body']) ?></a><?php else: ?><?= e($n['body']) ?><?php endif; ?>
                    <time datetime="<?= e(str_replace(' ', 'T', $n['created_at'])) ?>Z"><?= e(haceCuanto($n['created_at'])) ?></time>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

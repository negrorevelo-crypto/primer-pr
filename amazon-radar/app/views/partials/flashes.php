<?php foreach ($flashes ?? [] as $f): ?>
<p class="notice notice-<?= $f['type'] === 'ok' ? 'ok' : 'error' ?>" role="<?= $f['type'] === 'ok' ? 'status' : 'alert' ?>"><?= e($f['message']) ?></p>
<?php endforeach; ?>

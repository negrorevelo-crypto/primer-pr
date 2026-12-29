<?php
/** @var string $content @var string $title @var array $flashes @var ?array $user @var int $unread @var string $nav @var string $bodyClass */
$app = $user && ($user['status'] ?? '') === 'active' && ($user['adult_confirmed_at'] ?? null) !== null;
$tabs = [
    'inicio' => ['/inicio', 'Inicio', 'home'],
    'conexiones' => ['/conexiones', 'Conexiones', 'people'],
    'planes' => ['/planes', 'Planes', 'cup'],
    'avisos' => ['/avisos', 'Avisos', 'bell'],
    'perfil' => ['/perfil', 'Perfil', 'user'],
];
?><!doctype html>
<html lang="es-CO">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2b1a12">
    <title><?= e($title) ?><?= str_contains($title, 'Tinto o Miedo') ? '' : ' · Tinto o Miedo' ?></title>
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="/assets/fonts/schibsted-grotesk-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/app.css?v=3">
    <script src="/assets/js/app.js?v=1" defer></script>
</head>
<body class="<?= e(trim($bodyClass . ($app ? ' has-tabs' : ''))) ?>">
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="rail">
    <div class="rail__inner">
        <a class="wordmark" href="<?= $app ? '/inicio' : '/' ?>" aria-label="Tinto o Miedo, inicio">
            <img src="/assets/img/taza.svg" alt="" width="28" height="28">
            <span>Tinto <em>o</em> Miedo</span>
        </a>
        <?php if ($app): ?>
            <nav class="rail__nav" aria-label="Principal">
                <?php foreach ($tabs as $key => [$href, $label, $ico]): ?>
                    <a href="<?= $href ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($key === 'avisos' && $unread > 0): ?> <span class="count"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></a>
                <?php endforeach; ?>
            </nav>
        <?php elseif (!$user): ?>
            <a class="rail__link" href="/entrar">Entrar</a>
        <?php endif; ?>
    </div>
</header>

<main id="contenido" class="page">
    <?php foreach ($flashes as $f): ?>
        <p class="note note--<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></p>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="foot">
    <p class="foot__brand">Menos vueltas. Más tintos.</p>
    <nav aria-label="Información">
        <a href="/seguridad">Encuentros seguros</a>
        <a href="/privacidad">Privacidad</a>
        <a href="/condiciones">Condiciones</a>
        <?php if ($user): ?>
            <form method="post" action="/salir" class="inline"><?= csrfField() ?><button class="linkish" type="submit">Cerrar sesión</button></form>
        <?php endif; ?>
    </nav>
    <p class="foot__credit">Un desarrollo de <a href="https://digital.revelco.com.co/" target="_blank" rel="noopener">Revelco Digital</a></p>
    <?php if (isLocal()): ?><p class="foot__env">Entorno local de prueba · solo datos ficticios</p><?php endif; ?>
</footer>

<?php if ($app): ?>
<nav class="tabs" aria-label="Secciones">
    <?php foreach ($tabs as $key => [$href, $label, $ico]): ?>
        <a href="<?= $href ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>>
            <?= icon($ico) ?><span><?= e($label) ?></span>
            <?php if ($key === 'avisos' && $unread > 0): ?><span class="dot" aria-label="<?= $unread ?> sin leer"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>
</body>
</html>

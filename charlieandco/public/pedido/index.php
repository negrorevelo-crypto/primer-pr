<?php
declare(strict_types=1);

/*
 * Charlie & Co. · «Consulta tu pedido» (18-dic-2026).
 * El cliente escribe su número de pedido (CH-0042) y el WhatsApp con el que pidió, y ve en qué va.
 * Si se equivoca muchas veces seguidas desde la misma conexión, se bloquea 15 minutos.
 */

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex');

require_once dirname(__DIR__) . '/catalogo-lib.php';

const MAX_INTENTOS = 10;

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function ip_visitante(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function consulta_bloqueada(PDO $pdo): bool
{
    $q = $pdo->prepare('SELECT intentos, ultimo FROM consulta_intentos WHERE ip = ?');
    $q->execute([ip_visitante()]);
    $fila = $q->fetch();
    return $fila && (int)$fila['intentos'] >= MAX_INTENTOS && strtotime((string)$fila['ultimo']) > time() - 900;
}

function anotar_fallo(PDO $pdo): void
{
    $pdo->prepare('INSERT INTO consulta_intentos (ip, intentos, ultimo) VALUES (?, 1, NOW())
        ON DUPLICATE KEY UPDATE intentos = IF(ultimo < NOW() - INTERVAL 15 MINUTE, 1, intentos + 1), ultimo = NOW()')->execute([ip_visitante()]);
}

$codigoEscrito = substr(trim((string)($_POST['codigo'] ?? $_GET['c'] ?? '')), 0, 20);
$telefonoEscrito = substr(trim((string)($_POST['telefono'] ?? '')), 0, 25);
$pedido = null;
$historial = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = ch_db();
        if (consulta_bloqueada($pdo)) {
            $error = 'Hiciste muchos intentos seguidos. Espera 15 minutos o escríbenos por WhatsApp.';
        } else {
            $id = ch_id_desde_codigo($codigoEscrito);
            $telefono = ch_telefono_clave($telefonoEscrito);
            if ($id > 0 && strlen($telefono) >= 7) {
                $q = $pdo->prepare('SELECT * FROM pedidos WHERE id = ?');
                $q->execute([$id]);
                $fila = $q->fetch();
                if ($fila && hash_equals(ch_telefono_clave((string)$fila['telefono']), $telefono)) {
                    $pedido = $fila;
                    $h = $pdo->prepare('SELECT estado, fecha FROM pedido_historial WHERE pedido_id = ? ORDER BY fecha, id');
                    $h->execute([$id]);
                    foreach ($h as $paso) {
                        $historial[(string)$paso['estado']] = (string)$paso['fecha'];
                    }
                }
            }
            if (!$pedido) {
                anotar_fallo($pdo);
                $error = 'No encontramos un pedido con ese número y ese WhatsApp. Revisa los dos datos: el número está en el mensaje que te enviamos (empieza por CH-).';
            }
        }
    } catch (Throwable $e) {
        error_log('Consulta de pedido: ' . $e->getMessage());
        $error = 'No pudimos consultar ahora. Inténtalo en unos minutos o escríbenos por WhatsApp.';
    }
}

function fecha_corta(string $fecha): string
{
    $t = strtotime($fecha);
    if (!$t) {
        return '';
    }
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    return date('j', $t) . ' ' . $meses[(int)date('n', $t) - 1] . ' · ' . date('g:i a', $t);
}

$whatsappAyuda = 'https://wa.me/573167029243?text=' . rawurlencode($pedido ? 'Hola, quiero preguntar por mi pedido ' . ch_codigo_pedido((int)$pedido['id']) . '.' : 'Hola, quiero preguntar por mi pedido.');
?><!doctype html>
<html lang="es-CO">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Consulta tu pedido | Charlie &amp; Co.</title>
  <link rel="icon" href="../Images/favicon.png">
  <link rel="stylesheet" href="pedido.css?v=20261218b">
</head>
<body>
  <header class="barra">
    <a class="marca" href="../"><img src="../Images/charliandcologosmall.png" alt="" width="40" height="40"><span>Charlie <em>&amp;</em> Co.</span></a>
    <a class="volver" href="../">Volver a la tienda</a>
  </header>

  <main class="contenido">
    <?php if ($pedido):
        $estado = (string)$pedido['estado'];
        $cancelado = $estado === 'cancelado';
        $pasos = array_slice(CH_ESTADOS, 0, 5, true);
        $posicion = array_search($estado, array_keys($pasos), true);
        $nombre = trim(explode(' ', trim((string)$pedido['nombre']))[0] ?? '');
        $nota = trim((string)($pedido['nota_cliente'] ?? ''));
    ?>
      <p class="antetitulo">Pedido <?= h(ch_codigo_pedido((int)$pedido['id'])) ?></p>
      <h1><?= $nombre !== '' ? 'Hola, ' . h($nombre) . '.' : 'Tu pedido' ?> <span class="estado-grande<?= $cancelado ? ' es-cancelado' : '' ?>"><?= h(CH_ESTADOS[$estado] ?? 'Recibido') ?></span></h1>
      <?php if ($nota !== ''): ?><p class="nota"><?= nl2br(h($nota)) ?></p><?php endif; ?>

      <?php if ($cancelado): ?>
        <p class="tarjeta aviso-cancelado">Este pedido quedó cancelado. Si es un error o quieres volver a pedir, escríbenos.</p>
      <?php else: ?>
        <ol class="linea" aria-label="Cómo va tu pedido">
          <?php $i = 0; foreach ($pasos as $clave => $texto):
              $hecho = $posicion !== false && $i <= $posicion;
              $actual = $posicion !== false && $i === $posicion; ?>
            <li class="<?= $hecho ? 'hecho' : '' ?><?= $actual ? ' actual' : '' ?>"<?= $actual ? ' aria-current="step"' : '' ?>>
              <span class="punto" aria-hidden="true"></span>
              <span class="paso"><?= h($texto) ?></span>
              <?php if ($hecho && isset($historial[$clave])): ?><time><?= h(fecha_corta($historial[$clave])) ?></time><?php endif; ?>
            </li>
          <?php $i++; endforeach; ?>
        </ol>
      <?php endif; ?>

      <section class="tarjeta resumen">
        <h2>Lo que pediste</h2>
        <ul><?php foreach (ch_productos_pedido((string)$pedido['detalle']) as $linea): ?><li><?= h($linea) ?></li><?php endforeach; ?></ul>
        <p class="total"><span>Productos</span><strong><?= h(ch_formato_pesos((float)$pedido['total'])) ?></strong></p>
        <p class="suave">Pedido el <?= h(fecha_corta((string)$pedido['fecha'])) ?>. El envío se confirma según el destino.</p>
      </section>

      <div class="acciones">
        <a class="boton" href="<?= h($whatsappAyuda) ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a>
        <a class="enlace" href="./">Consultar otro pedido</a>
      </div>
    <?php else: ?>
      <h1>Consulta tu pedido</h1>
      <p class="suave intro">Escribe el número de tu pedido y el WhatsApp con el que lo hiciste.</p>
      <form method="post" action="./" class="tarjeta formulario">
        <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <label>Número de pedido<input name="codigo" value="<?= h($codigoEscrito) ?>" required maxlength="20" placeholder="CH-0042" autocomplete="off" autocapitalize="characters"></label>
        <label>Tu WhatsApp<input name="telefono" value="<?= h($telefonoEscrito) ?>" required maxlength="25" inputmode="tel" autocomplete="tel" placeholder="300 123 4567"<?= $codigoEscrito !== '' && !$error ? ' autofocus' : '' ?>></label>
        <button class="boton">Ver mi pedido</button>
      </form>
      <p class="suave ayuda">¿No tienes el número? <a href="<?= h($whatsappAyuda) ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a> y te contamos.</p>
    <?php endif; ?>
  </main>
</body>
</html>

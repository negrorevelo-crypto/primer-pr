<?php
/**
 * Prueba independiente de exclusiones UNSPSC para SECOP.
 * Ejecutar desde consola:
 *   php probar_exclusion_unspsc.php 53111600
 *
 * No modifica tablas ni registros.
 */
declare(strict_types=1);

$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');

require __DIR__ . '/db.php';

function consultarExclusion(PDO $pdo, string $codigo, string $alcanceRobot = 'secop'): array
{
    $codigo = preg_replace('/\D+/', '', trim($codigo));

    if (strlen($codigo) !== 8) {
        throw new InvalidArgumentException('El código debe tener exactamente 8 dígitos.');
    }

    if (!in_array($alcanceRobot, ['secop', 'bmc'], true)) {
        throw new InvalidArgumentException('Alcance inválido.');
    }

    $ruta = [];
    $exclusionEncontrada = null;

    // O código informado pode corresponder a classe ou produto.
    // Localiza primeiro o nível existente; se houver código repetido,
    // prioriza o nível mais específico (4).
    $buscarInicial = $pdo->prepare(
        'SELECT codigo, nivel, descripcion, codigo_padre, nivel_padre
         FROM unspsc_catalog
         WHERE codigo = :codigo
         ORDER BY nivel DESC
         LIMIT 1'
    );

    $buscarCatalogo = $pdo->prepare(
        'SELECT codigo, nivel, descripcion, codigo_padre, nivel_padre
         FROM unspsc_catalog
         WHERE codigo = :codigo AND nivel = :nivel
         LIMIT 1'
    );

    $buscarInicial->execute([':codigo' => $codigo]);
    $filaInicial = $buscarInicial->fetch(PDO::FETCH_ASSOC);

    if (!$filaInicial) {
        throw new RuntimeException("El código {$codigo} no existe en unspsc_catalog.");
    }

    $actual = [
        'codigo' => (string)$filaInicial['codigo'],
        'nivel' => (int)$filaInicial['nivel']
    ];

    $buscarExclusion = $pdo->prepare(
        "SELECT codigo, nivel, alcance, motivo
         FROM unspsc_exclusiones
         WHERE codigo = :codigo
           AND nivel = :nivel
           AND activo = 1
           AND alcance IN ('ambas', :alcance)
         LIMIT 1"
    );

    // Recorre producto -> clase -> familia -> segmento.
    for ($i = 0; $i < 4 && $actual !== null; $i++) {
        $buscarCatalogo->execute([
            ':codigo' => $actual['codigo'],
            ':nivel' => $actual['nivel']
        ]);
        $fila = $buscarCatalogo->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            $ruta[] = [
                'codigo' => $actual['codigo'],
                'nivel' => $actual['nivel'],
                'descripcion' => '(no encontrado en catálogo)'
            ];
            break;
        }

        $ruta[] = [
            'codigo' => $fila['codigo'],
            'nivel' => (int)$fila['nivel'],
            'descripcion' => $fila['descripcion']
        ];

        $buscarExclusion->execute([
            ':codigo' => $fila['codigo'],
            ':nivel' => (int)$fila['nivel'],
            ':alcance' => $alcanceRobot
        ]);

        $exclusion = $buscarExclusion->fetch(PDO::FETCH_ASSOC);
        if ($exclusion && $exclusionEncontrada === null) {
            $exclusionEncontrada = $exclusion;
        }

        if (empty($fila['codigo_padre']) || empty($fila['nivel_padre'])) {
            $actual = null;
        } else {
            $actual = [
                'codigo' => (string)$fila['codigo_padre'],
                'nivel' => (int)$fila['nivel_padre']
            ];
        }
    }

    return [
        'codigo_consultado' => $codigo,
        'alcance_consultado' => $alcanceRobot,
        'ruta' => $ruta,
        'excluido' => $exclusionEncontrada !== null,
        'regla_aplicada' => $exclusionEncontrada
    ];
}

try {
    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
        exit("Este archivo solo se puede ejecutar desde consola.\n");
    }

    $codigo = $argv[1] ?? '';
    if ($codigo === '') {
        exit("Uso: php probar_exclusion_unspsc.php CODIGO_DE_8_DIGITOS\n");
    }

    $pdo = db($cfg);
    $resultado = consultarExclusion($pdo, $codigo, 'secop');

    echo "PRUEBA DE EXCLUSIÓN UNSPSC - SECOP\n";
    echo "Código: {$resultado['codigo_consultado']}\n";
    echo "Alcance: {$resultado['alcance_consultado']}\n\n";
    echo "Jerarquía encontrada:\n";

    foreach ($resultado['ruta'] as $nivel) {
        echo str_repeat('  ', max(0, 4 - (int)$nivel['nivel']));
        echo "Nivel {$nivel['nivel']} | {$nivel['codigo']} | {$nivel['descripcion']}\n";
    }

    echo "\nRESULTADO: " . ($resultado['excluido'] ? 'EXCLUIDO' : 'NO EXCLUIDO') . "\n";

    if ($resultado['regla_aplicada']) {
        $r = $resultado['regla_aplicada'];
        echo "Regla: código {$r['codigo']}, nivel {$r['nivel']}, alcance {$r['alcance']}\n";
        echo "Motivo: " . ($r['motivo'] ?? '(sin motivo)') . "\n";
    }

} catch (Throwable $e) {
    fwrite(STDERR, "ERROR: " . $e->getMessage() . "\n");
    exit(1);
}


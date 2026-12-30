<?php
/**
 * Clasificador comercial independiente para Radar BMC-SECOP.
 *
 * Uso:
 *   require_once __DIR__ . '/db.php';
 *   require_once __DIR__ . '/lib/ClasificadorComercial.php';
 *   $pdo = db($cfg);
 *   $clasificador = new ClasificadorComercial($pdo);
 *   $resultado = $clasificador->clasificarPendientes('SECOP', 100);
 *
 * La clase no modifica procesos, bmc_proceso ni el diccionario.
 */
class ClasificadorComercial
{
    private PDO $pdo;
    private array $terminos = [];
    private string $version = '1.1';

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->cargarDiccionario();
    }

    private static function normalizar(string $texto): string
    {
        $texto = mb_strtolower($texto, 'UTF-8');
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i',
            'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'
        ]);
        $texto = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $texto);
        return trim(preg_replace('/\s+/u', ' ', $texto));
    }

    private function cargarDiccionario(): void
    {
        $sql = "
            SELECT
                t.id AS termino_id,
                t.categoria_id AS subcategoria_id,
                t.termino,
                t.tipo,
                t.peso,
                s.nombre AS subcategoria,
                s.categoria_padre_id AS categoria_id,
                p.nombre AS categoria
            FROM radar_categoria_terminos t
            INNER JOIN radar_categorias s
                ON s.id = t.categoria_id
               AND s.activo = 1
            LEFT JOIN radar_categorias p
                ON p.id = s.categoria_padre_id
               AND p.activo = 1
            WHERE t.activo = 1
              AND s.nivel = 2
            ORDER BY t.categoria_id, t.peso DESC
        ";

        $filas = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $this->terminos = [];

        foreach ($filas as $fila) {
            $normalizado = self::normalizar((string)$fila['termino']);
            if ($normalizado === '') {
                continue;
            }

            $fila['termino_normalizado'] = $normalizado;
            $this->terminos[] = $fila;
        }
    }

    /**
     * Clasifica un proceso individual.
     * $fuente admite SECOP o BMC.
     */
    public function clasificarProceso(string $fuente, int $procesoId): array
    {
        $fuente = strtoupper(trim($fuente));
        if (!in_array($fuente, ['SECOP', 'BMC'], true)) {
            throw new InvalidArgumentException('La fuente debe ser SECOP o BMC.');
        }
        if ($procesoId <= 0) {
            throw new InvalidArgumentException('El identificador del proceso no es válido.');
        }
        if ($fuente === 'SECOP') {
            $stmt = $this->pdo->prepare(
                "SELECT id, objeto, categoria
                 FROM procesos
                 WHERE id = :id AND fuente = 'SECOP'
                 LIMIT 1"
            );
        } else {
            // BMC se consulta en procesos, donde están las categorías de origen
            // utilizadas para construir radar_equivalencias.
            $stmt = $this->pdo->prepare(
                "SELECT id, objeto, categoria
                 FROM procesos
                 WHERE id = :id AND fuente = 'BMC'
                 LIMIT 1"
            );
        }

        $stmt->execute([':id' => $procesoId]);
        $proceso = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$proceso) {
            throw new RuntimeException("No se encontró el proceso {$procesoId} en {$fuente}.");
        }

        $descripcion = $fuente === 'SECOP'
            ? (string)($proceso['objeto'] ?? '')
            : (string)($proceso['objeto'] ?? '');

        $textoOriginal = trim($descripcion . ' ' . (string)($proceso['categoria'] ?? ''));
        $texto = self::normalizar($textoOriginal);

        // Primero intenta una equivalencia exacta de categoría de origen.
        // Solo se aplican equivalencias cuyo estado sea 'activa'.
        $resultado = $this->buscarEquivalencia($fuente, (string)($proceso['categoria'] ?? ''));

        // Si no hay equivalencia activa, utiliza el diccionario de términos.
        if ($resultado === null) {
            $resultado = $this->evaluarTexto($texto, $textoOriginal);
        }

        $this->guardarResultado($fuente, $procesoId, $textoOriginal, $resultado);

        return $resultado;
    }

    /**
     * Busca equivalencia exacta para la categoría de origen.
     * Las equivalencias en estado 'propuesta' no se aplican automáticamente.
     */
    private function buscarEquivalencia(string $fuente, string $categoriaOrigen): ?array
    {
        $origen = self::normalizar($categoriaOrigen);
        if ($origen === '') {
            return null;
        }

        $sql = "
            SELECT
                e.categoria_radar_id AS categoria_id,
                e.subcategoria_id,
                e.confianza,
                p.nombre AS categoria,
                s.nombre AS subcategoria,
                e.categoria_origen
            FROM radar_equivalencias e
            INNER JOIN radar_categorias s
                ON s.id = e.subcategoria_id
               AND s.nivel = 2
               AND s.activo = 1
            INNER JOIN radar_categorias p
                ON p.id = e.categoria_radar_id
               AND p.activo = 1
            WHERE e.fuente = :fuente
              AND e.estado = 'activa'
            ORDER BY e.id
        ";

        $filas = $this->pdo->prepare($sql);
        $filas->execute([':fuente' => $fuente]);

        foreach ($filas->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            if (self::normalizar((string)$fila['categoria_origen']) !== $origen) {
                continue;
            }

            return [
                'categoria_id' => (int)$fila['categoria_id'],
                'subcategoria_id' => (int)$fila['subcategoria_id'],
                'puntaje' => 0.0,
                'confianza' => (float)$fila['confianza'],
                'terminos_encontrados' => [[
                    'termino' => 'Equivalencia: ' . $fila['categoria_origen'],
                    'tipo' => 'equivalencia',
                    'peso' => 0.0
                ]],
                'estado' => 'clasificado',
                'categoria' => $fila['categoria'],
                'subcategoria' => $fila['subcategoria']
            ];
        }

        return null;
    }

    private function evaluarTexto(string $texto, string $textoOriginal): array
    {
        $porSubcategoria = [];

        foreach ($this->terminos as $termino) {
            $buscado = $termino['termino_normalizado'];
            if (!$this->coincideTermino($texto, $buscado)) {
                continue;
            }

            $subId = (int)$termino['subcategoria_id'];
            if (!isset($porSubcategoria[$subId])) {
                $porSubcategoria[$subId] = [
                    'categoria_id' => $termino['categoria_id'] !== null ? (int)$termino['categoria_id'] : null,
                    'subcategoria_id' => $subId,
                    'categoria' => $termino['categoria'],
                    'subcategoria' => $termino['subcategoria'],
                    'puntaje' => 0.0,
                    'terminos' => []
                ];
            }

            // Se suma el peso de cada término distinto que coincide.
            $porSubcategoria[$subId]['puntaje'] += (float)$termino['peso'];
            $porSubcategoria[$subId]['terminos'][] = [
                'termino' => $termino['termino'],
                'tipo' => $termino['tipo'],
                'peso' => (float)$termino['peso']
            ];
        }

        if (!$porSubcategoria) {
            return [
                'categoria_id' => null,
                'subcategoria_id' => null,
                'puntaje' => 0.0,
                'confianza' => 0.0,
                'terminos_encontrados' => [],
                'estado' => 'sin_coincidencia',
                'categoria' => null,
                'subcategoria' => null
            ];
        }

        $candidatos = array_values($porSubcategoria);
        usort($candidatos, static function ($a, $b) {
            return $b['puntaje'] <=> $a['puntaje'];
        });

        $mejor = $candidatos[0];
        $segundoPuntaje = isset($candidatos[1]) ? (float)$candidatos[1]['puntaje'] : 0.0;

        // Confianza heurística: fuerza de coincidencia y separación frente al segundo candidato.
        $cantidad = count($mejor['terminos']);
        $fuerza = min(1.0, (float)$mejor['puntaje'] / 5.0);
        $separacion = $segundoPuntaje > 0
            ? max(0.0, min(1.0, ((float)$mejor['puntaje'] - $segundoPuntaje) / (float)$mejor['puntaje']))
            : 1.0;
        $confianza = round(100 * (0.75 * $fuerza + 0.25 * $separacion), 2);

        // Umbrales iniciales conservadores; se calibrarán con revisión de resultados reales.
        if ($mejor['puntaje'] >= 3.0 && $confianza >= 65.0) {
            $estado = 'clasificado';
        } else {
            $estado = 'revision';
        }

        return [
            'categoria_id' => $mejor['categoria_id'],
            'subcategoria_id' => $mejor['subcategoria_id'],
            'puntaje' => round((float)$mejor['puntaje'], 2),
            'confianza' => $confianza,
            'terminos_encontrados' => $mejor['terminos'],
            'estado' => $estado,
            'categoria' => $mejor['categoria'],
            'subcategoria' => $mejor['subcategoria']
        ];
    }

    private function coincideTermino(string $texto, string $termino): bool
    {
        if ($termino === '') {
            return false;
        }

        // Frases y expresiones de varias palabras: coincidencia de secuencia completa.
        if (str_contains($termino, ' ')) {
            return str_contains(' ' . $texto . ' ', ' ' . $termino . ' ');
        }

        // Palabra individual: evita falsos positivos por coincidencia dentro de otra palabra.
        return preg_match('/(?:^|\s)' . preg_quote($termino, '/') . '(?:$|\s)/u', $texto) === 1;
    }

    private function guardarResultado(
        string $fuente,
        int $procesoId,
        string $textoOriginal,
        array $resultado
    ): void {
        $sql = "
            INSERT INTO radar_clasificaciones
                (fuente, proceso_id, categoria_id, subcategoria_id,
                 puntaje, confianza, terminos_encontrados, texto_analizado,
                 estado, version_clasificador, clasificado_at)
            VALUES
                (:fuente, :proceso_id, :categoria_id, :subcategoria_id,
                 :puntaje, :confianza, :terminos, :texto,
                 :estado, :version, NOW())
            ON DUPLICATE KEY UPDATE
                categoria_id = VALUES(categoria_id),
                subcategoria_id = VALUES(subcategoria_id),
                puntaje = VALUES(puntaje),
                confianza = VALUES(confianza),
                terminos_encontrados = VALUES(terminos_encontrados),
                texto_analizado = VALUES(texto_analizado),
                estado = VALUES(estado),
                version_clasificador = VALUES(version_clasificador),
                clasificado_at = NOW()
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':fuente' => $fuente,
            ':proceso_id' => $procesoId,
            ':categoria_id' => $resultado['categoria_id'],
            ':subcategoria_id' => $resultado['subcategoria_id'],
            ':puntaje' => $resultado['puntaje'],
            ':confianza' => $resultado['confianza'],
            ':terminos' => json_encode($resultado['terminos_encontrados'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':texto' => $textoOriginal,
            ':estado' => $resultado['estado'],
            ':version' => $this->version
        ]);
    }

    /**
     * Procesa procesos que todavía no tienen registro en radar_clasificaciones.
     * Devuelve contadores y errores individuales.
     */
    public function clasificarPendientes(string $fuente, int $limite = 100): array
    {
        $fuente = strtoupper(trim($fuente));
        if (!in_array($fuente, ['SECOP', 'BMC'], true)) {
            throw new InvalidArgumentException('La fuente debe ser SECOP o BMC.');
        }

        $limite = max(1, min(1000, $limite));

        if ($fuente === 'SECOP') {
            $sql = "
                SELECT p.id
                FROM procesos p
                LEFT JOIN radar_clasificaciones r
                  ON r.fuente = 'SECOP' AND r.proceso_id = p.id
                WHERE p.fuente = 'SECOP' AND r.id IS NULL
                ORDER BY p.id DESC
                LIMIT {$limite}
            ";
        } else {
            $sql = "
                SELECT p.id
                FROM procesos p
                LEFT JOIN radar_clasificaciones r
                  ON r.fuente = 'BMC' AND r.proceso_id = p.id
                WHERE p.fuente = 'BMC' AND r.id IS NULL
                ORDER BY p.id DESC
                LIMIT {$limite}
            ";
        }

        $ids = $this->pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
        $resumen = [
            'fuente' => $fuente,
            'revisados' => 0,
            'clasificados' => 0,
            'revision' => 0,
            'sin_coincidencia' => 0,
            'errores' => []
        ];

        foreach ($ids as $id) {
            try {
                $r = $this->clasificarProceso($fuente, (int)$id);
                $resumen['revisados']++;
               if ($r['estado'] === 'clasificado') {
					$resumen['clasificados']++;
				} elseif ($r['estado'] === 'revision') {
					$resumen['revision']++;
				} elseif ($r['estado'] === 'sin_coincidencia') {
					$resumen['sin_coincidencia']++;
				}
            } catch (Throwable $e) {
                $resumen['errores'][] = [
                    'proceso_id' => (int)$id,
                    'error' => $e->getMessage()
                ];
            }
        }

        return $resumen;
    }

    public function recargarDiccionario(): void
    {
        $this->cargarDiccionario();
    }
}

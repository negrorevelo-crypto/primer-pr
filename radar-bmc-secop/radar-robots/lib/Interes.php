<?php
/**
 * Clasifica procesos de interés y aplica exclusiones UNSPSC.
 * Diseñado para SECOP.
 */
class Interes {

    private PDO $pdo;
    private array $terminos;
	private string $alcance;

    private PDOStatement $buscarCatalogo;
    private PDOStatement $buscarExclusion;

    public function __construct(PDO $pdo, string $alcance = 'secop') {

    if (!in_array($alcance, ['secop', 'bmc'], true)) {
        throw new InvalidArgumentException('Alcance inválido.');
    }

    $this->alcance = $alcance;

        $this->pdo = $pdo;

        // Cargar términos de interés.
        $this->terminos = $pdo->query(
            "SELECT termino
             FROM categorias_interes
             WHERE activo = 1"
        )->fetchAll(PDO::FETCH_COLUMN) ?: [];

        // Consulta del catálogo UNSPSC.
			$this->buscarCatalogo = $pdo->prepare(
				"SELECT codigo, nivel, codigo_padre, nivel_padre
				 FROM unspsc_catalog
				 WHERE codigo = :codigo
				 LIMIT 1"
			);
        // Consulta de exclusiones activas para SECOP.
        $this->buscarExclusion = $pdo->prepare(
            "SELECT codigo, nivel, alcance, motivo
             FROM unspsc_exclusiones
             WHERE codigo = :codigo
               AND nivel = :nivel
               AND activo = 1
               AND alcance IN ('ambas', :alcance)
             LIMIT 1"
        );
    }

    private static function norm(string $s): string {

        $s = mb_strtolower($s, 'UTF-8');

        return strtr($s, [
            'á'=>'a',
            'é'=>'e',
            'í'=>'i',
            'ó'=>'o',
            'ú'=>'u',
            'ñ'=>'n',
            'ü'=>'u'
        ]);
    }

    /**
     * Comprueba si el código UNSPSC está excluido.
     * Recorre los cuatro niveles jerárquicos.
     */
    private function estaExcluido($codigo): bool {

        $codigo = preg_replace('/\D+/', '', (string)$codigo);

        if (strlen($codigo) !== 8) {
            return false;
        }

        $actual = [
            'codigo' => $codigo,
            'nivel' => 4
        ];

        for ($i = 0; $i < 4 && $actual !== null; $i++) {

          $this->buscarCatalogo->execute([
  			  ':codigo' => $actual['codigo']
			]);

            $fila = $this->buscarCatalogo->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                break;
            }

          $this->buscarExclusion->execute([
				':codigo' => $fila['codigo'],
				':nivel' => (int)$fila['nivel'],
				':alcance' => $this->alcance
			]);

            if ($this->buscarExclusion->fetch(PDO::FETCH_ASSOC)) {
                return true;
            }

            if (
                empty($fila['codigo_padre']) ||
                empty($fila['nivel_padre'])
            ) {
                $actual = null;
            } else {
                $actual = [
                    'codigo' => (string)$fila['codigo_padre'],
                    'nivel' => (int)$fila['nivel_padre']
                ];
            }
        }

        return false;
    }

    /**
     * Determina si un proceso es de interés.
     * Primero aplica exclusiones y después palabras clave.
     */
    public function coincide(array $proc): bool {

        // 1. Las exclusiones tienen prioridad.
        if ($this->estaExcluido($proc['unspsc'] ?? null)) {
            return false;
        }

        // 2. Buscar coincidencias por palabras clave.
        if (!$this->terminos) {
            return false;
        }

        $texto = self::norm(
            ($proc['objeto'] ?? '') . ' ' .
            ($proc['categoria'] ?? '')
        );

        foreach ($this->terminos as $t) {

            $t = self::norm($t);

            if ($t !== '' && str_contains($texto, $t)) {
                return true;
            }
        }

        return false;
    }
}
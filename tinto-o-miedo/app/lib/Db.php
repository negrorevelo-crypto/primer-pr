<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        (string) config('db_host', '127.0.0.1'),
        (string) config('db_port', '3306'),
        (string) config('db_name', ''),
    );
    $pdo = new PDO($dsn, (string) config('db_user', ''), (string) config('db_password', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // Todas las fechas se guardan en UTC; la zona de cada cita se guarda aparte.
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function scalar(string $sql, array $params = []): mixed
{
    $value = q($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

/** @template T @param callable():T $fn @return T */
function transaction(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function nowUtc(): string
{
    return gmdate('Y-m-d H:i:s');
}

function utcPlus(string $interval): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify($interval)->format('Y-m-d H:i:s');
}

function securityEvent(?int $userId, string $event): void
{
    try {
        q('INSERT INTO security_events (user_id, event, created_at) VALUES (?, ?, ?)', [$userId, $event, nowUtc()]);
    } catch (Throwable) {
        // Un registro técnico fallido no debe romper el flujo del usuario.
    }
}

/** Error controlado que se muestra a la persona usuaria tal cual. */
final class UserError extends RuntimeException
{
}

/**
 * Consulta con parámetros con nombre que pueden repetirse (:me varias veces).
 * Con preparación nativa PDO no permite repetir un nombre: se convierten a posicionales.
 */
function qn(string $sql, array $params): PDOStatement
{
    $positional = [];
    $converted = preg_replace_callback('/(?<![:\w]):([a-z][a-z0-9_]*)/i', function (array $m) use ($params, &$positional): string {
        if (!array_key_exists($m[1], $params)) {
            throw new InvalidArgumentException('Falta el parámetro ' . $m[1]);
        }
        $positional[] = $params[$m[1]];
        return '?';
    }, $sql);
    return q((string) $converted, $positional);
}

<?php
declare(strict_types=1);

/*
 * Asigna o retira el rol de moderación a una cuenta existente y verificada.
 * Uso: php bin/make-moderator.php correo@ejemplo.com [--quitar]
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

$email = normalizeEmail($argv[1] ?? '');
$remove = in_array('--quitar', $argv, true);
$n = q("UPDATE users SET role = ? WHERE email = ? AND email_verified_at IS NOT NULL AND status = 'active'",
    [$remove ? 'member' : 'moderator', $email])->rowCount();
fwrite(STDOUT, $n ? ($remove ? "Rol retirado.\n" : "Cuenta convertida en moderadora.\n") : "No se encontró una cuenta activa y verificada con ese correo (o ya tenía ese rol).\n");

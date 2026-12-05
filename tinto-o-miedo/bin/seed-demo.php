<?php
declare(strict_types=1);

/*
 * SOLO LOCAL. Crea personas ficticias disponibles para probar YO ELIJO y SORPRÉNDEME.
 * Correos @ejemplo.test (dominio reservado, nunca entrega correo). Contraseña común: tinto-de-prueba-2026
 * Uso: php bin/seed-demo.php
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';
if (!isLocal()) {
    fwrite(STDERR, "Este script solo corre con app_env = local.\n");
    exit(1);
}

$people = [
    ['Ana', 'Bogotá', ['cafe', 'libros', 'cine']], ['Julián', 'Bogotá', ['deporte', 'musica']],
    ['Mafe', 'Bogotá', ['cafe', 'arte', 'fotografia']], ['Camilo R', 'Medellín', ['tecnologia', 'cafe']],
    ['Luisa', 'Bogotá', ['caminar', 'naturaleza']], ['Andrés', 'Cali', ['musica', 'cocina']],
    ['Valentina', 'Bogotá', ['idiomas', 'viajes', 'libros']], ['Santi', 'Villavicencio', ['juegos', 'historia']],
    ['Paola', 'Bogotá', []], ['Diego', 'Bogotá', ['emprender', 'cafe', 'tecnologia']],
    ['Carolina', 'Medellín', ['arte', 'cine']], ['Felipe', 'Bogotá', ['historia', 'libros']],
];
$hash = password_hash('tinto-de-prueba-2026', PASSWORD_DEFAULT);
foreach ($people as $i => [$name, $city, $interests]) {
    $email = 'demo' . ($i + 1) . '@ejemplo.test';
    if (scalar('SELECT 1 FROM users WHERE email = ?', [$email])) {
        continue;
    }
    $cityId = (int) scalar('SELECT id FROM cities WHERE active = 1 AND (name = ? OR name_es = ?) ORDER BY population DESC LIMIT 1', [$city, $city]);
    q('INSERT INTO users (email, password_hash, adult_confirmed_at, terms_version, terms_accepted_at, email_verified_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$email, $hash, nowUtc(), TERMS_VERSION, nowUtc(), nowUtc(), nowUtc()]);
    $id = (int) db()->lastInsertId();
    q("INSERT INTO profiles (user_id, display_name, city_id, availability, availability_updated_at) VALUES (?, ?, ?, 'available', ?)", [$id, $name, $cityId ?: null, nowUtc()]);
    foreach ($interests as $slug) {
        q('INSERT INTO user_interests (user_id, interest_id) SELECT ?, id FROM interests WHERE slug = ?', [$id, $slug]);
    }
}
fwrite(STDOUT, "Personas ficticias listas (demo1..demo12@ejemplo.test, contraseña tinto-de-prueba-2026).\n");

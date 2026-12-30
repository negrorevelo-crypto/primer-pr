<?php
declare(strict_types=1);

// Radar Amazon · único punto de entrada web. El código vive fuera de public/ (en ../app).
require dirname(__DIR__) . '/app/bootstrap.php';

start_session();
send_security_headers();

$route = preg_replace('/[^a-z_]/', '', (string) ($_GET['r'] ?? ''));

require APP_ROOT . '/app/routes.php';
dispatch($route);

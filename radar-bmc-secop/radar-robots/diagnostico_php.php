<?php
file_put_contents(
    __DIR__ . '/diagnostico_php_resultado.txt',
    "PHP_VERSION=" . PHP_VERSION . PHP_EOL .
    "PHP_BINARY=" . PHP_BINARY . PHP_EOL .
    "PHP_SAPI=" . PHP_SAPI . PHP_EOL .
    "__DIR__=" . __DIR__ . PHP_EOL .
    "DOCUMENT_ROOT=" . ($_SERVER['DOCUMENT_ROOT'] ?? '') . PHP_EOL
);
echo "OK";
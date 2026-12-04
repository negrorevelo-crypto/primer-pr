<?php
/*
 * Copie este archivo como config/config.php y complete los valores.
 * config/config.php es PRIVADO: no se sube a Git ni se comparte. Vive fuera de la raíz web.
 */
return [
    // 'local' muestra avisos de entorno de prueba y permite el correo en archivo. En el servidor: 'production'.
    'app_env' => 'production',
    'base_url' => 'https://tinto-o-miedo.revelco.com.co',

    // Base de datos propia de la app con un usuario de privilegio mínimo
    // (SELECT, INSERT, UPDATE, DELETE; CREATE/ALTER/INDEX/REFERENCES solo mientras se migra).
    'db_host' => 'localhost',
    'db_port' => '3306',
    'db_name' => 'CAMBIAR',
    'db_user' => 'CAMBIAR',
    'db_password' => 'CAMBIAR',

    // Correo (D-010, pendiente de validación). Mientras no se valide el buzón, dejar 'disabled'.
    // Con 'disabled' NO llegan los enlaces de verificación ni de recuperación: el registro no se puede completar.
    'mail_driver' => 'disabled',          // 'disabled' | 'smtp' | 'log' (solo local)
    'smtp_host' => 'mail.revelco.com.co',
    'smtp_port' => 465,                   // 465 = SSL implícito; 587 = STARTTLS
    'smtp_user' => 'notificaciones@revelco.com.co',
    'smtp_password' => 'CAMBIAR',
    'mail_from' => 'notificaciones@revelco.com.co',
    'mail_from_name' => 'Tinto o Miedo',
];

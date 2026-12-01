<?php
// Copie este archivo como revelco-sas-secrets.php (misma carpeta, fuera de public/) y complete los valores.
// revelco-sas-secrets.php no se sube a Git.
return [
    // Dirección pública del sitio (sin barra final).
    'SITE_URL' => 'https://revelco.com.co',
    // Buzón que recibe las solicitudes de contacto y de cotización.
    'NOTIFY_EMAIL' => '',
    // Remitente autorizado por el dominio (Plesk → Correo).
    'MAIL_FROM' => 'no-reply@revelco.com.co',
    // Acceso al administrador de contenidos (/admin/).
    'ADMIN_USER' => 'admin',
    // Genere el hash con: php -r "echo password_hash('SU-CLAVE', PASSWORD_DEFAULT);"
    'ADMIN_PASSWORD_HASH' => '',
    // Opcionales: Google Analytics 4 (G-XXXXXXX) y verificación de Search Console.
    'GA_MEASUREMENT_ID' => '',
    'GSC_VERIFICATION' => '',
];

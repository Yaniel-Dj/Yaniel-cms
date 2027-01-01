<?php
declare(strict_types=1);

/*
 * Copia este archivo como config.php y completa tus datos locales.
 * config.php está excluido de Git para no publicar credenciales.
 */
return [
    'app' => [
        'name' => 'Yaniel Mail',
        'base_url' => 'https://localhost/correo',
        'mail_domain' => 'yaniel.mail',
        'environment' => 'local',
    ],
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'yaniel_mail',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'integration' => [
        // Debe coincidir exactamente con YANIEL_MAIL_API_SECRET en YanielCMS.
        // Genera un secreto aleatorio de al menos 32 bytes.
        'api_secret' => 'CAMBIAR_POR_UN_SECRETO_ALEATORIO_DE_64_CARACTERES',
        'system_email' => 'noreply@yaniel.mail',
    ],
];

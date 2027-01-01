<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$required = [
    'correo/index.php',
    'correo/install.php',
    'correo/register.php',
    'correo/login.php',
    'correo/logout.php',
    'correo/mailbox.php',
    'correo/message.php',
    'correo/api.php',
    'correo/assets/css/app.css',
    'storage/yaniel-mail/app/bootstrap.php',
    'storage/yaniel-mail/config/config.example.php',
    'storage/yaniel-mail/database/schema.sql',
    'storage/yaniel-mail/database/migrations/001_yanielcms_system_mailbox.sql',
    'storage/yaniel-mail/database/migrations/002_yanielgm_system_mailbox.sql',
    'storage/yaniel-mail/database/migrations/003_restore_noreply_system_mailbox.sql',
    'storage/yaniel-mail/database/migrations/004_html_message_bodies.sql',
];
$failures = [];
foreach ($required as $relative) {
    if (!is_file($root . '/' . $relative)) {
        $failures[] = 'Falta archivo: ' . $relative;
    }
}
$layout = (string) @file_get_contents($root . '/app/Views/layouts/main.php');
if (!str_contains($layout, 'href="/correo/"') || !str_contains($layout, 'href="/correo/register.php"')) {
    $failures[] = 'Faltan los enlaces de Yaniel Mail en el menú del CMS.';
}
$envExample = (string) @file_get_contents($root . '/.env.example');
if (!str_contains($envExample, 'YANIEL_MAIL_API_URL=https://localhost/correo/api.php')) {
    $failures[] = 'La URL de ejemplo de la API no apunta a /correo/api.php.';
}
$installer = (string) @file_get_contents($root . '/correo/install.php');
if (!str_contains($installer, "'/storage/yaniel-mail'") || !str_contains($installer, "'/Yaniel-Mail'") || !str_contains($installer, "'/config/config.php'")) {
    $failures[] = 'El instalador no usa el almacenamiento privado o la migración de configuración anterior.';
}
$privateBootstrap = (string) @file_get_contents($root . '/storage/yaniel-mail/app/bootstrap.php');
if (!str_contains($privateBootstrap, "session_name('yaniel_mail_session')")) {
    $failures[] = 'La sesión independiente de Yaniel Mail no está configurada.';
}
$rootHtaccess = (string) @file_get_contents($root . '/.htaccess');
if (!str_contains($rootHtaccess, 'storage')) {
    $failures[] = 'No se detectó protección de la carpeta privada storage/.';
}
if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
    exit(1);
}
echo "Integración de Yaniel Mail: estructura, rutas, menú, API, sesión y almacenamiento privado verificados." . PHP_EOL;

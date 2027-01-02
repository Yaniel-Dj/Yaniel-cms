<?php
declare(strict_types=1);
http_response_code(410);
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="es"><meta charset="utf-8"><title>Yaniel Mail integrado</title><body style="font:16px system-ui;max-width:680px;margin:12vh auto;padding:24px;background:#101827;color:#eef2f7"><h1>Yaniel Mail se instala desde YanielCMS</h1><p>Yaniel Mail utiliza la conexión de tienda y la base de datos <strong>acore_shop</strong>. No necesita config/config.php ni una segunda conexión MySQL.</p><p>Ejecuta el instalador de mantenimiento de YanielCMS para aplicar las migraciones y después abre <a style="color:#e5c17a" href="/correo/">/correo/</a>.</p><p>Este instalador independiente está deshabilitado para evitar crear otra base de datos.</p></body></html>
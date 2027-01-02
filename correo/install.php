<?php
declare(strict_types=1);
http_response_code(410);
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalación de Yaniel Mail</title><body style="font:16px system-ui;max-width:700px;margin:12vh auto;padding:24px;background:#101827;color:#eef2f7"><h1>Yaniel Mail se instala desde el asistente de YanielCMS</h1><p>Primero termina la instalación de YanielCMS. En la pantalla final encontrarás el botón <strong>Instalar Yaniel Mail</strong>.</p><p>El segundo paso reutiliza el archivo <strong>.env</strong> y la conexión <strong>acore_shop</strong>. Crea solamente las tablas propias del correo y mantiene una sesión independiente. No necesita una segunda base de datos ni otra configuración MySQL.</p><p><a style="color:#e5c17a" href="/install.php">Abrir el asistente de YanielCMS</a></p></body></html>

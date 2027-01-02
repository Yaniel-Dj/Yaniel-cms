<?php
declare(strict_types=1);
require dirname(__DIR__) . '/storage/yaniel-mail/app/bootstrap.php';
$appName = (string) app_config('app.name', 'Yaniel Mail');
$mailDomain = (string) app_config('app.mail_domain', 'yaniel.mail');
if (current_user()) redirect('mailbox.php');
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#111827">
<title><?= e($appName) ?></title><link rel="stylesheet" href="assets/css/app.css?v=yaniel-mail-2">
</head>
<body><main class="shell">
<header class="topbar"><a class="brand" href="./"><span class="brand-mark">Y</span><?= e($appName) ?></a><nav class="top-nav"><span class="local-label">Mensajería privada</span><button class="theme-toggle" type="button" data-theme-toggle aria-label="Cambiar tema" title="Cambiar tema"><span data-theme-icon aria-hidden="true">☾</span></button><a class="cms-home-link" href="/" title="Volver a Yaniel CMS">⌂ Yaniel CMS</a></nav></header>
<section class="hero">
<div class="hero-copy">
<p class="eyebrow">MENSAJERÍA DE YANIELCMS</p>
<h1>Tus enlaces importantes, en un solo buzón.</h1>
<p class="intro">Crea tu cuenta para recibir de forma privada los enlaces de activación, recuperación de contraseña y las notificaciones de seguridad de YanielCMS.</p>
<div class="actions"><a class="button primary" href="register.php">Crear cuenta</a><a class="button secondary" href="login.php">Iniciar sesión</a></div>
<p class="address-hint">Tu dirección interna será <strong>usuario@<?= e($mailDomain) ?></strong>.</p>
</div>
<aside class="preview"><div class="preview-head"><span></span><span></span><span></span><b>Buzón de entrada</b></div>
<div class="preview-row active"><span class="avatar">Y</span><div><strong>YanielCMS</strong><small>Enlace de activación de cuenta</small></div><time>Nuevo</time></div>
<div class="preview-row"><span class="avatar alt">Y</span><div><strong>YanielCMS</strong><small>Solicitud de recuperación de contraseña</small></div><time>Seguro</time></div>
<div class="preview-footer"><span class="dot"></span> Solo recepción de mensajes automáticos</div></aside>
</section>
<footer>Yaniel Mail · Buzones internos para notificaciones de YanielCMS</footer>
</main><script src="assets/js/app.js?v=yaniel-mail-2"></script></body></html>
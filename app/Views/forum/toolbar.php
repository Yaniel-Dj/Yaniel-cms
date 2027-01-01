<?php
use Yaniel\Core\Auth;
$currentPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/foro'), PHP_URL_PATH) ?: '/foro');
$isHome = $currentPath === '/foro';
$isNotifications = $currentPath === '/foro/notificaciones';
$isProfile = $currentPath === '/foro/usuario';
?>
<nav class="forum-toolbar" aria-label="Herramientas del foro">
  <a class="<?= $isHome ? 'is-active' : '' ?>" href="/foro" <?= $isHome ? 'aria-current="page"' : '' ?>>Inicio del foro</a>
  <?php if (Auth::check()): ?>
    <a class="<?= $isNotifications ? 'is-active' : '' ?>" href="/foro/notificaciones" <?= $isNotifications ? 'aria-current="page"' : '' ?>>Notificaciones<?php if (!empty($unreadNotificationCount)): ?> <span class="forum-unread-badge"><?= (int) $unreadNotificationCount ?></span><?php endif; ?></a>
    <a class="<?= $isProfile ? 'is-active' : '' ?>" href="/foro/usuario?id=<?= (int) Auth::id() ?>" <?= $isProfile ? 'aria-current="page"' : '' ?>>Mi perfil del foro</a>
  <?php else: ?>
    <span class="forum-toolbar-note">Inicia sesión para recibir notificaciones y reaccionar.</span>
  <?php endif; ?>
</nav>

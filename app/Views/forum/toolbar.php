<?php
use Yaniel\Core\Auth;
?>
<nav class="forum-toolbar" aria-label="Herramientas del foro">
  <a href="/foro">Inicio del foro</a>
  <?php if (Auth::check()): ?>
    <a href="/foro/notificaciones">Notificaciones<?php if (!empty($unreadNotificationCount)): ?> <span class="forum-unread-badge"><?= (int) $unreadNotificationCount ?></span><?php endif; ?></a>
    <a href="/foro/usuario?id=<?= (int) Auth::id() ?>">Mi perfil del foro</a>
  <?php else: ?>
    <span class="forum-toolbar-note">Inicia sesión para recibir notificaciones y reaccionar.</span>
  <?php endif; ?>
</nav>

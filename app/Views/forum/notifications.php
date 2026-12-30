<?php
use Yaniel\Core\Csrf;
use Yaniel\Core\Http;
?>
<section class="forum-page">
  <?php require __DIR__ . '/toolbar.php'; ?>
  <nav class="forum-breadcrumb" aria-label="Ruta de navegación"><a href="/foro">Foro</a><span>›</span><strong>Notificaciones</strong></nav>
  <header class="forum-page-heading">
    <div><span class="eyebrow">ACTIVIDAD DE TU CUENTA</span><h1>Notificaciones</h1><p>Avisos cuando alguien responde a uno de tus temas o reacciona a tus publicaciones.</p></div>
    <?php if (!empty($unreadNotificationCount)): ?>
      <form method="post" action="/foro/notificaciones/leer"><?= Csrf::field() ?><button class="button button-gold" type="submit">Marcar todas como leídas</button></form>
    <?php endif; ?>
  </header>
  <div class="forum-notification-list">
    <?php if (($notifications ?? []) === []): ?>
      <div class="forum-empty"><span aria-hidden="true">✧</span><h2>No tienes notificaciones</h2><p>Cuando alguien interactúe con tus publicaciones, aparecerá aquí.</p></div>
    <?php else: ?>
      <?php foreach ($notifications as $notification): ?>
        <?php $actor = $authors[(int) $notification['actor_account_id']] ?? ['name' => 'Un jugador', 'avatar_url' => '/assets/images/profiles/default.png']; ?>
        <a class="forum-notification-row <?= (int) $notification['is_read'] === 0 ? 'is-unread' : '' ?>" href="/foro/tema?id=<?= (int) $notification['topic_id'] ?><?= !empty($notification['reply_id']) ? '#respuesta-' . (int) $notification['reply_id'] : '' ?>">
          <img src="<?= Http::escape($actor['avatar_url']) ?>" alt="" loading="lazy">
          <span class="forum-notification-copy">
            <strong><?= Http::escape($actor['name']) ?></strong>
            <span><?= $notification['type'] === 'reply' ? 'respondió a tu tema' : 'reaccionó a tu publicación' ?>: <?= Http::escape($notification['topic_title']) ?></span>
            <small><?= date('d/m/Y H:i', strtotime((string) $notification['created_at']) ?: time()) ?></small>
          </span>
          <?php if ((int) $notification['is_read'] === 0): ?><span class="forum-notification-dot" aria-label="Sin leer"></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

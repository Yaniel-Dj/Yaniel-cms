<?php
use Yaniel\Core\{Csrf, Http};
$selectedId = (int) ($selectedFriend['id'] ?? 0);
$pageError = is_string($pageError ?? null) ? $pageError : null;
$renderBadges = static function (array $profile): void {
    $badges = is_array($profile['ranks'] ?? null)
        ? $profile['ranks']
        : (!empty($profile['rank']) ? [$profile['rank']] : []);
    foreach ($badges as $badge) {
        if (!is_array($badge)) continue;
        if (!empty($badge['image'])): ?>
          <img class="yaniel-rank-image" src="<?= Http::escape($badge['image']) ?>" alt="<?= Http::escape($badge['label'] ?? 'Rango') ?>" title="<?= Http::escape($badge['label'] ?? 'Rango') ?>" loading="lazy">
        <?php else: ?>
          <span class="<?= Http::escape($badge['class'] ?? '') ?>"><?= Http::escape($badge['label'] ?? '') ?></span>
        <?php endif;
    }
};
?>
<section class="page-heading messages-heading">
  <div class="eyebrow">COMUNIDAD YANIEL</div>
  <h1>Mensajes privados</h1>
  <p>Conversaciones entre amigos del reino.</p>
</section>

<?php if ($pageError !== null): ?>
  <section class="messages-error panel" role="alert">
    <div class="eyebrow">SERVICIO TEMPORALMENTE NO DISPONIBLE · 503</div>
    <h2>No se pudieron cargar los mensajes</h2>
    <p><?= Http::escape($pageError) ?></p>
    <a class="button button-gold" href="/mensajes">Reintentar</a>
    <a class="messages-error-secondary" href="/amigos">Abrir Amigos</a>
  </section>
<?php else: ?>
<section class="messages-shell">
  <aside class="messages-sidebar">
    <div class="messages-sidebar-heading">
      <strong>Conversaciones</strong>
      <span><?= (int) $unreadMessageCount ?> sin leer</span>
    </div>
    <?php foreach ($friends as $friend): ?>
      <?php
        $friendId = (int) $friend['id'];
        $last = $friend['last_message'] ?? null;
        $preview = is_array($last) ? (string) ($last['body'] ?? '') : 'Aún no hay mensajes';
      ?>
      <a class="messages-friend<?= $selectedId === $friendId ? ' is-active' : '' ?>" href="/mensajes?id=<?= $friendId ?>">
        <span class="messages-avatar">
          <img src="<?= Http::escape($friend['avatar_url']) ?>" alt="" loading="lazy">
        </span>
        <span class="messages-friend-copy">
          <strong><?= Http::escape($friend['name']) ?></strong>
          <span class="messages-rank-badges"><?php $renderBadges($friend); ?></span>
          <small><?= Http::escape(mb_substr($preview, 0, 54, 'UTF-8')) ?></small>
        </span>
        <?php if ((int) $friend['unread_count'] > 0): ?><span class="messages-unread"><?= (int) $friend['unread_count'] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <?php if ($friends === []): ?>
      <div class="messages-empty-list">
        <p>Aún no tienes amigos para conversar.</p>
        <a href="/amigos">Buscar amigos</a>
      </div>
    <?php endif; ?>
    <a class="messages-friends-link" href="/amigos">Administrar amigos</a>
  </aside>

  <div class="messages-conversation">
    <?php if ($selectedFriend !== null): ?>
      <header class="messages-conversation-header">
        <span class="messages-avatar is-large"><img src="<?= Http::escape($selectedFriend['avatar_url']) ?>" alt=""></span>
        <div>
          <strong><?= Http::escape($selectedFriend['name']) ?></strong>
          <span class="messages-rank-badges"><?php $renderBadges($selectedFriend); ?></span>
          <a href="/foro/usuario?id=<?= (int) $selectedFriend['id'] ?>">Ver perfil</a>
        </div>
      </header>

      <div class="messages-history" aria-live="polite">
        <?php if ($conversation === []): ?>
          <div class="messages-first-note">Esta conversación está vacía. Saluda a tu amigo.</div>
        <?php endif; ?>
        <?php foreach ($conversation as $message): ?>
          <?php $own = (int) $message['sender_account_id'] === $currentAccountId; ?>
          <article class="message-bubble<?= $own ? ' is-own' : '' ?>">
            <p><?= nl2br(Http::escape((string) $message['body'])) ?></p>
            <time datetime="<?= Http::escape((string) $message['created_at']) ?>"><?= date('d/m/Y H:i', strtotime((string) $message['created_at']) ?: time()) ?></time>
          </article>
        <?php endforeach; ?>
      </div>

      <form class="messages-compose" method="post" action="/mensajes/enviar">
        <?= Csrf::field() ?>
        <input type="hidden" name="recipient_id" value="<?= (int) $selectedFriend['id'] ?>">
        <label class="sr-only" for="private-message-body">Escribe un mensaje</label>
        <textarea id="private-message-body" name="body" rows="3" maxlength="2000" placeholder="Escribe un mensaje a tu amigo..." required></textarea>
        <div class="messages-compose-footer">
          <small>Máximo 2 000 caracteres.</small>
          <button class="button button-gold" type="submit">Enviar mensaje</button>
        </div>
      </form>
    <?php else: ?>
      <div class="messages-welcome">
        <span class="messages-welcome-icon">✉</span>
        <h2>Tus conversaciones</h2>
        <p>Selecciona un amigo para abrir el chat o busca jugadores para ampliar tu lista.</p>
        <a class="button button-gold" href="/amigos">Ir a Amigos</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

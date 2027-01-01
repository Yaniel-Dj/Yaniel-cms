<?php
use Yaniel\Core\{Csrf, Http};
$author = $profile['author'];
$registeredAt = is_string($profile['registered_at'] ?? null) ? strtotime($profile['registered_at']) : false;
$relationshipStatus = (string) ($relationshipStatus ?? 'guest');
$isOwnProfile = $relationshipStatus === 'self';
$rankBadges = is_array($author['ranks'] ?? null) ? $author['ranks'] : (!empty($author['rank']) ? [$author['rank']] : []);
$hasFriendship = $relationshipStatus === 'friends';
?>
<section class="forum-page forum-public-profile">
  <?php require __DIR__ . '/toolbar.php'; ?>
  <nav class="forum-breadcrumb" aria-label="Ruta de navegación">
    <a href="/foro">Foro</a><span>›</span><strong>Perfil de jugador</strong>
  </nav>

  <header class="forum-profile-card">
    <div class="forum-profile-avatar-wrap<?= ($author['avatar_frame'] ?? '') === 'marco-legendario' ? ' avatar-frame-royal' : '' ?>">
      <img class="forum-profile-avatar" src="<?= Http::escape($author['avatar_url']) ?>" alt="Foto de perfil de <?= Http::escape($author['name']) ?>" width="128" height="128" loading="eager" decoding="async" fetchpriority="high">
    </div>
    <div class="forum-profile-main">
      <span class="eyebrow">PERFIL DE LA COMUNIDAD YANIEL</span>
      <h1><?= Http::escape($author['name']) ?></h1>
      <?php foreach ($rankBadges as $rankBadge): ?>
        <?php if (!empty($rankBadge['image'])): ?>
          <img class="yaniel-rank-image" src="<?= Http::escape($rankBadge['image']) ?>" alt="<?= Http::escape($rankBadge['label']) ?>" title="<?= Http::escape($rankBadge['label']) ?>" loading="eager" decoding="async">
        <?php else: ?>
          <span class="<?= Http::escape($rankBadge['class'] ?? '') ?>"><?= Http::escape($rankBadge['label'] ?? '') ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
      <p><?= !empty($author['is_staff']) ? 'Equipo del reino' : 'Miembro de la comunidad' ?></p>
      <small><?= $registeredAt ? 'Cuenta registrada el ' . date('d/m/Y', $registeredAt) : 'Miembro de Yaniel CMS' ?></small>
    </div>
    <?php if (!empty($author['is_staff'])): ?><span class="forum-flag is-staff">Equipo</span><?php endif; ?>
  </header>

  <div class="forum-profile-actions">
    <?php if ($isOwnProfile): ?>
      <a class="button button-gold" href="/cuenta?tab=perfil">Editar mi perfil</a>
    <?php elseif ($hasFriendship): ?>
      <a class="button button-gold" href="/mensajes?id=<?= (int) $author['id'] ?>">Enviar mensaje</a>
      <span class="forum-profile-friend-status">✓ Ya son amigos</span>
    <?php elseif ($relationshipStatus === 'request_sent'): ?>
      <span class="forum-profile-friend-status">Solicitud de amistad enviada</span>
    <?php elseif ($relationshipStatus === 'request_received'): ?>
      <form method="post" action="/amigos/accion">
        <?= Csrf::field() ?>
        <input type="hidden" name="friend_id" value="<?= (int) $author['id'] ?>">
        <input type="hidden" name="social_action" value="accept">
        <button class="button button-gold" type="submit">Aceptar solicitud</button>
      </form>
    <?php elseif ($relationshipStatus === 'guest'): ?>
      <button class="button button-gold" type="button" data-open-auth="login">Inicia sesión para conectar</button>
    <?php else: ?>
      <form method="post" action="/amigos/accion">
        <?= Csrf::field() ?>
        <input type="hidden" name="friend_id" value="<?= (int) $author['id'] ?>">
        <input type="hidden" name="social_action" value="add">
        <button class="button button-gold" type="submit">Añadir a amigos</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="forum-profile-stats">
    <div><strong><?= (int) $profile['topics'] ?></strong><span>Temas creados</span></div>
    <div><strong><?= (int) $profile['replies'] ?></strong><span>Respuestas</span></div>
    <div><strong><?= (int) $profile['reactions_received'] ?></strong><span>Me gusta recibidos</span></div>
  </div>
  <a class="forum-back-link" href="/foro">← Volver al foro</a>
</section>

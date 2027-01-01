<?php
use Yaniel\Core\{Http, Csrf};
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
<section class="page-heading">
  <div class="eyebrow">COMUNIDAD YANIEL</div>
  <h1>Amigos</h1>
  <p>Conecta con otros aventureros del reino.</p>
  <a class="button button-gold" href="/mensajes">Abrir mensajes</a>
</section>

<?php if ($pageError !== null): ?>
  <section class="social-friends-error panel" role="alert">
    <div class="eyebrow">SERVICIO TEMPORALMENTE NO DISPONIBLE · 503</div>
    <h2>No se pudo cargar Amigos</h2>
    <p><?= Http::escape($pageError) ?></p>
    <a class="button" href="/amigos">Reintentar</a>
  </section>
<?php else: ?>
<section class="social-friends-panel">
  <form class="social-friends-search" method="get" action="/amigos">
    <input name="buscar" value="<?= Http::escape($search) ?>" minlength="3" maxlength="32" placeholder="Buscar cuenta o jugador">
    <button class="button" type="submit">Buscar</button>
  </form>

  <?php if ($search !== ''): ?>
    <h2>Resultados de búsqueda</h2>
    <div class="social-friends-grid">
      <?php foreach ($results as $profile): ?>
        <?php $badges = is_array($profile['ranks'] ?? null) ? $profile['ranks'] : (!empty($profile['rank']) ? [$profile['rank']] : []); ?>
        <article class="social-friend-card">
          <img src="<?= Http::escape($profile['avatar_url']) ?>" alt="">
          <div class="social-friend-info">
            <strong><?= Http::escape($profile['name']) ?></strong>
            <span class="social-rank-badges"><?php $renderBadges($profile); ?></span>
            <a href="/foro/usuario?id=<?= (int) $profile['id'] ?>">Ver perfil</a>
          </div>
          <form method="post" action="/amigos/accion">
            <?= Csrf::field() ?>
            <input type="hidden" name="friend_id" value="<?= (int) $profile['id'] ?>">
            <input type="hidden" name="social_action" value="add">
            <button class="button button-small" type="submit">Añadir</button>
          </form>
        </article>
      <?php endforeach; ?>
      <?php if (!$results): ?><p class="empty">No se encontraron jugadores.</p><?php endif; ?>
    </div>
  <?php endif; ?>

  <h2>Solicitudes recibidas <small><?= count($incoming) ?></small></h2>
  <div class="social-friends-grid">
    <?php foreach ($incoming as $profile): ?>
      <article class="social-friend-card">
        <img src="<?= Http::escape($profile['avatar_url']) ?>" alt="">
        <div class="social-friend-info">
          <strong><?= Http::escape($profile['name']) ?></strong>
          <span class="social-rank-badges"><?php $renderBadges($profile); ?></span>
        </div>
        <?php foreach (['accept' => 'Aceptar', 'reject' => 'Rechazar'] as $action => $label): ?>
          <form method="post" action="/amigos/accion">
            <?= Csrf::field() ?>
            <input type="hidden" name="friend_id" value="<?= (int) $profile['id'] ?>">
            <input type="hidden" name="social_action" value="<?= $action ?>">
            <button class="button button-small" type="submit"><?= $label ?></button>
          </form>
        <?php endforeach; ?>
      </article>
    <?php endforeach; ?>
    <?php if (!$incoming): ?><p class="empty">No tienes solicitudes pendientes.</p><?php endif; ?>
  </div>

  <h2>Mis amigos <small><?= count($friends) ?></small></h2>
  <div class="social-friends-grid">
    <?php foreach ($friends as $profile): ?>
      <article class="social-friend-card">
        <img src="<?= Http::escape($profile['avatar_url']) ?>" alt="">
        <div class="social-friend-info">
          <strong><?= Http::escape($profile['name']) ?></strong>
          <span class="social-rank-badges"><?php $renderBadges($profile); ?></span>
          <a href="/foro/usuario?id=<?= (int) $profile['id'] ?>">Ver perfil</a>
          <a href="/mensajes?id=<?= (int) $profile['id'] ?>">Enviar mensaje</a>
        </div>
        <form method="post" action="/amigos/accion" onsubmit="return confirm('¿Eliminar esta amistad?')">
          <?= Csrf::field() ?>
          <input type="hidden" name="friend_id" value="<?= (int) $profile['id'] ?>">
          <input type="hidden" name="social_action" value="remove">
          <button class="button button-small" type="submit">Eliminar</button>
        </form>
      </article>
    <?php endforeach; ?>
    <?php if (!$friends): ?><p class="empty">Todavía no tienes amigos. Busca jugadores para añadirlos.</p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

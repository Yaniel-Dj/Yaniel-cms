<?php
use Yaniel\Core\{Auth, Csrf, Http};
$topicAuthor = $authors[(int) $topic['author_account_id']] ?? ['id' => (int) $topic['author_account_id'], 'name' => 'Jugador', 'avatar_url' => '/assets/images/profiles/default.png', 'is_staff' => false];
$topicImages = $attachmentsByTarget['topic'][(int) $topic['id']] ?? [];
$topicAuthorBadges = is_array($topicAuthor['ranks'] ?? null) ? $topicAuthor['ranks'] : (!empty($topicAuthor['rank']) ? [$topicAuthor['rank']] : []);
$topicReaction = $topicReaction ?? ['count' => 0, 'reacted' => false];
?>
<section class="forum-page">
  <?php require __DIR__ . '/toolbar.php'; ?>
  <nav class="forum-breadcrumb" aria-label="Ruta de navegación">
    <a href="/foro">Foro</a><span>›</span><span><?= Http::escape($topic['category_name']) ?></span><span>›</span><a href="/foro/seccion?id=<?= (int) $topic['forum_id'] ?>"><?= Http::escape($topic['forum_name']) ?></a>
  </nav>

  <article class="forum-post-card forum-original-post">
    <header class="forum-post-header">
      <div><span class="eyebrow">TEMA DE LA COMUNIDAD</span><h1><?= Http::escape($topic['title']) ?></h1></div>
      <div class="forum-post-flags">
        <?php if ((int) $topic['is_pinned'] === 1): ?><span class="forum-flag is-pinned">Fijado</span><?php endif; ?>
        <?php if ((int) $topic['is_locked'] === 1): ?><span class="forum-flag is-locked">Cerrado</span><?php endif; ?>
      </div>
    </header>
    <div class="forum-post-body">
      <aside class="forum-post-author">
        <a href="/foro/usuario?id=<?= (int) $topicAuthor['id'] ?>"><img src="<?= Http::escape($topicAuthor['avatar_url']) ?>" alt="" loading="lazy"></a>
        <strong><a href="/foro/usuario?id=<?= (int) $topicAuthor['id'] ?>"><?= Http::escape($topicAuthor['name']) ?></a></strong>
        <?php foreach ($topicAuthorBadges as $rankBadge): ?>
          <?php if (!empty($rankBadge['image'])): ?><img class="yaniel-rank-image" src="<?= Http::escape($rankBadge['image']) ?>" alt="<?= Http::escape($rankBadge['label']) ?>" title="<?= Http::escape($rankBadge['label']) ?>" loading="lazy"><?php else: ?><span class="<?= Http::escape($rankBadge['class'] ?? '') ?>"><?= Http::escape($rankBadge['label'] ?? '') ?></span><?php endif; ?>
        <?php endforeach; ?>
        <?php if (!empty($topicAuthor['is_staff'])): ?><span class="forum-author-role">Equipo del reino</span><?php else: ?><span class="forum-author-role">Jugador</span><?php endif; ?>
      </aside>
      <div class="forum-post-content">
        <div class="forum-post-meta">Publicado el <?= date('d/m/Y H:i', strtotime((string) $topic['created_at']) ?: time()) ?></div>
        <div class="forum-post-text"><?= nl2br(Http::escape($topic['content'])) ?></div>
        <?php if ($topicImages !== []): ?><div class="forum-attachments"><?php foreach ($topicImages as $image): ?><a href="/foro/imagen?id=<?= (int) $image['id'] ?>" target="_blank" rel="noopener"><img src="/foro/imagen?id=<?= (int) $image['id'] ?>" alt="Imagen adjunta" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
        <?php if (Auth::check()): ?>
          <form class="forum-reaction-form" method="post" action="/foro/reaccion">
            <?= Csrf::field() ?><input type="hidden" name="entity_type" value="topic"><input type="hidden" name="entity_id" value="<?= (int) $topic['id'] ?>">
            <button class="forum-reaction-button <?= !empty($topicReaction['reacted']) ? 'is-active' : '' ?>" type="submit" aria-pressed="<?= !empty($topicReaction['reacted']) ? 'true' : 'false' ?>">♥ Me gusta <span><?= (int) ($topicReaction['count'] ?? 0) ?></span></button>
          </form>
        <?php else: ?><span class="forum-reaction-count">♥ <?= (int) ($topicReaction['count'] ?? 0) ?> me gusta</span><?php endif; ?>
        <?php if ($canEditTopic): ?><a class="forum-inline-action" href="/foro/editar?id=<?= (int) $topic['id'] ?>">Editar tema</a><?php endif; ?>
      </div>
    </div>
    <?php if ($isModerator): ?>
      <footer class="forum-moderator-tools">
        <span>Herramientas de moderación</span>
        <form method="post" action="/foro/moderar">
          <?= Csrf::field() ?><input type="hidden" name="topic_id" value="<?= (int) $topic['id'] ?>">
          <button class="forum-tool-button" type="submit" name="action" value="pin"><?= (int) $topic['is_pinned'] === 1 ? 'Quitar fijado' : 'Fijar tema' ?></button>
          <button class="forum-tool-button" type="submit" name="action" value="lock"><?= (int) $topic['is_locked'] === 1 ? 'Reabrir tema' : 'Cerrar tema' ?></button>
          <button class="forum-tool-button is-danger" type="submit" name="action" value="delete" onclick="return confirm('¿Eliminar este tema y todas sus respuestas?')">Eliminar</button>
        </form>
      </footer>
    <?php endif; ?>
  </article>

  <div class="forum-replies-heading"><div><span class="eyebrow">CONVERSACIÓN</span><h2>Respuestas</h2></div><span><?= (int) $totalReplies ?> respuestas</span></div>

  <?php if (($replies ?? []) === []): ?>
    <div class="forum-empty forum-empty-compact"><p>Este tema todavía no tiene respuestas. Sé el primero en participar.</p></div>
  <?php else: ?>
    <div class="forum-replies-list">
      <?php foreach ($replies as $reply): ?>
        <?php $replyAuthor = $authors[(int) $reply['author_account_id']] ?? ['id' => (int) $reply['author_account_id'], 'name' => 'Jugador', 'avatar_url' => '/assets/images/profiles/default.png', 'is_staff' => false]; ?>
        <?php $replyAuthorBadges = is_array($replyAuthor['ranks'] ?? null) ? $replyAuthor['ranks'] : (!empty($replyAuthor['rank']) ? [$replyAuthor['rank']] : []); ?>
        <?php $replyImages = $attachmentsByTarget['reply'][(int) $reply['id']] ?? []; $replyReaction = $replyReactions[(int) $reply['id']] ?? ['count' => 0, 'reacted' => false]; ?>
        <article class="forum-post-card forum-reply-card" id="respuesta-<?= (int) $reply['id'] ?>">
          <aside class="forum-reply-author">
            <a href="/foro/usuario?id=<?= (int) $replyAuthor['id'] ?>"><img src="<?= Http::escape($replyAuthor['avatar_url']) ?>" alt="" loading="lazy"></a>
            <strong><a href="/foro/usuario?id=<?= (int) $replyAuthor['id'] ?>"><?= Http::escape($replyAuthor['name']) ?></a></strong>
            <?php foreach ($replyAuthorBadges as $rankBadge): ?>
              <?php if (!empty($rankBadge['image'])): ?><img class="yaniel-rank-image" src="<?= Http::escape($rankBadge['image']) ?>" alt="<?= Http::escape($rankBadge['label']) ?>" title="<?= Http::escape($rankBadge['label']) ?>" loading="lazy"><?php else: ?><span class="<?= Http::escape($rankBadge['class'] ?? '') ?>"><?= Http::escape($rankBadge['label'] ?? '') ?></span><?php endif; ?>
            <?php endforeach; ?>
            <?php if (!empty($replyAuthor['is_staff'])): ?><span class="forum-author-role">Equipo</span><?php endif; ?>
          </aside>
          <div class="forum-reply-content">
            <div class="forum-post-meta">Respondió el <?= date('d/m/Y H:i', strtotime((string) $reply['created_at']) ?: time()) ?></div>
            <div class="forum-post-text"><?= nl2br(Http::escape($reply['content'])) ?></div>
            <?php if ($replyImages !== []): ?><div class="forum-attachments"><?php foreach ($replyImages as $image): ?><a href="/foro/imagen?id=<?= (int) $image['id'] ?>" target="_blank" rel="noopener"><img src="/foro/imagen?id=<?= (int) $image['id'] ?>" alt="Imagen adjunta" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
            <?php if (Auth::check()): ?>
              <form class="forum-reaction-form" method="post" action="/foro/reaccion">
                <?= Csrf::field() ?><input type="hidden" name="entity_type" value="reply"><input type="hidden" name="entity_id" value="<?= (int) $reply['id'] ?>">
                <button class="forum-reaction-button <?= !empty($replyReaction['reacted']) ? 'is-active' : '' ?>" type="submit" aria-pressed="<?= !empty($replyReaction['reacted']) ? 'true' : 'false' ?>">♥ Me gusta <span><?= (int) ($replyReaction['count'] ?? 0) ?></span></button>
              </form>
            <?php else: ?><span class="forum-reaction-count">♥ <?= (int) ($replyReaction['count'] ?? 0) ?> me gusta</span><?php endif; ?>
            <?php if (!empty($replyPermissions[(int) $reply['id']])): ?>
              <form method="post" action="/foro/respuesta/eliminar" class="forum-delete-reply" onsubmit="return confirm('¿Eliminar esta respuesta?')">
                <?= Csrf::field() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                <button type="submit" class="forum-inline-action is-danger">Eliminar respuesta</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($totalPages > 1): ?>
    <nav class="forum-pagination" aria-label="Paginación de respuestas">
      <?php for ($number = 1; $number <= $totalPages; $number++): ?>
        <a class="<?= $number === $currentPage ? 'is-current' : '' ?>" href="/foro/tema?id=<?= (int) $topic['id'] ?>&amp;pagina=<?= $number ?>" <?= $number === $currentPage ? 'aria-current="page"' : '' ?>><?= $number ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>

  <section class="forum-reply-editor panel">
    <?php if (!Auth::check()): ?>
      <h2>Participa en la conversación</h2><p>Inicia sesión con tu cuenta de Yaniel para responder a este tema.</p>
      <button class="button button-gold" type="button" data-open-auth="login">Iniciar sesión</button>
    <?php elseif ((int) $topic['is_locked'] === 1): ?>
      <h2>Tema cerrado</h2><p>El equipo ha cerrado este tema. Ya no se pueden añadir respuestas.</p>
    <?php elseif (!$canReply): ?>
      <h2>Acceso restringido</h2><p>Esta sección no permite responder con el rango de tu cuenta.</p>
    <?php else: ?>
      <h2>Escribe una respuesta</h2>
      <form method="post" action="/foro/responder" enctype="multipart/form-data">
        <?= Csrf::field() ?><input type="hidden" name="topic_id" value="<?= (int) $topic['id'] ?>">
        <textarea name="content" rows="6" maxlength="6000" minlength="2" placeholder="Escribe tu respuesta..." required></textarea>
        <label class="forum-upload-label" for="forum-reply-images">Adjuntar imágenes</label>
        <input id="forum-reply-images" class="forum-image-input" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
        <p class="forum-editor-hint">Hasta 3 imágenes JPG, PNG, GIF o WEBP; máximo 5 MB cada una.</p>
        <div class="forum-editor-actions"><span class="forum-editor-hint">Respeta a los demás jugadores. Máximo 6 000 caracteres.</span><button class="button button-gold" type="submit">Publicar respuesta</button></div>
      </form>
    <?php endif; ?>
  </section>
  <a class="forum-back-link" href="/foro/seccion?id=<?= (int) $topic['forum_id'] ?>">← Volver a <?= Http::escape($topic['forum_name']) ?></a>
</section>

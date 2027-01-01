<?php
use Yaniel\Core\Http;
?>
<section class="forum-page">
  <?php require __DIR__ . '/toolbar.php'; ?>
  <nav class="forum-breadcrumb" aria-label="Ruta de navegación">
    <a href="/foro">Foro</a><span>›</span><span><?= Http::escape($section['category_name']) ?></span><span>›</span><strong><?= Http::escape($section['name']) ?></strong>
  </nav>

  <header class="forum-page-heading">
    <div class="forum-section-heading-main"><img class="forum-section-heading-icon" src="<?= Http::escape(\Yaniel\Services\ForumVisuals::sectionIcon((string) $section['slug'])) ?>" alt="" aria-hidden="true"><div><span class="eyebrow">SECCIÓN DEL FORO</span><h1><?= Http::escape($section['name']) ?></h1><p><?= Http::escape($section['description']) ?></p></div></div>
    <?php if ($canCreateTopic): ?>
      <a class="button button-gold" href="/foro/crear?id=<?= (int) $section['id'] ?>">＋ Crear tema</a>
    <?php elseif (!\Yaniel\Core\Auth::check()): ?>
      <button class="button button-gold" type="button" data-open-auth="login">Inicia sesión para publicar</button>
    <?php else: ?>
      <span class="forum-permission-note">Publicación reservada al equipo</span>
    <?php endif; ?>
  </header>

  <div class="forum-topic-list">
    <?php if (($topics ?? []) === []): ?>
      <div class="forum-empty">
        <span aria-hidden="true">✧</span><h2>Esta sección todavía está vacía</h2>
        <p>Cuando se publique el primer tema, aparecerá aquí.</p>
        <?php if ($canCreateTopic): ?><a class="button button-gold" href="/foro/crear?id=<?= (int) $section['id'] ?>">Crear el primer tema</a><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="forum-topic-list-head"><span>Temas</span><span>Actividad</span></div>
      <?php foreach ($topics as $topic): ?>
        <?php
          $author = $authors[(int) $topic['author_account_id']] ?? ['name' => 'Jugador', 'avatar_url' => '/assets/images/profiles/default.png', 'is_staff' => false];
          $authorBadges = is_array($author['ranks'] ?? null) ? $author['ranks'] : (!empty($author['rank']) ? [$author['rank']] : []);
          $lastAuthor = $authors[(int) $topic['last_author_account_id']] ?? $author;
          $excerpt = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $topic['content'])));
          if (mb_strlen($excerpt, 'UTF-8') > 150) $excerpt = mb_substr($excerpt, 0, 147, 'UTF-8') . '…';
        ?>
        <article class="forum-topic-row">
          <a class="forum-topic-author-avatar" href="/foro/usuario?id=<?= (int) $author['id'] ?>" aria-label="Ver perfil de <?= Http::escape($author['name']) ?>">
            <img src="<?= Http::escape($author['avatar_url']) ?>" alt="" loading="lazy">
          </a>
          <div class="forum-topic-main">
            <div class="forum-topic-flags">
              <?php if ((int) $topic['is_pinned'] === 1): ?><span class="forum-flag is-pinned">Fijado</span><?php endif; ?>
              <?php if ((int) $topic['is_locked'] === 1): ?><span class="forum-flag is-locked">Cerrado</span><?php endif; ?>
              <?php if (!empty($author['is_staff'])): ?><span class="forum-flag is-staff">Equipo</span><?php endif; ?>
            </div>
            <a class="forum-topic-title" href="/foro/tema?id=<?= (int) $topic['id'] ?>"><?= Http::escape($topic['title']) ?></a>
            <p><?= Http::escape($excerpt) ?></p>
            <span class="forum-topic-byline">Por <a href="/foro/usuario?id=<?= (int) $author['id'] ?>"><?= Http::escape($author['name']) ?></a> <?php foreach ($authorBadges as $rankBadge): ?><?php if (!empty($rankBadge['image'])): ?><img class="yaniel-rank-image" src="<?= Http::escape($rankBadge['image']) ?>" alt="<?= Http::escape($rankBadge['label']) ?>" title="<?= Http::escape($rankBadge['label']) ?>" loading="lazy"><?php else: ?><span class="<?= Http::escape($rankBadge['class'] ?? '') ?>"><?= Http::escape($rankBadge['label'] ?? '') ?></span><?php endif; ?><?php endforeach; ?> · <?= date('d/m/Y H:i', strtotime((string) $topic['created_at']) ?: time()) ?></span>
          </div>
          <div class="forum-topic-replies"><strong><?= (int) $topic['replies_count'] ?></strong><small>Respuestas</small></div>
          <div class="forum-topic-last">
            <a href="/foro/usuario?id=<?= (int) $lastAuthor['id'] ?>"><img src="<?= Http::escape($lastAuthor['avatar_url']) ?>" alt="" loading="lazy"></a>
            <span><strong><a href="/foro/usuario?id=<?= (int) $lastAuthor['id'] ?>"><?= Http::escape($lastAuthor['name']) ?></a></strong><small><?= date('d/m/Y H:i', strtotime((string) $topic['last_activity_at']) ?: time()) ?></small></span>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav class="forum-pagination" aria-label="Paginación de temas">
      <?php for ($number = 1; $number <= $totalPages; $number++): ?>
        <a class="<?= $number === $currentPage ? 'is-current' : '' ?>" href="/foro/seccion?id=<?= (int) $section['id'] ?>&amp;pagina=<?= $number ?>" <?= $number === $currentPage ? 'aria-current="page"' : '' ?>><?= $number ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
  <a class="forum-back-link" href="/foro">← Volver a todas las categorías</a>
</section>

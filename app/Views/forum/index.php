<?php
use Yaniel\Core\Http;
?>
<section class="forum-page">
  <?php require __DIR__ . '/toolbar.php'; ?>
  <header class="forum-hero">
    <div class="forum-hero-copy">
      <span class="eyebrow">YANIEL CMS · COMUNIDAD</span>
      <h1>Foro de la comunidad</h1>
      <p>Comparte tus aventuras, resuelve dudas y conversa con otros jugadores de Azeroth.</p>
      <div class="forum-hero-actions">
        <a class="button button-gold" href="#foro-categorias">Explorar secciones</a>
        <?php if (!\Yaniel\Core\Auth::check()): ?>
          <button class="button forum-button-secondary" type="button" data-open-auth="login">Iniciar sesión para publicar</button>
        <?php endif; ?>
      </div>
    </div>
    <div class="forum-hero-mark" aria-hidden="true"><img class="forum-hero-mark-icon" src="/assets/images/forums/forums/forum_017.png" alt=""><strong>AZEROTH</strong><small>UN LUGAR PARA COMPARTIR</small></div>
  </header>

  <div class="forum-overview-stats" aria-label="Estadísticas del foro">
    <div><strong><?= number_format((int) ($stats['topics'] ?? 0)) ?></strong><span>Temas publicados</span></div>
    <div><strong><?= number_format((int) ($stats['replies'] ?? 0)) ?></strong><span>Respuestas</span></div>
    <div><strong><?= number_format((int) ($stats['members'] ?? 0)) ?></strong><span>Participantes</span></div>
  </div>

  <div class="forum-section-heading" id="foro-categorias">
    <div><span class="eyebrow">PUNTO DE ENCUENTRO</span><h2>Categorías del foro</h2></div>
    <span class="forum-heading-note">Elige una sección para entrar en la conversación.</span>
  </div>

  <?php foreach (($categories ?? []) as $category): ?>
    <?php $categorySections = $sections[(int) $category['id']] ?? []; ?>
    <?php if ($categorySections === []) continue; ?>
    <section class="forum-category">
      <header class="forum-category-heading">
        <span class="forum-category-emblem" aria-hidden="true"><img src="<?= Http::escape(\Yaniel\Services\ForumVisuals::categoryIcon((string) $category['slug'])) ?>" alt=""></span>
        <div><h3><?= Http::escape($category['name']) ?></h3><p><?= Http::escape($category['description']) ?></p></div>
      </header>
      <div class="forum-section-list">
        <?php foreach ($categorySections as $section): ?>
          <?php
            $last = $section['last_activity'] ?? null;
            $lastAuthor = is_array($last) ? ($authors[(int) ($last['author_account_id'] ?? 0)] ?? null) : null;
          ?>
          <article class="forum-section-row">
            <a class="forum-section-main" href="/foro/seccion?id=<?= (int) $section['id'] ?>">
              <span class="forum-section-icon" aria-hidden="true"><img src="<?= Http::escape(\Yaniel\Services\ForumVisuals::sectionIcon((string) $section['slug'])) ?>" alt=""></span>
              <span class="forum-section-copy">
                <strong><?= Http::escape($section['name']) ?></strong>
                <small><?= Http::escape($section['description']) ?></small>
              </span>
            </a>
            <div class="forum-section-counts">
              <span><strong><?= (int) $section['topic_count'] ?></strong><small>Temas</small></span>
              <span><strong><?= (int) $section['reply_count'] ?></strong><small>Respuestas</small></span>
            </div>
            <div class="forum-section-last">
              <?php if (is_array($last) && $lastAuthor !== null): ?>
                <a class="forum-last-topic" href="/foro/tema?id=<?= (int) $last['topic_id'] ?>"><?= Http::escape($last['title']) ?></a>
                <span class="forum-last-author">
                  <a href="/foro/usuario?id=<?= (int) $lastAuthor['id'] ?>" aria-label="Ver perfil de <?= Http::escape($lastAuthor['name']) ?>"><img src="<?= Http::escape($lastAuthor['avatar_url']) ?>" alt="" loading="lazy"></a>
                  <a href="/foro/usuario?id=<?= (int) $lastAuthor['id'] ?>"><?= Http::escape($lastAuthor['name']) ?></a>
                  <time datetime="<?= Http::escape($last['activity_at']) ?>"><?= date('d/m/Y H:i', strtotime((string) $last['activity_at']) ?: time()) ?></time>
                </span>
              <?php else: ?>
                <span class="forum-no-activity">Todavía no hay publicaciones</span>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>

  <p class="forum-footer-note">Respeta las reglas del reino y ayuda a mantener una comunidad agradable para todos.</p>
</section>

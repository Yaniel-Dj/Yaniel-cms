<?php
use Yaniel\Core\{Csrf, Http};
?>
<section class="forum-page forum-form-page">
  <nav class="forum-breadcrumb" aria-label="Ruta de navegación">
    <a href="/foro">Foro</a><span>›</span><a href="/foro/seccion?id=<?= (int) $topic['forum_id'] ?>"><?= Http::escape($topic['forum_name']) ?></a><span>›</span><a href="/foro/tema?id=<?= (int) $topic['id'] ?>"><?= Http::escape($topic['title']) ?></a><span>›</span><strong>Editar</strong>
  </nav>
  <header class="forum-page-heading"><div><span class="eyebrow">EDITAR PUBLICACIÓN</span><h1>Editar tema</h1><p>Actualiza el título o el contenido de tu publicación.</p></div></header>
  <form class="forum-editor panel" method="post" action="/foro/editar">
    <?= Csrf::field() ?>
    <input type="hidden" name="topic_id" value="<?= (int) $topic['id'] ?>">
    <label for="forum-topic-title">Título del tema</label>
    <input id="forum-topic-title" name="title" type="text" maxlength="120" minlength="5" value="<?= Http::escape($topic['title']) ?>" required>
    <label for="forum-topic-content">Mensaje</label>
    <textarea id="forum-topic-content" name="content" rows="12" maxlength="12000" minlength="20" required><?= Http::escape($topic['content']) ?></textarea>
    <p class="forum-editor-hint">El contenido se guarda como texto y se escapa al mostrarlo.</p>
    <div class="forum-editor-actions"><a class="button forum-button-secondary" href="/foro/tema?id=<?= (int) $topic['id'] ?>">Cancelar</a><button class="button button-gold" type="submit">Guardar cambios</button></div>
  </form>
</section>

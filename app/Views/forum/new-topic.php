<?php
use Yaniel\Core\{Csrf, Http};
?>
<section class="forum-page forum-form-page">
  <?php require __DIR__ . '/toolbar.php'; ?>
  <nav class="forum-breadcrumb" aria-label="Ruta de navegación">
    <a href="/foro">Foro</a><span>›</span><a href="/foro/seccion?id=<?= (int) $section['id'] ?>"><?= Http::escape($section['name']) ?></a><span>›</span><strong>Nuevo tema</strong>
  </nav>
  <header class="forum-page-heading"><div><span class="eyebrow">NUEVA CONVERSACIÓN</span><h1>Crear un tema</h1><p>Publicarás en <strong><?= Http::escape($section['name']) ?></strong>.</p></div></header>
  <form class="forum-editor panel" method="post" action="/foro/crear" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <input type="hidden" name="forum_id" value="<?= (int) $section['id'] ?>">
    <label for="forum-topic-title">Título del tema</label>
    <input id="forum-topic-title" name="title" type="text" maxlength="120" minlength="5" placeholder="Escribe un título claro para tu tema" required>
    <label for="forum-topic-content">Mensaje</label>
    <textarea id="forum-topic-content" name="content" rows="12" maxlength="12000" minlength="20" placeholder="Cuéntale a la comunidad lo que quieres compartir..." required></textarea>
    <label for="forum-topic-images">Adjuntar imágenes</label>
    <input id="forum-topic-images" class="forum-image-input" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
    <p class="forum-editor-hint">Hasta 3 imágenes JPG, PNG, GIF o WEBP; máximo 5 MB cada una. El contenido se muestra como texto seguro.</p>
    <div class="forum-editor-actions"><a class="button forum-button-secondary" href="/foro/seccion?id=<?= (int) $section['id'] ?>">Cancelar</a><button class="button button-gold" type="submit">Publicar tema</button></div>
  </form>
</section>

<?php use Yaniel\Core\Http; ?>
<section class="page-heading"><div class="eyebrow">COMUNIDAD DEL REINO</div><h1><?= Http::escape($contentTitle) ?></h1></section>
<?php if(empty($rows)): ?>
  <div class="empty">No hay contenido publicado todavía.</div>
<?php else: ?>
  <div class="content-list public-content-list">
    <?php foreach($rows as $row): ?>
      <?php
        $contentImage=(string)($row['imagen']??'');
        $contentImage=preg_match('/^news_[a-f0-9]{32}\.jpg$/D',$contentImage)?$contentImage:'';
        $contentImagePath=YANIEL_ROOT.'/uploads/noticias/'.$contentImage;
        $contentImageExists=$contentTitle==='Noticias' && $contentImage!=='' && is_file($contentImagePath);
      ?>
      <article class="panel content-card public-content-card<?= $contentImageExists ? ' has-feature-image' : '' ?>">
        <?php if($contentImageExists): ?><img class="content-feature-image" src="/uploads/noticias/<?= rawurlencode($contentImage) ?>" alt="Imagen de <?= Http::escape($row['titulo']??'noticia') ?>" loading="lazy" decoding="async"><?php endif; ?>
        <div class="eyebrow"><?= Http::escape($row['fecha']??'') ?> · <?= Http::escape($row['autor']??'') ?></div>
        <h2><?= Http::escape($row['titulo']??'') ?></h2>
        <div class="content-body"><?= nl2br(Http::escape($row['contenido']??'')) ?></div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

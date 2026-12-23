<?php use Yaniel\Core\Http; ?>
<?php
// Iconos locales de las profesiones. Las profesiones sin icono confirmado
// conservan el símbolo que ya trae el catálogo, sin mostrar imágenes incorrectas.
$guideProfessionIcons = [
    'alquimia' => 'IMG_3899.webp',
    'herreria' => 'IMG_3900.webp',
    'inscripcion' => 'IMG_3901.webp',
    'ingenieria' => 'IMG_3902.webp',
    'herboristeria' => 'IMG_3903.webp',
    'mineria' => 'IMG_3904.webp',
    'sastreria' => 'IMG_3906.webp',
    'joyeria' => 'IMG_3905.webp',
    'primeros_auxilios' => 'IMG_3908.webp',
    'peleteria' => 'IMG_3911.jpeg',
    'desuello' => 'IMG_3912.jpeg',
    'cocina' => 'IMG_3907.webp',
    'pesca' => 'IMG_3909.webp',
];
?>
<section class="page-heading"><div class="eyebrow">CENTRO DE GUÍAS · WOTLK 3.3.5a</div><h1>Guías de Azeroth</h1><p>Accede rápidamente a macros, profesiones, campos de batalla y herramientas de progresión. Todo el contenido organizado en un solo lugar.</p></section>
<nav class="guides-quick-nav" aria-label="Categorías principales de guías">
  <a class="guides-quick-link" href="#macros"><span aria-hidden="true">⌘</span><strong>Macros</strong><small>Comandos y configuraciones</small></a>
  <a class="guides-quick-link" href="#profesiones"><span aria-hidden="true">⚒</span><strong>Profesiones</strong><small>Guías de nivel 1–450</small></a>
  <a class="guides-quick-link" href="#campos-batalla"><span aria-hidden="true">⚔</span><strong>Campos de batalla</strong><small>Mapas y estrategias PvP</small></a>
  <a class="guides-quick-link" href="/calculador-xp"><span aria-hidden="true">✦</span><strong>Calculador de XP</strong><small>Experiencia necesaria hasta nivel 80</small></a>
  <a class="guides-quick-link" href="/zonas-por-nivel"><span aria-hidden="true">⌖</span><strong>Zonas por nivel</strong><small>Dónde subir con Alianza y Horda</small></a>
  <a class="guides-quick-link" href="/barcos-zepelines-portales"><span aria-hidden="true">✈</span><strong>Barcos, zepelines y portales</strong><small>Rutas de transporte y conexiones</small></a>
</nav>
<nav class="guide-nav" aria-label="Profesiones">
<?php foreach ($guides as $guide): ?>
  <?php $guideIconFile = $guideProfessionIcons[$guide['slug'] ?? ''] ?? null; ?>
  <a href="#<?= Http::escape($guide['slug']) ?>">
    <?php if ($guideIconFile !== null): ?>
      <img class="guide-icon-image guide-nav-icon" src="/assets/img/profesiones/<?= Http::escape($guideIconFile) ?>" alt="" width="24" height="24" loading="lazy" decoding="async">
    <?php else: ?>
      <span class="guide-icon guide-nav-fallback" aria-hidden="true"><?= Http::escape($guide['icono'] ?? '✦') ?></span>
    <?php endif; ?>
    <span><?= Http::escape($guide['nombre']) ?></span>
  </a>
<?php endforeach; ?>
</nav>
<nav class="guide-nav" aria-label="Secciones de guías"><a href="#macros">⌘ <span>Biblioteca de macros WotLK</span></a></nav>
<div class="guide-sections" id="profesiones">
<?php foreach ($guides as $guide): ?>
<?php $guideIconFile = $guideProfessionIcons[$guide['slug'] ?? ''] ?? null; ?>
<section class="panel guide-panel" id="<?= Http::escape($guide['slug']) ?>" style="--guide-accent:<?= Http::escape($guide['color'] ?? '#c9a64a') ?>">
  <header class="guide-title">
    <?php if ($guideIconFile !== null): ?>
      <img class="guide-icon-image guide-title-icon" src="/assets/img/profesiones/<?= Http::escape($guideIconFile) ?>" alt="" width="56" height="56" loading="lazy" decoding="async">
    <?php else: ?>
      <span class="guide-icon"><?= Http::escape($guide['icono'] ?? '✦') ?></span>
    <?php endif; ?>
    <div><div class="eyebrow">PROFESIÓN</div><h2><?= Http::escape($guide['nombre']) ?></h2><p>Progresión completa · 1–450</p></div>
  </header>
  <div class="guide-levels">
  <?php foreach (($guide['niveles'] ?? []) as $level): ?>
    <article class="guide-level"><div class="guide-range"><?= Http::escape($level['rango'] ?? '') ?></div><div><h3>Zona recomendada</h3><p><?= Http::escape($level['zonas'] ?? '') ?></p><h3>Consejo</h3><p><?= Http::escape($level['consejo'] ?? '') ?></p></div></article>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/battlegrounds.php'; ?>

<?php
$macroCategoryLabels = [
    'general' => 'General',
    'pve' => 'JcE',
    'pvp' => 'JcJ',
];
?>
<section class="guides-macros" id="macros" data-macro-library>
  <header class="guides-macros-heading">
    <div>
      <div class="eyebrow">BIBLIOTECA · WOTLK 3.3.5a</div>
      <h2>Macros para todas las clases</h2>
      <p>Biblioteca completa de macros universales y específicas de cada clase. Busca por nombre, función o comando; filtra por clase y categoría, abre la explicación y copia el código para pegarlo en el juego.</p>
    </div>
    <span class="macro-tag"><?= count($macros ?? []) ?> MACROS</span>
  </header>

  <div class="macro-toolbar">
    <label class="form" style="gap:5px">
      <span class="muted" style="font-size:11px;font-weight:700">Buscar macro</span>
      <input class="macro-search" type="search" data-macro-search placeholder="Nombre, comando o descripción..." autocomplete="off">
    </label>
    <div class="macro-filters" aria-label="Filtrar por tipo">
      <button class="macro-filter" type="button" data-macro-filter="all" aria-pressed="true">Todas</button>
      <button class="macro-filter" type="button" data-macro-filter="general" aria-pressed="false">General</button>
      <button class="macro-filter" type="button" data-macro-filter="pve" aria-pressed="false">JcE</button>
      <button class="macro-filter" type="button" data-macro-filter="pvp" aria-pressed="false">JcJ</button>
    </div>
  </div>
  <div class="macro-filters macro-class-filters" aria-label="Filtrar por clase">
    <button class="macro-filter" type="button" data-macro-class-filter="all" aria-pressed="true">Todas las clases</button>
    <button class="macro-filter" type="button" data-macro-class-filter="warrior" aria-pressed="false">Guerrero</button>
    <button class="macro-filter" type="button" data-macro-class-filter="paladin" aria-pressed="false">Paladín</button>
    <button class="macro-filter" type="button" data-macro-class-filter="hunter" aria-pressed="false">Cazador</button>
    <button class="macro-filter" type="button" data-macro-class-filter="rogue" aria-pressed="false">Pícaro</button>
    <button class="macro-filter" type="button" data-macro-class-filter="priest" aria-pressed="false">Sacerdote</button>
    <button class="macro-filter" type="button" data-macro-class-filter="deathknight" aria-pressed="false">Caballero de la Muerte</button>
    <button class="macro-filter" type="button" data-macro-class-filter="shaman" aria-pressed="false">Chamán</button>
    <button class="macro-filter" type="button" data-macro-class-filter="mage" aria-pressed="false">Mago</button>
    <button class="macro-filter" type="button" data-macro-class-filter="warlock" aria-pressed="false">Brujo</button>
    <button class="macro-filter" type="button" data-macro-class-filter="druid" aria-pressed="false">Druida</button>
  </div>
  <p class="macro-count" data-macro-count><?= count($macros ?? []) ?> macros disponibles</p>
  <div class="macro-grid">
    <?php foreach (($macros ?? []) as $macro): ?>
      <?php
        $category = (string) ($macro['category'] ?? 'general');
        $categoryLabel = $macroCategoryLabels[$category] ?? 'General';
        $searchText = implode(' ', [
            $macro['name'] ?? '',
            $macro['summary'] ?? '',
            $macro['code'] ?? '',
            implode(' ', $macro['tags'] ?? []),
            $macro['how'] ?? '',
        ]);
      ?>
      <article class="macro-card"
        data-macro-card
        data-class="<?= Http::escape($macro['class'] ?? 'all') ?>"
        data-category="<?= Http::escape($category) ?>"
        data-search="<?= Http::escape(function_exists('mb_strtolower') ? mb_strtolower($searchText, 'UTF-8') : strtolower($searchText)) ?>">
        <div class="macro-card-head">
          <div><h3><?= Http::escape($macro['name'] ?? '') ?></h3><p><?= Http::escape($macro['summary'] ?? '') ?></p></div>
          <span class="macro-tag"><?= Http::escape($categoryLabel) ?></span>
          <?php if (!empty($macro['className'])): ?><span class="macro-tag"><?= Http::escape($macro['className']) ?></span><?php endif; ?>
        </div>
        <?php if (!empty($macro['tags']) && is_array($macro['tags'])): ?>
          <div class="macro-tags">
            <?php foreach ($macro['tags'] as $tag): ?><span class="tag"><?= Http::escape($tag) ?></span><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="macro-code-wrap">
          <pre class="macro-code"><code><?= Http::escape($macro['code'] ?? '') ?></code></pre>
          <div class="macro-actions">
            <button class="macro-copy" type="button" data-copy-macro="<?= Http::escape($macro['code'] ?? '') ?>">Copiar macro</button>
          </div>
          <p class="macro-copy-status" aria-live="polite"></p>
        </div>
        <details class="macro-details">
          <summary>Descripción, uso y requisitos</summary>
          <div class="macro-detail-body">
            <div><h4>Qué hace</h4><p><?= Http::escape($macro['summary'] ?? '') ?></p></div>
            <div><h4>Cómo se usa</h4><p><?= Http::escape($macro['how'] ?? '') ?></p></div>
            <div><h4>Requisitos</h4><p><?= Http::escape($macro['requirements'] ?? '') ?></p></div>
            <?php if (!empty($macro['limitations'])): ?><div><h4>Limitaciones</h4><p><?= Http::escape($macro['limitations']) ?></p></div><?php endif; ?>
          </div>
        </details>
      </article>
    <?php endforeach; ?>
    <div class="macro-empty" data-macro-empty hidden>No hay macros que coincidan con la búsqueda.</div>
  </div>
  <p class="muted" style="font-size:11px;margin-top:14px">Los nombres entre signos angulares son marcadores: reemplázalos por el nombre exacto de tus objetos o monturas antes de copiar. Comprueba siempre cada macro en tu cliente 3.3.5a.</p>
</section>


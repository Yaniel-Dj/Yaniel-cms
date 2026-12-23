<?php use Yaniel\Core\Http; ?>
<section class="page-heading">
  <div class="eyebrow">CENTRO DE GUÍAS · WOTLK 3.3.5a</div>
  <h1>Macros para todas las clases</h1>
  <p>Busca macros por nombre, función o comando. Filtra por clase y categoría, consulta sus explicaciones y copia el código para pegarlo en el juego.</p>
  <a class="button button-small" href="/guias">← Volver a Guías</a>
</section>

<?php
$macroCategoryLabels = [
    'general' => 'General',
    'pve' => 'JcE',
    'pvp' => 'JcJ',
];
?>
<section class="guides-macros" data-macro-library>
  <header class="guides-macros-heading">
    <div>
      <div class="eyebrow">BIBLIOTECA · WOTLK 3.3.5a</div>
      <h2>Biblioteca de macros</h2>
      <p>Macros universales y específicas de cada clase, organizadas para que encuentres rápidamente el comando que necesitas.</p>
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
        $tags = is_array($macro['tags'] ?? null) ? $macro['tags'] : [];
        $searchText = implode(' ', [
            $macro['name'] ?? '',
            $macro['summary'] ?? '',
            $macro['code'] ?? '',
            implode(' ', $tags),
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
        <?php if ($tags !== []): ?>
          <div class="macro-tags">
            <?php foreach ($tags as $tag): ?><span class="tag"><?= Http::escape($tag) ?></span><?php endforeach; ?>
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

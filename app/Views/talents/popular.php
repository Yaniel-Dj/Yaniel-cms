<?php use Yaniel\Core\Http; ?>
<section class="page-heading"><div class="eyebrow">YANIEL CMS · WOTLK 3.3.5a</div><h1>Builds de talentos</h1><p>Configuraciones publicadas por el equipo del reino. Explora cada build por clase y modalidad.</p><a class="button" href="/calculador-talentos">← Volver al calculador</a></section>
<?php if (empty($builds)): ?>
<section class="panel talent-build-empty"><div class="talent-build-empty-icon" aria-hidden="true">✦</div><h2>Todavía no hay builds publicadas</h2><p>Cuando un GM publique configuraciones, aparecerán aquí organizadas por clase, especialización y modalidad.</p></section>
<?php else: ?>
<section class="talent-build-browser">
  <div class="talent-build-filters">
    <label>Clase<select id="build-filter-class"><option value="">Todas las clases</option><?php foreach($classes as $key=>$label): ?><option value="<?= Http::escape($key) ?>"><?= Http::escape($label) ?></option><?php endforeach; ?></select></label>
    <label>Modalidad<select id="build-filter-category"><option value="">Todas</option><?php foreach($categories as $key=>$label): ?><option value="<?= Http::escape($key) ?>"><?= Http::escape($label) ?></option><?php endforeach; ?></select></label>
    <label>Buscar<input id="build-filter-search" type="search" placeholder="Nombre, especialización o función"></label>
  </div>
  <div class="talent-build-grid" id="talent-build-grid">
  <?php foreach($builds as $build): ?>
    <article class="panel talent-build-card" data-class="<?= Http::escape($build['class']) ?>" data-category="<?= Http::escape($build['category']) ?>" data-search="<?= Http::escape(mb_strtolower($build['title'].' '.$build['specialization'].' '.$build['role'].' '.$build['summary'])) ?>">
      <div class="talent-build-card-head"><span class="talent-build-class"><?= Http::escape($build['class_label']) ?></span><span class="talent-build-category"><?= Http::escape($categories[$build['category']] ?? $build['category']) ?></span></div>
      <h2><?= Http::escape($build['title']) ?></h2><p class="talent-build-spec"><?= Http::escape($build['specialization']) ?><?= $build['role'] !== '' ? ' · '.Http::escape($build['role']) : '' ?></p>
      <p><?= Http::escape($build['summary']) ?></p><div class="talent-build-meta"><?= array_sum($build['ranks']) ?> puntos asignados</div>
      <a class="button button-gold" href="/talentos-populares/build?id=<?= rawurlencode($build['id']) ?>">Ver build completa</a>
    </article>
  <?php endforeach; ?>
  </div><p id="talent-build-no-results" class="empty" hidden>No hay builds que coincidan con esos filtros.</p>
</section>
<script src="/assets/js/talent-builds.js" defer></script>
<?php endif; ?>

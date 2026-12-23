<?php use Yaniel\Core\Http; ?>
<section class="page-heading">
  <div class="eyebrow">CENTRO DE GUÍAS · WOTLK 3.3.5a</div>
  <h1>Campos de batalla</h1>
  <p>Consulta los mapas, requisitos, objetivos, accesos, estrategias y recompensas de los campos de batalla de Wrath of the Lich King.</p>
  <a class="button button-small" href="/guias">← Volver a Guías</a>
</section>

<section class="battleground-library" id="campos-batalla" data-battleground-library>
  <header class="battleground-heading">
    <div><div class="eyebrow">JcJ · WOTLK 3.3.5a</div><h2>Selecciona un campo de batalla</h2>
    <p>Explora los seis campos de batalla: requisitos, objetivos, accesos, mapas, puntos de interés, estrategias y recompensas.</p></div>
    <span class="battleground-total"><?= count($battlegrounds ?? []) ?> CAMPOS</span>
  </header>
  <div class="battleground-grid" role="list" aria-label="Selecciona un campo de batalla">
  <?php foreach (($battlegrounds ?? []) as $index => $bg): ?>
    <?php $detailFile = (string)($bg['existing_detail'] ?? ''); $detailExists = $detailFile !== '' && is_file(dirname(__DIR__, 3) . '/assets/img/guias/pvp/' . $detailFile); ?>
    <a class="battleground-card-link<?= $index === 0 ? ' is-selected' : '' ?>" href="#campo-<?= Http::escape($bg['slug']) ?>" data-battleground-select="<?= Http::escape($bg['slug']) ?>" aria-controls="campo-<?= Http::escape($bg['slug']) ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>" role="listitem">
      <article class="battleground-card">
        <div class="battleground-card-art">
          <?php if ($detailExists): ?><img src="/assets/img/guias/pvp/<?= Http::escape($detailFile) ?>" alt="Imagen de <?= Http::escape($bg['name']) ?>" loading="lazy"><?php else: ?><span>CAMPO DE BATALLA</span><?php endif; ?>
        </div>
        <div class="battleground-card-body"><h3><?= Http::escape($bg['name']) ?></h3><p><?= Http::escape($bg['level']) ?> · <?= Http::escape($bg['teams']) ?></p><span>Consultar guía y mapa <b aria-hidden="true">→</b></span></div>
      </article>
    </a>
  <?php endforeach; ?>
  </div>

  <div class="battleground-details" aria-live="polite">
  <?php foreach (($battlegrounds ?? []) as $index => $bg): ?>
    <?php $mapFile = (string)($bg['existing_map'] ?? ''); $mapExists = $mapFile !== '' && is_file(dirname(__DIR__, 3) . '/assets/img/guias/pvp/' . $mapFile); ?>
    <article class="battleground-detail" id="campo-<?= Http::escape($bg['slug']) ?>" data-battleground-panel="<?= Http::escape($bg['slug']) ?>"<?= $index === 0 ? '' : ' hidden' ?>>
      <header class="battleground-detail-heading">
        <div><div class="eyebrow">GUÍA JcJ · WOTLK 3.3.5a</div><h3><?= Http::escape($bg['name']) ?></h3><p><?= Http::escape($bg['factions']) ?></p></div>
        <a class="battleground-back" href="#campos-batalla" data-battleground-back>Volver a los campos ↑</a>
      </header>
      <div class="battleground-facts">
        <div><span>Nivel</span><strong><?= Http::escape($bg['level']) ?></strong></div>
        <div><span>Jugadores</span><strong><?= Http::escape($bg['teams']) ?></strong></div>
        <div><span>Ubicación</span><strong><?= Http::escape($bg['location']) ?></strong></div>
        <div class="battleground-victory"><span>Condición de victoria</span><strong><?= Http::escape($bg['win']) ?></strong></div>
      </div>

      <section class="battleground-overview"><h4>Resumen</h4><p><?= Http::escape($bg['overview']) ?></p><h4>Objetivo principal</h4><p><?= Http::escape($bg['objective']) ?></p></section>
      <section><h4>Cómo llegar</h4><p><?= Http::escape($bg['how_to_get']) ?></p></section>

      <section class="battleground-map-section">
        <h4>Mapa y puntos de interés</h4>
        <p>Consulta el mapa del campo de batalla y localiza sus bases, objetivos y zonas estratégicas.</p>
        <?php if ($mapExists): ?><figure class="battleground-map"><a href="/assets/img/guias/pvp/<?= Http::escape($mapFile) ?>" target="_blank" rel="noopener"><img src="/assets/img/guias/pvp/<?= Http::escape($mapFile) ?>" alt="Mapa de <?= Http::escape($bg['name']) ?>" loading="lazy"></a><figcaption>Mapa de <?= Http::escape($bg['name']) ?> · Toca la imagen para ampliarla</figcaption></figure><?php else: ?><p class="battleground-image-pending">El mapa todavía no está disponible.</p><?php endif; ?>
        <?php $detailFile = (string)($bg['existing_detail'] ?? ''); if ($detailFile !== '' && is_file(dirname(__DIR__, 3) . '/assets/img/guias/pvp/' . $detailFile)): ?><figure class="battleground-zone-image"><img src="/assets/img/guias/pvp/<?= Http::escape($detailFile) ?>" alt="Imagen de referencia de <?= Http::escape($bg['name']) ?>" loading="lazy"><figcaption>Imagen de referencia de la zona</figcaption></figure><?php endif; ?>
        <ul class="battleground-point-list"><?php foreach (($bg['map_points'] ?? $bg['points']) as $point): ?><li><?= Http::escape($point) ?></li><?php endforeach; ?></ul>
      </section>

      <div class="battleground-columns">
        <section><h4>Reglas y mecánicas</h4><ul><?php foreach ($bg['rules'] as $rule): ?><li><?= Http::escape($rule) ?></li><?php endforeach; ?></ul></section>
        <section><h4>Estrategia y consejos</h4><ul><?php foreach ($bg['strategy'] as $tip): ?><li><?= Http::escape($tip) ?></li><?php endforeach; ?></ul></section>
      </div>
      <section class="battleground-rewards"><h4>Recompensas</h4><p><?= Http::escape($bg['rewards']) ?></p></section>
      <section class="battleground-faq"><h4>Preguntas frecuentes</h4><?php foreach (($bg['faq'] ?? []) as $faq): ?><details><summary><?= Http::escape($faq['q']) ?></summary><p><?= Http::escape($faq['a']) ?></p></details><?php endforeach; ?></section>
      <a class="battleground-back battleground-bottom-back" href="#campos-batalla" data-battleground-back>Elegir otro campo de batalla ↑</a>
    </article>
  <?php endforeach; ?>
  </div>
</section>

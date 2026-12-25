<?php
declare(strict_types=1);

$talentClasses = [["Deathknight","deathknight","Caballero de la Muerte"],["Druid","druid","Druida"],["Hunter","hunter","Cazador"],["Mage","mage","Mago"],["Paladin","paladin","Paladín"],["Priest","priest","Sacerdote"],["Rogue","rogue","Pícaro"],["Shaman","shaman","Chamán"],["Warlock","warlock","Brujo"],["Warrior","warrior","Guerrero"]];
?>
<section class="talent-calculator" id="yaniel-talent-calculator" data-data-url="<?= \Yaniel\Core\Http::escape($talentDataUrl ?? '/assets/data/wotlk-talent-data.json') ?>" data-glyph-data-url="<?= \Yaniel\Core\Http::escape($glyphDataUrl ?? '/assets/data/wotlk-glyph-data-335a-es.json') ?>" data-glyph-class-icons-url="<?= \Yaniel\Core\Http::escape($glyphClassIconsUrl ?? '/assets/data/wotlk-glyph-class-icons.json') ?>" data-character-data-url="<?= \Yaniel\Core\Http::escape($characterDataUrl ?? '/assets/data/wotlk-character-data-335a.json') ?>">
  <header class="talent-hero">
    <div>
      <span class="talent-eyebrow">YANIEL CMS · WRATH OF THE LICH KING</span>
      <h1>Calculador de talentos</h1>
      <p>Planifica tu build para World of Warcraft 3.3.5a.</p>
    </div>
    <div class="talent-level-control"><a class="button" href="/talentos-populares">Builds publicadas</a>
      <label for="talent-level">Nivel del personaje</label>
      <input id="talent-level" type="number" min="10" max="80" step="1" value="80" inputmode="numeric">
    </div>
  </header>

  <div class="talent-class-picker" id="talent-class-picker" aria-label="Seleccionar clase">
    <?php foreach ($talentClasses as [$classKey, $classSlug, $classLabel]): ?>
      <button type="button" class="talent-class<?= $classKey === 'Warrior' ? ' active' : '' ?>" data-class="<?= \Yaniel\Core\Http::escape($classKey) ?>" aria-pressed="<?= $classKey === 'Warrior' ? 'true' : 'false' ?>">
        <span class="talent-class-media">
          <span class="talent-class-placeholder" aria-hidden="true"><?= \Yaniel\Core\Http::escape(substr($classLabel, 0, 1)) ?></span>
          <img data-fallback-image loading="lazy" src="/assets/img/calculador-talentos/class-images/<?= \Yaniel\Core\Http::escape($classSlug) ?>.png" alt="">
        </span>
        <span class="talent-class-name"><?= \Yaniel\Core\Http::escape($classLabel) ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <section class="talent-character-panel" aria-label="Raza y atributos del personaje">
    <section class="talent-race-panel" aria-labelledby="talent-race-title">
      <header class="talent-character-panel-head">
        <div>
          <span class="talent-benefits-eyebrow">PERSONAJE · WOTLK 3.3.5a</span>
          <h2 id="talent-race-title">Raza y facultades raciales</h2>
        </div>
        <span class="talent-race-faction" id="talent-race-faction">Alianza</span>
      </header>
      <label class="talent-race-label" for="talent-race">Selecciona la raza</label>
      <select id="talent-race" class="talent-race-select" aria-describedby="talent-race-help"></select>
      <p class="talent-character-help" id="talent-race-help">Solo aparecen las razas que pueden elegir esta clase en Wrath of the Lich King.</p>
      <div class="talent-racials-list" id="talent-racials-list" aria-live="polite"></div>
    </section>

    <section class="talent-attributes-panel" aria-labelledby="talent-attributes-title">
      <header class="talent-character-panel-head">
        <div>
          <span class="talent-benefits-eyebrow">ATRIBUTOS BASE</span>
          <h2 id="talent-attributes-title">Estadísticas del personaje</h2>
          <p id="talent-attributes-level">Nivel 80 · Guerrero · Humano</p>
        </div>
        <span class="talent-attributes-version">3.3.5a</span>
      </header>
      <div class="talent-attributes-grid" id="talent-attributes-grid"></div>
      <p class="talent-attributes-note" id="talent-attributes-note">Valores base sin equipo. Incluyen modificadores raciales; las bonificaciones de talentos se describen en el resumen de configuración.</p>
    </section>
  </section>

  <div class="talent-spec-controls" aria-label="Especializaciones de talentos">
    <div class="talent-spec-tabs" role="group" aria-label="Seleccionar especialización">
      <button type="button" class="talent-btn talent-spec-button active" id="talent-spec-primary" data-spec="0" aria-pressed="true">Especialización principal</button>
      <button type="button" class="talent-btn talent-spec-button" id="talent-spec-secondary" data-spec="1" aria-pressed="false">Especialización secundaria</button>
    </div>
    <button type="button" class="talent-btn talent-lock-button" id="talent-build-lock" aria-pressed="false">Bloquear build</button>
  </div>
  <div class="talent-toolbar">
    <div class="talent-points">
      <div class="talent-points-total"><strong id="talent-spent">0</strong><span> / <b id="talent-available">71</b> puntos utilizados</span></div>
      <div class="talent-points-progress">
        <div class="talent-points-track" id="talent-points-progress" role="progressbar" aria-label="Progreso de puntos de talento" aria-valuemin="0" aria-valuemax="71" aria-valuenow="0">
          <span id="talent-points-progress-fill"></span>
        </div>
        <small id="talent-points-progress-text">0 de 71 puntos asignados · 71 disponibles</small>
      </div>
    </div>
    <div class="talent-actions">
      <button type="button" class="talent-btn" id="talent-reset-tree">Reiniciar árbol</button>
      <button type="button" class="talent-btn" id="talent-reset-all">Reiniciar todo</button>
      <button type="button" class="talent-btn talent-btn-primary" id="talent-share">Copiar build</button>
    </div>
  </div>

  <div class="talent-status" id="talent-status" role="status" aria-live="polite">Cargando calculador de talentos…</div>
  <div class="talent-trees" id="talent-trees"></div>
  <section class="talent-glyphs" id="talent-glyphs" aria-labelledby="talent-glyphs-title">
    <header class="talent-glyphs-head"><div><span class="talent-benefits-eyebrow">GLIFOS · WOTLK 3.3.5a</span>
      <h2 id="talent-glyphs-title">Glifos de <span id="talent-glyphs-class">Guerrero</span></h2><div class="talent-glyph-class-icons" id="talent-glyph-class-icons" aria-hidden="true" hidden></div>
      <p>Selecciona hasta tres glifos sublimes y tres menores. Las ranuras se desbloquean según el nivel.</p></div>
      <span class="talent-glyphs-count" id="talent-glyphs-count">0 / 6</span></header>
    <div class="talent-glyph-group"><h3>Glifos sublimes <small>15 · 30 · 80</small></h3><div class="talent-glyph-slots" id="talent-glyph-major"></div></div>
    <div class="talent-glyph-group"><h3>Glifos menores <small>15 · 50 · 70</small></h3><div class="talent-glyph-slots" id="talent-glyph-minor"></div></div>
    <p class="talent-glyph-note" id="talent-glyph-note" role="status" aria-live="polite">Cargando catálogo de glifos…</p>
  </section>
  <div class="talent-glyph-picker" id="talent-glyph-picker" hidden>
    <div class="talent-glyph-picker-backdrop" data-glyph-close></div>
    <section class="talent-glyph-picker-dialog" role="dialog" aria-modal="true" aria-labelledby="talent-glyph-picker-title">
      <header><div><span class="talent-benefits-eyebrow">CATÁLOGO 3.3.5a</span><h2 id="talent-glyph-picker-title">Seleccionar glifo</h2></div>
        <button type="button" class="talent-glyph-close" data-glyph-close aria-label="Cerrar">×</button></header>
      <label class="talent-glyph-search-label" for="talent-glyph-search">Buscar glifo</label>
      <input id="talent-glyph-search" type="search" placeholder="Escribe el nombre del glifo…">
      <div class="talent-glyph-options" id="talent-glyph-options"></div>
    </section>
  </div>

  <section class="talent-benefits" id="talent-benefits" aria-labelledby="talent-benefits-title" aria-live="polite">
    <header class="talent-benefits-head">
      <div>
        <span class="talent-benefits-eyebrow">RESUMEN DE TU CONFIGURACIÓN</span>
        <h2 id="talent-benefits-title">Qué gana tu personaje</h2>
        <p>Consulta las habilidades, mejoras y bonificaciones de cada talento según el rango que has elegido.</p>
      </div>
      <strong class="talent-benefits-count" id="talent-benefits-count">0 talentos · 0 puntos</strong>
    </header>
    <div class="talent-benefits-content" id="talent-benefits-content">
      <p class="talent-benefits-empty">Todavía no has asignado puntos. Al elegir talentos, aquí aparecerán sus beneficios.</p>
    </div>
  </section>
  <div class="talent-tooltip" id="talent-tooltip" role="tooltip" hidden></div>
  <p class="talent-footnote">Calculador independiente de Yaniel CMS. Los iconos se cargan desde los recursos locales de esta instalación.</p>
</section>

<?php use Yaniel\\Core\\Http; ?>
<section class="page-heading zones-heading">
  <div class="eyebrow">CENTRO DE GUÍAS · WOTLK 3.3.5a</div>
  <h1>Dónde subir de nivel</h1>
  <p>Consulta las zonas recomendadas para cada nivel y descubre dónde continuar tu aventura, tanto con la Alianza como con la Horda.</p>
</section>

<section class="zones-tool panel" data-zones-tool>
  <header class="zones-tool-heading">
    <div><div class="eyebrow">GUÍA DE PROGRESIÓN</div><h2>Zonas por nivel</h2><p><?= count($zones) ?> zonas de Azeroth, Terrallende y Rasganorte.</p></div>
    <span class="zones-version">WOTLK 3.3.5a</span>
  </header>

  <div class="zones-controls">
    <label class="zones-search"><span>Buscar zona</span><input type="search" data-zone-search placeholder="Escribe el nombre de una zona..." autocomplete="off"></label>
    <label class="zones-level"><span>Filtrar por nivel</span><input type="number" min="1" max="80" step="1" data-zone-level placeholder="Ej. 35" inputmode="numeric"></label>
    <label class="zones-faction"><span>Facción</span><select data-zone-faction><option value="all">Alianza y Horda</option><option value="alliance">Alianza</option><option value="horde">Horda</option></select></label>
    <button class="zones-reset" type="button" data-zone-reset>Limpiar filtros</button>
  </div>

  <p class="zones-count" data-zone-count aria-live="polite"><?= count($zones) ?> zonas disponibles</p>
  <div class="zones-table-wrap">
    <table class="zones-table">
      <thead><tr><th>Zona</th><th data-faction-column="alliance">Alianza</th><th data-faction-column="horde">Horda</th></tr></thead>
      <tbody>
      <?php foreach ($zones as $zone): ?>
        <tr data-zone-row data-zone-name="<?= Http::escape(mb_strtolower($zone['zona'], 'UTF-8')) ?>" data-alliance="<?= Http::escape($zone['alianza']) ?>" data-horde="<?= Http::escape($zone['horda']) ?>">
          <th scope="row"><?= Http::escape($zone['zona']) ?></th>
          <td data-faction-cell="alliance"><span class="zone-range<?= $zone['alianza'] === '—' ? ' is-unavailable' : '' ?>"><?= Http::escape($zone['alianza']) ?></span></td>
          <td data-faction-cell="horde"><span class="zone-range<?= $zone['horda'] === '—' ? ' is-unavailable' : '' ?>"><?= Http::escape($zone['horda']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="zones-empty" data-zone-empty hidden>No hay zonas que coincidan con esos filtros.</div>
  </div>
  <p class="zones-note">Los rangos indican niveles recomendados, no requisitos obligatorios. Algunas zonas tienen rangos compartidos por ambas facciones. La guía conserva los rangos facilitados para esta versión.</p>
</section>
<nav class="zones-back-nav"><a href="/guias">← Volver a Guías</a></nav>

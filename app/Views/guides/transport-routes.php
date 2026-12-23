<?php use Yaniel\Core\Http; ?>
<section class="page-heading transport-heading">
  <div class="eyebrow">CENTRO DE GUÍAS · WOTLK 3.3.5a</div>
  <h1>Barcos, zepelines y portales</h1>
  <p>Encuentra las conexiones de transporte entre ciudades, continentes y regiones de Azeroth, Terrallende y Rasganorte.</p>
</section>

<section class="transport-tool panel" data-transport-tool>
  <header class="transport-tool-heading">
    <div><div class="eyebrow">GUÍA DE VIAJES</div><h2>Rutas de transporte</h2><p><?= count($routes) ?> conexiones de transporte recopiladas.</p></div>
    <span class="transport-version">WOTLK 3.3.5a</span>
  </header>

  <div class="transport-controls">
    <label class="transport-search"><span>Buscar ruta o destino</span><input type="search" data-transport-search placeholder="Ej. Orgrimmar, Auberdine, Menethil..." autocomplete="off"></label>
    <label><span>Tipo de transporte</span><select data-transport-type><option value="all">Todos los tipos</option><option value="Barco">Barcos</option><option value="Zepelín">Zepelines</option><option value="Portal">Portales</option><option value="Tranvía">Tranvía</option></select></label>
    <label><span>Facción</span><select data-transport-faction><option value="all">Todas las facciones</option><option value="Alianza">Alianza</option><option value="Horda">Horda</option><option value="Neutral">Neutral</option></select></label>
    <button class="transport-reset" type="button" data-transport-reset>Limpiar filtros</button>
  </div>

  <div class="transport-summary" aria-label="Resumen de rutas">
    <span><strong><?= count(array_filter($routes, static fn(array $r): bool => $r['tipo'] === 'Barco')) ?></strong> Barcos</span>
    <span><strong><?= count(array_filter($routes, static fn(array $r): bool => $r['tipo'] === 'Zepelín')) ?></strong> Zepelines</span>
    <span><strong><?= count(array_filter($routes, static fn(array $r): bool => $r['tipo'] === 'Portal')) ?></strong> Portales</span>
    <span><strong><?= count(array_filter($routes, static fn(array $r): bool => $r['tipo'] === 'Tranvía')) ?></strong> Tranvía</span>
  </div>

  <p class="transport-count" data-transport-count aria-live="polite"><?= count($routes) ?> rutas disponibles</p>
  <div class="transport-table-wrap">
    <table class="transport-table">
      <thead><tr><th>Tipo</th><th>Ruta</th><th>Facción</th></tr></thead>
      <tbody>
      <?php foreach ($routes as $route): ?>
        <tr data-transport-row data-transport-search-text="<?= Http::escape(function_exists('mb_strtolower') ? mb_strtolower($route['tipo'].' '.$route['ruta'].' '.$route['faccion'], 'UTF-8') : strtolower($route['tipo'].' '.$route['ruta'].' '.$route['faccion'])) ?>" data-transport-type-value="<?= Http::escape($route['tipo']) ?>" data-transport-faction-value="<?= Http::escape($route['faccion']) ?>">
          <td><span class="transport-type transport-type-<?= Http::escape(strtolower($route['tipo'])) ?>"><?= Http::escape($route['tipo']) ?></span></td>
          <td class="transport-route"><?= Http::escape($route['ruta']) ?></td>
          <td><span class="transport-faction transport-faction-<?= Http::escape(strtolower($route['faccion'])) ?>"><?= Http::escape($route['faccion']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="transport-empty" data-transport-empty hidden>No hay rutas que coincidan con esos filtros.</div>
  </div>
  <p class="transport-note">La tabla muestra las rutas y conexiones incluidas en esta guía para WotLK 3.3.5a. La disponibilidad concreta puede depender de la ubicación, los requisitos de acceso y la configuración del servidor.</p>
</section>
<nav class="transport-back-nav"><a href="/guias">← Volver a Guías</a></nav>

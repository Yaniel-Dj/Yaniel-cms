<?php
use Yaniel\Core\Http;
use Yaniel\Support\CharacterIcons;

$zones = $worldMapZones ?? [];
$players = $worldMapPlayers ?? [];
$focusedPlayer = is_array($worldMapFocusedPlayer ?? null) ? $worldMapFocusedPlayer : null;
$focusPlayerGuid = (int) ($worldMapFocusGuid ?? 0);
$total = (int) ($worldMapTotal ?? 0);
$counts = $worldMapCounts ?? [];
$factions = $worldMapFactionCounts ?? ['alliance' => 0, 'horde' => 0];
$mapAreas = $worldMapAreas ?? [];
$encodeMapJson = static function (array $value): string {
    $json = json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    return is_string($json) ? $json : '[]';
};
$playerJson = $encodeMapJson($players);
$mapAreasJson = $encodeMapJson($mapAreas);
$classNames = [
    1 => 'Guerrero', 2 => 'Paladín', 3 => 'Cazador', 4 => 'Pícaro',
    5 => 'Sacerdote', 6 => 'Caballero de la Muerte', 7 => 'Chamán',
    8 => 'Mago', 9 => 'Brujo', 11 => 'Druida',
];

$scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php');
$webRoot = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($webRoot === '.' || $webRoot === '/') $webRoot = '';
$mapDataUrl = ($webRoot !== '' ? $webRoot : '') . '/mapa/datos';

$mapAssetVersion = 1;
foreach ([
    YANIEL_ROOT . '/assets/img/world-map/markers',
    YANIEL_ROOT . '/assets/images/world-map',
    YANIEL_ROOT . '/assets/data/world-map',
] as $assetDirectory) {
    if (!is_dir($assetDirectory)) continue;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($assetDirectory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $assetFile) {
        if ($assetFile->isFile()) {
            $mapAssetVersion = max($mapAssetVersion, $assetFile->getMTime());
        }
    }
}
$mapAssetUrl = static function (string $path) use ($webRoot, $mapAssetVersion): string {
    $url = ($webRoot !== '' ? $webRoot : '') . '/' . ltrim($path, '/');
    return $url . '?v=' . $mapAssetVersion;
};
$mapImageBase = ($webRoot !== '' ? $webRoot : '') . '/assets/images/world-map/';
$mapMarkerBase = ($webRoot !== '' ? $webRoot : '') . '/assets/img/world-map/markers/';
$mapDataBase = ($webRoot !== '' ? $webRoot : '') . '/assets/data/world-map/';
?>
<section class="world-map-page" data-world-map
         data-players="<?= Http::escape($playerJson) ?>"
         data-map-areas="<?= Http::escape($mapAreasJson) ?>"
         data-image-base="<?= Http::escape($mapImageBase) ?>"
         data-marker-base="<?= Http::escape($mapMarkerBase) ?>"
         data-map-data-base="<?= Http::escape($mapDataBase) ?>"
         data-ocean-texture="<?= Http::escape($mapAssetUrl('assets/images/world-map/map-sea.webp')) ?>"
         data-asset-version="<?= (int) $mapAssetVersion ?>"
         data-refresh-url="<?= Http::escape($mapDataUrl) ?>"
         data-focus-player-guid="<?= $focusPlayerGuid ?>"
         data-refresh-seconds="<?= $focusedPlayer ? '0' : '10' ?>">
  <header class="page-heading world-map-heading">
    <div class="eyebrow">ATLAS DEL REINO · WRATH OF THE LICH KING</div>
    <div class="world-map-title-row">
      <div>
        <h1><?= $focusedPlayer ? 'Ubicación de ' . Http::escape((string)$focusedPlayer['name']) : 'Mapa del reino' ?></h1>
        <p><?= $focusedPlayer ? ((($focusedPlayer['source'] ?? '') === 'character') ? 'Vista privada de la última posición guardada del personaje.' : 'No se encontró el registro del personaje; se muestra la posición capturada cuando abrió la consulta.') : 'Localiza a los personajes conectados sobre los mapas originales de AzerothCore.' ?></p>
      </div>
      <?php if (!$focusedPlayer): ?>
        <button type="button" class="world-map-refresh" data-map-refresh>
          <span aria-hidden="true">↻</span> Actualizar
        </button>
      <?php endif; ?>
    </div>
    <p class="world-map-updated"><?= $focusedPlayer ? 'Consulta privada · sin actualización automática' : 'Consulta ' . Http::escape(date('d/m/Y H:i:s')) . ' · actualización automática cada 10 segundos' ?></p>
  </header>

  <?php if ($focusedPlayer): ?>
    <section class="panel world-map-focus-summary" aria-label="Ficha de ubicación del personaje">
      <div class="world-map-focus-status">
        <span>Estado del personaje</span>
        <strong class="<?= !empty($focusedPlayer['online']) ? 'is-online' : 'is-offline' ?>"><?= !empty($focusedPlayer['online']) ? 'En línea' : 'Desconectado' ?></strong>
      </div>
      <div>
        <span><?= (($focusedPlayer['source'] ?? '') === 'character') ? 'Última ubicación guardada' : 'Ubicación al abrir la consulta' ?></span>
        <strong><?= Http::escape((string)$focusedPlayer['locationName']) ?></strong>
        <small><?= Http::escape((string)$focusedPlayer['mapName']) ?> · Mapa #<?= (int)$focusedPlayer['mapId'] ?> · Zona #<?= (int)$focusedPlayer['zoneId'] ?></small>
      </div>
      <div>
        <span>Coordenadas X · Y · Z</span>
        <strong><?= number_format((float)$focusedPlayer['x'],2,'.','') ?> · <?= number_format((float)$focusedPlayer['y'],2,'.','') ?> · <?= number_format((float)$focusedPlayer['z'],2,'.','') ?></strong>
      </div>
      <a class="button button-small" href="/admin?tab=consultas&amp;buscar=<?= rawurlencode((string)$focusedPlayer['searchName']) ?>">Volver a consultas</a>
    </section>
  <?php endif; ?>

  <div class="world-map-stats">
      <article class="panel world-map-stat world-map-stat-total"><span><?= $focusedPlayer ? 'Personaje localizado' : 'Jugadores conectados' ?></span><strong data-map-stat-total><?= number_format($total) ?></strong></article>
      <?php foreach ([
          'Reinos del Este' => 'Azeroth',
          'Kalimdor' => 'Kalimdor',
          'Terrallende' => 'Outland',
          'Rasganorte' => 'Northrend',
      ] as $name => $short): ?>
        <article class="panel world-map-stat"><span><?= Http::escape($name) ?></span><strong data-map-stat-continent="<?= Http::escape($name) ?>"><?= number_format((int)($counts[$name] ?? 0)) ?></strong></article>
      <?php endforeach; ?>
    </div>

    <section class="panel world-map-explorer">
      <div class="world-map-toolbar">
        <label class="world-map-search">Buscar personaje o zona
          <input type="search" data-map-search placeholder="Nombre, hermandad o zona…">
        </label>
        <label>Facción
          <select data-map-faction>
            <option value="">Ambas facciones</option>
            <option value="alliance">Alianza</option>
            <option value="horde">Horda</option>
          </select>
        </label>
        <label>Clase
          <select data-map-class>
            <option value="">Todas las clases</option>
            <?php foreach ($classNames as $id => $name): ?>
              <option value="<?= $id ?>"><?= Http::escape($name) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <div class="world-map-faction-summary">
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/allianceicon.gif')) ?>" alt=""> Alianza <b data-map-faction-count="alliance"><?= (int)$factions['alliance'] ?></b></span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/hordeicon.gif')) ?>" alt=""> Horda <b data-map-faction-count="horde"><?= (int)$factions['horde'] ?></b></span>
        <span class="world-map-visible-count" data-map-visible-count><?= $total ?> visibles</span>
      </div>

      <section class="world-map-layer-panel" data-map-layer-panel aria-label="Filtros y capas del mapa">
        <div class="world-map-layer-panel-heading">
          <strong>Controles de capas</strong>
          <button type="button" data-map-panel-toggle aria-expanded="true">Ocultar filtros</button>
        </div>
        <div class="world-map-layer-panel-body" data-map-layer-panel-content>
        <div class="world-map-layer-topline">
          <div class="world-map-faction-buttons" role="group" aria-label="Filtrar por facción">
            <button type="button" class="is-active" data-map-faction-preset="all">Todos</button>
            <button type="button" data-map-faction-preset="alliance">Alianza</button>
            <button type="button" data-map-faction-preset="horde">Horda</button>
          </div>
          <label class="world-map-place-search">Buscar en el mapa
            <input type="search" data-map-place-search placeholder="Zona, transporte o punto de interés…">
          </label>
        </div>

        <div class="world-map-presets" role="group" aria-label="Filtros rápidos">
          <button type="button" data-map-preset="leveling">Personajes conectados</button>
          <button type="button" data-map-preset="travel">Transportes</button>
          <button type="button" data-map-preset="everything" class="is-active">Todo</button>
        </div>

        <div class="world-map-layer-actions">
          <strong>Capas visibles</strong>
          <div>
            <button type="button" data-map-layers-all>Mostrar todo</button>
            <button type="button" data-map-layers-none>Ocultar todo</button>
          </div>
        </div>

        <div class="world-map-layer-grid">
          <label><input type="checkbox" data-map-layer="players" checked><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/allia.gif')) ?>" alt=""> Personajes conectados <small data-map-layer-count="players"></small></label>
          <label><input type="checkbox" data-map-layer="zones" checked><span class="world-map-layer-swatch is-zone" aria-hidden="true"></span> Zonas <small data-map-layer-count="zones"></small></label>
          <label><input type="checkbox" data-map-layer="cities" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/capital.svg')) ?>" alt=""> Capitales <small data-map-layer-count="cities"></small></label>
          <label><input type="checkbox" data-map-layer="boat" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/boat.png')) ?>" alt=""> Barcos <small data-map-layer-count="boat"></small></label>
          <label><input type="checkbox" data-map-layer="zepp" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/zepp.png')) ?>" alt=""> Zepelines <small data-map-layer-count="zepp"></small></label>
          <label><input type="checkbox" data-map-layer="tram" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/tram.png')) ?>" alt=""> Tranvía <small data-map-layer-count="tram"></small></label>
          <label><input type="checkbox" data-map-layer="flight" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/flight-alliance.png')) ?>" alt=""> Maestros de vuelo (Rasganorte) <small data-map-layer-count="flight"></small></label>
        </div>
        <p class="world-map-layer-note" data-map-data-status>
          Pasa el cursor por una zona para resaltarla en amarillo y pulsa para abrir su minimapa. Solo se muestran personajes conectados, capitales y los transportes seleccionados.
        </p>
        </div>
      </section>

      <section class="world-map-map-fullscreen" data-map-fullscreen-target aria-label="Mapa interactivo del reino">
      <nav class="world-map-tabs" aria-label="Seleccionar continente">
        <button type="button" class="is-active" data-map-tab="azeroth" aria-pressed="true">Mundo</button>
        <button type="button" data-map-open-continent="kalimdor" aria-pressed="false">Kalimdor</button>
        <button type="button" data-map-open-continent="eastern-kingdoms" aria-pressed="false">Reinos del Este</button>
        <button type="button" data-map-tab="outland" aria-pressed="false">Terrallende</button>
        <button type="button" data-map-tab="northrend" aria-pressed="false">Rasganorte</button>
      </nav>

      <div class="world-map-map-toolbar">
        <span class="world-map-map-label" data-map-label>Azeroth · Reinos del Este y Kalimdor</span>
        <div class="world-map-zoom-controls">
          <button type="button" data-map-zoom-out aria-label="Alejar mapa">−</button>
          <button type="button" data-map-zoom-reset aria-label="Ajustar mapa a la ventana">100%</button>
          <button type="button" data-map-zoom-in aria-label="Acercar mapa">+</button>
          <button type="button" data-map-fullscreen aria-label="Abrir el mapa a pantalla completa">⛶ Pantalla completa</button>
        </div>
      </div>

      <nav class="world-map-breadcrumbs" data-map-breadcrumbs aria-label="Ruta del mapa" hidden></nav>
      <label class="world-map-map-zone-picker" data-map-zone-picker hidden>Ir a una zona
        <select data-map-zone-select><option value="">Selecciona una zona…</option></select>
      </label>
      <div class="world-map-viewport" data-map-viewport tabindex="0" aria-label="Mapa interactivo. Arrastra para moverte, gira la rueda o pellizca para acercar.">
        <div class="world-map-stage" data-map-stage>
          <div class="world-map-content" data-map-content>
            <img class="world-map-background" data-map-image src="<?= Http::escape($mapAssetUrl('assets/images/world-map/continents/azeroth.webp')) ?>" alt="Mapa de Azeroth" draggable="false">
            <svg class="world-map-routes" data-map-routes viewBox="0 0 1002 668" preserveAspectRatio="none" aria-hidden="true"></svg>
            <div class="world-map-hotspots" data-map-hotspots></div>
            <div class="world-map-markers" data-map-markers></div>
          </div>
        </div>
      </div>
      <div class="world-map-coordinates" aria-live="off">
        <span>Coordenadas bajo el cursor</span>
        <strong data-map-cursor-value>X: — · Y: —</strong>
      </div>

      <div class="world-map-legend">
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/allia.gif')) ?>" alt=""> Alianza</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/horde.gif')) ?>" alt=""> Horda</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/group-icon.gif')) ?>" alt=""> Grupo de jugadores</span>
        <span><span class="world-map-layer-swatch is-zone" aria-hidden="true"></span> Zonas</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/capital.svg')) ?>" alt=""> Capital</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/boat.png')) ?>" alt=""> Barco</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/zepp.png')) ?>" alt=""> Zepelín</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/tram.png')) ?>" alt=""> Tranvía</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/flight-alliance.png')) ?>" alt=""> Vuelo Alianza</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/flight-horde.png')) ?>" alt=""> Vuelo Horda</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/flight-neutral.png')) ?>" alt=""> Vuelo neutral</span>
        <span><i class="world-map-route-swatch is-boat" aria-hidden="true"></i> Ruta de barco</span>
        <span><i class="world-map-route-swatch is-zepp" aria-hidden="true"></i> Ruta de zepelín</span>
        <span><i class="world-map-route-swatch is-tram" aria-hidden="true"></i> Ruta del tranvía</span>
      </div>
      </section>
      <section class="world-map-zone-directory" data-map-zone-directory aria-labelledby="world-map-zone-directory-title">
        <div class="world-map-zone-directory-heading">
          <div>
            <span class="eyebrow">ATLAS DE ZONAS · WRATH OF THE LICH KING</span>
            <h2 id="world-map-zone-directory-title">Zonas y niveles recomendados</h2>
          </div>
          <p data-map-zone-directory-caption>Elige una región para consultar sus zonas y niveles.</p>
        </div>
        <nav class="world-map-zone-directory-tabs" data-map-zone-directory-tabs aria-label="Regiones del atlas">
          <button type="button" data-map-zone-directory-region="eastern-kingdoms">Reinos del Este</button>
          <button type="button" data-map-zone-directory-region="kalimdor">Kalimdor</button>
          <button type="button" data-map-zone-directory-region="outland">Terrallende</button>
          <button type="button" data-map-zone-directory-region="northrend">Rasganorte</button>
        </nav>
        <div class="world-map-zone-directory-grid" data-map-zone-directory-list></div>
      </section>

      <p class="world-map-map-note" data-map-note>En Mundo, pasa el cursor sobre Kalimdor o Reinos del Este y pulsa para abrir el continente. Dentro del continente, pasa el cursor sobre cualquier zona: se iluminará en amarillo; al pulsarla se abrirá su minimapa ampliado. Las capitales conservan su marcador propio. Los personajes conectados, barcos, zepelines y el tranvía se muestran en capas independientes. Usa la rueda o los botones para acercar, arrastra para moverte y haz clic derecho para volver al mapa anterior. Todos los mapas e iconos se cargan desde archivos locales del CMS, sin depender de Internet.</p>

      <aside class="world-map-selection" data-map-selection aria-live="polite">
        <span class="world-map-selection-icon">⌖</span>
        <div><strong><?= $focusedPlayer ? 'Jugador localizado' : 'Selecciona un marcador' ?></strong><p><?= $focusedPlayer ? 'El marcador indica la última posición guardada del personaje.' : 'Los personajes conectados aparecerán sobre el mapa. Pulsa un punto para ver sus datos.' ?></p></div>
      </aside>

      <?php if ($players === [] && empty($worldMapDatabaseError)): ?>
        <div class="world-map-empty"><span>⌖</span><h2>No hay jugadores conectados</h2><p>Cuando entren personajes al reino, aparecerán directamente sobre el mapa.</p></div>
      <?php endif; ?>
    </section>

    <section class="panel world-map-continent-zones" aria-labelledby="world-map-continent-zones-title">
      <div class="world-map-directory-heading">
        <div><span class="eyebrow">ATLAS DE AZEROTH</span><h2 id="world-map-continent-zones-title">Continentes</h2></div>
        <span>Distribución de zonas</span>
      </div>
      <div class="world-map-continent-zone-grid">
        <?php foreach ([
            'Kalimdor' => 24,
            'Rasganorte' => 11,
            'Reinos del Este' => 30,
            'Terrallende' => 8,
        ] as $continentName => $zoneTotal): ?>
          <article class="world-map-continent-zone-card">
            <span><?= Http::escape($continentName) ?></span>
            <strong><?= (int)$zoneTotal ?></strong>
            <small><?= (int)$zoneTotal === 1 ? 'zona' : 'zonas' ?></small>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if (!$focusedPlayer): ?>
      <?php require YANIEL_ROOT . '/app/Views/world-map/online-directory.php'; ?>
    <?php endif; ?>
</section>

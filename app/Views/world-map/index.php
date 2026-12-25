<?php
use Yaniel\Core\Http;
use Yaniel\Support\CharacterIcons;

$zones = $worldMapZones ?? [];
$players = $worldMapPlayers ?? [];
$total = (int) ($worldMapTotal ?? 0);
$counts = $worldMapCounts ?? [];
$factions = $worldMapFactionCounts ?? ['alliance' => 0, 'horde' => 0];
$flightNodes = $worldMapFlightNodes ?? [];
$flightRoutes = $worldMapFlightRoutes ?? [];
$services = $worldMapServices ?? [];
$mapPlaces = $worldMapPlaces ?? [];
$mapAreas = $worldMapAreas ?? [];
$encodeMapJson = static function (array $value): string {
    $json = json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    return is_string($json) ? $json : '[]';
};
$playerJson = $encodeMapJson($players);
$flightNodesJson = $encodeMapJson($flightNodes);
$flightRoutesJson = $encodeMapJson($flightRoutes);
$servicesJson = $encodeMapJson($services);
$mapPlacesJson = $encodeMapJson($mapPlaces);
$mapAreasJson = $encodeMapJson($mapAreas);
$classNames = [
    1 => 'Guerrero', 2 => 'Paladín', 3 => 'Cazador', 4 => 'Pícaro',
    5 => 'Sacerdote', 6 => 'Caballero de la Muerte', 7 => 'Chamán',
    8 => 'Mago', 9 => 'Brujo', 11 => 'Druida',
];

$scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php');
$webRoot = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($webRoot === '.' || $webRoot === '/') $webRoot = '';

$mapAssetVersion = 1;
foreach ([
    YANIEL_ROOT . '/assets/img/world-map/markers',
    YANIEL_ROOT . '/assets/images/world-map',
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
?>
<section class="world-map-page" data-world-map
         data-players="<?= Http::escape($playerJson) ?>"
         data-flight-nodes="<?= Http::escape($flightNodesJson) ?>"
         data-flight-routes="<?= Http::escape($flightRoutesJson) ?>"
         data-map-services="<?= Http::escape($servicesJson) ?>"
         data-map-places="<?= Http::escape($mapPlacesJson) ?>"
         data-map-areas="<?= Http::escape($mapAreasJson) ?>"
         data-image-base="<?= Http::escape($mapImageBase) ?>"
         data-marker-base="<?= Http::escape($mapMarkerBase) ?>"
         data-asset-version="<?= (int) $mapAssetVersion ?>"
         data-refresh-seconds="5">
  <header class="page-heading world-map-heading">
    <div class="eyebrow">ATLAS DEL REINO · WRATH OF THE LICH KING</div>
    <div class="world-map-title-row">
      <div>
        <h1>Mapa del reino</h1>
        <p>Localiza a los personajes conectados sobre los mapas originales de AzerothCore.</p>
      </div>
      <button type="button" class="world-map-refresh" data-map-refresh>
        <span aria-hidden="true">↻</span> Actualizar
      </button>
    </div>
    <p class="world-map-updated">Consulta <?= Http::escape(date('d/m/Y H:i:s')) ?> · actualización automática cada 5 segundos</p>
  </header>

  <?php if (!empty($worldMapDatabaseError)): ?>
    <div class="alert error">No se pudo consultar la base de datos de personajes. Comprueba la conexión local y vuelve a cargar.</div>
  <?php else: ?>
    <div class="world-map-stats">
      <article class="panel world-map-stat world-map-stat-total"><span>Jugadores conectados</span><strong><?= number_format($total) ?></strong></article>
      <?php foreach ([
          'Reinos del Este' => 'Azeroth',
          'Kalimdor' => 'Kalimdor',
          'Terrallende' => 'Outland',
          'Rasganorte' => 'Northrend',
      ] as $name => $short): ?>
        <article class="panel world-map-stat"><span><?= Http::escape($name) ?></span><strong><?= number_format((int)($counts[$name] ?? 0)) ?></strong></article>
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
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/allianceicon.gif')) ?>" alt=""> Alianza <b><?= (int)$factions['alliance'] ?></b></span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/hordeicon.gif')) ?>" alt=""> Horda <b><?= (int)$factions['horde'] ?></b></span>
        <span class="world-map-visible-count" data-map-visible-count><?= $total ?> visibles</span>
      </div>

      <section class="world-map-layer-panel" aria-label="Filtros y capas del mapa">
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
          <button type="button" data-map-preset="leveling">Subir de nivel</button>
          <button type="button" data-map-preset="travel">Vuelos y transportes</button>
          <button type="button" data-map-preset="services">Instructores y servicios</button>
          <button type="button" data-map-preset="instances">Mazmorras y bandas</button>
          <button type="button" data-map-preset="everything" class="is-active">Todo</button>
        </div>

        <div class="world-map-layer-actions">
          <strong>Capas visibles</strong>
          <div>
            <button type="button" data-map-layers-all>Mostrar todo</button>
            <button type="button" data-map-layers-none>Ocultar todo</button>
            <button type="button" data-map-fullscreen>Mapa completo</button>
          </div>
        </div>

        <div class="world-map-layer-grid">
          <label><input type="checkbox" data-map-layer="players" checked><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/allia.gif')) ?>" alt=""> Personajes conectados <small data-map-layer-count="players"></small></label>
          <label><input type="checkbox" data-map-layer="zones" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/zone.svg')) ?>" alt=""> Zonas <small data-map-layer-count="zones"></small></label>
          <label><input type="checkbox" data-map-layer="cities" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/capital.svg')) ?>" alt=""> Capitales <small data-map-layer-count="cities"></small></label>
          <label><input type="checkbox" data-map-layer="places" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/city.svg')) ?>" alt=""> Ciudades y pueblos <small data-map-layer-count="places"></small></label>
          <label><input type="checkbox" data-map-layer="flight-alliance" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/taxinode_alliance.png')) ?>" alt=""> Maestros de vuelo Alianza <small data-map-layer-count="flight-alliance"></small></label>
          <label><input type="checkbox" data-map-layer="flight-horde" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/taxinode_horde.png')) ?>" alt=""> Maestros de vuelo Horda <small data-map-layer-count="flight-horde"></small></label>
          <label><input type="checkbox" data-map-layer="flight-neutral" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/taxinode_neutral.png')) ?>" alt=""> Maestros de vuelo neutrales <small data-map-layer-count="flight-neutral"></small></label>
          <label><input type="checkbox" data-map-layer="flight-routes" checked><span class="world-map-layer-glyph is-route">〰</span> Rutas de vuelo <small data-map-layer-count="flight-routes"></small></label>
          <label><input type="checkbox" data-map-layer="class-trainer"><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/class-trainer.svg')) ?>" alt=""> Instructores de clase <small data-map-layer-count="class-trainer"></small></label>
          <label><input type="checkbox" data-map-layer="profession-trainer"><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/profession-trainer.svg')) ?>" alt=""> Instructores de profesión <small data-map-layer-count="profession-trainer"></small></label>
          <label><input type="checkbox" data-map-layer="trainer"><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/trainer.svg')) ?>" alt=""> Instructores <small data-map-layer-count="trainer"></small></label>
          <label><input type="checkbox" data-map-layer="weapon-master"><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/weapon-master.svg')) ?>" alt=""> Maestros de armas <small data-map-layer-count="weapon-master"></small></label>
          <label><input type="checkbox" data-map-layer="battlemaster"><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/battlemaster.svg')) ?>" alt=""> Maestros de batalla <small data-map-layer-count="battlemaster"></small></label>
          <label><input type="checkbox" data-map-layer="innkeeper"><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/innkeeper.svg')) ?>" alt=""> Taberneros <small data-map-layer-count="innkeeper"></small></label>
          <label><input type="checkbox" data-map-layer="zepp" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/zepp.png')) ?>" alt=""> Zepelines <small data-map-layer-count="zepp"></small></label>
          <label><input type="checkbox" data-map-layer="portal" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/portal.png')) ?>" alt=""> Portales <small data-map-layer-count="portal"></small></label>
          <label><input type="checkbox" data-map-layer="tram" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/tram.png')) ?>" alt=""> Tranvía <small data-map-layer-count="tram"></small></label>
          <label><input type="checkbox" data-map-layer="worldboss" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/worldboss.png')) ?>" alt=""> Jefes del mundo <small data-map-layer-count="worldboss"></small></label>
          <label><input type="checkbox" data-map-layer="dungeon" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/dungeon.png')) ?>" alt=""> Mazmorras <small data-map-layer-count="dungeon"></small></label>
          <label><input type="checkbox" data-map-layer="raid" checked><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/raid.png')) ?>" alt=""> Bandas <small data-map-layer-count="raid"></small></label>
        </div>
        <p class="world-map-layer-note" data-map-data-status>
          <?= count($mapPlaces) ?> ciudades y pueblos, <?= count($flightNodes) ?> maestros de vuelo y <?= count($flightRoutes) ?> rutas leídas de las tablas DBC locales.
          <?php if (empty($mapPlaces)): ?> No se encontraron lugares en areapoi_dbc: importa AreaPOI.dbc en la base world.<?php endif; ?>
          <?php if (empty($flightNodes)): ?> No se encontraron vuelos en taxinodes_dbc: importa TaxiNodes.dbc, TaxiPath.dbc y TaxiPathNode.dbc en la base world.<?php endif; ?>
          Los instructores y servicios se cargan desde los NPC del reino cuando tienen los flags correspondientes.
        </p>
      </section>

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
          <button type="button" data-map-zoom-reset aria-label="Restablecer zoom">100%</button>
          <button type="button" data-map-zoom-in aria-label="Acercar mapa">+</button>
        </div>
      </div>

      <nav class="world-map-breadcrumbs" data-map-breadcrumbs aria-label="Ruta del mapa" hidden></nav>
      <label class="world-map-map-zone-picker" data-map-zone-picker hidden>Ir a una zona
        <select data-map-zone-select><option value="">Selecciona una zona…</option></select>
      </label>
      <div class="world-map-viewport" data-map-viewport tabindex="0" aria-label="Mapa interactivo. Puedes arrastrarlo y usar la rueda para acercar.">
        <div class="world-map-stage" data-map-stage>
          <img class="world-map-background" data-map-image src="<?= Http::escape($mapAssetUrl('assets/images/world-map/continents/azeroth.webp')) ?>" alt="Mapa de Azeroth" draggable="false">
          <svg class="world-map-routes" data-map-routes viewBox="0 0 1002 668" preserveAspectRatio="none" aria-hidden="true"></svg>
          <div class="world-map-hotspots" data-map-hotspots></div>
          <div class="world-map-markers" data-map-markers></div>
        </div>
      </div>

      <div class="world-map-legend">
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/allia.gif')) ?>" alt=""> Alianza</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/horde.gif')) ?>" alt=""> Horda</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/images/world-map/group-icon.gif')) ?>" alt=""> Grupo de jugadores</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/taxinode_alliance.png')) ?>" alt=""> Vuelo Alianza</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/taxinode_horde.png')) ?>" alt=""> Vuelo Horda</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/taxinode_neutral.png')) ?>" alt=""> Vuelo neutral</span>
        <span><span class="world-map-route-swatch"></span> Ruta de vuelo</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/class-trainer.svg')) ?>" alt=""> Instructor</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/dungeon.png')) ?>" alt=""> Mazmorra</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/raid.png')) ?>" alt=""> Banda</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/zepp.png')) ?>" alt=""> Zepelín</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/tram.png')) ?>" alt=""> Tranvía</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/portal.png')) ?>" alt=""> Portal</span>
        <span><img src="<?= Http::escape($mapAssetUrl('assets/img/world-map/markers/worldboss.png')) ?>" alt=""> Jefe del mundo</span>
      </div>
      <p class="world-map-map-note" data-map-note>Elige Mundo, Kalimdor, Reinos del Este, Terrallende o Rasganorte. En cada mapa, los iconos de zonas y ciudades abren su imagen local; también puedes usar el selector. Los maestros de vuelo, sus rutas, transportes, jefes e instructores se muestran en capas independientes y se pueden seleccionar. Usa la rueda o los botones para acercar, arrastra para moverte y haz clic derecho para volver al mapa anterior. Todo el atlas y sus iconos se sirven desde el CMS, sin cargar imágenes externas. Las zonas iniciales de los Elfos de sangre (Isla del Caminante del Sol / Eversong) y los Draenei (Ammen Vale / Azuremyst y Bloodmyst) usan el mapa técnico 530, pero se proyectan sobre Azeroth: Reinos del Este para los Elfos de sangre y Kalimdor para los Draenei. El Bastión de Ébano (mapa 609), donde empiezan los Caballeros de la Muerte, también se proyecta sobre Azeroth.</p>

      <aside class="world-map-selection" data-map-selection aria-live="polite">
        <span class="world-map-selection-icon">⌖</span>
        <div><strong>Selecciona un marcador</strong><p>Los personajes conectados aparecerán sobre el mapa. Pulsa un punto para ver sus datos.</p></div>
      </aside>

      <?php if ($players === []): ?>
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

    <section class="panel world-map-directory">
      <div class="world-map-directory-heading"><div><span class="eyebrow">ACTIVIDAD DEL REINO</span><h2>Jugadores conectados</h2></div><span><?= number_format($total) ?> en línea</span></div>
      <?php if ($zones === []): ?>
        <p class="world-map-empty-text">No hay personajes conectados en este momento.</p>
      <?php else: ?>
        <div class="world-map-zone-grid" data-map-zones>
          <?php foreach ($zones as $zone): ?>
            <article class="world-zone-card" data-zone-card data-continent="<?= Http::escape($zone['continent']) ?>" data-zone="<?= Http::escape(mb_strtolower($zone['zone'])) ?>">
              <button type="button" class="world-zone-toggle" aria-expanded="true">
                <span class="world-zone-pin">⌖</span>
                <span class="world-zone-title"><strong><?= Http::escape($zone['zone']) ?></strong><small><?= Http::escape($zone['continent']) ?></small></span>
                <span class="world-zone-count"><?= (int)$zone['count'] ?></span><span class="world-zone-chevron">⌄</span>
              </button>
              <div class="world-zone-players">
                <?php foreach ($zone['players'] as $player):
                    $race = (int)$player['race'];
                    $class = (int)$player['class'];
                    $faction = in_array($race, [2,5,6,8,10], true) ? 'horde' : 'alliance';
                ?>
                  <a class="world-map-player" href="/armeria?guid=<?= (int)$player['guid'] ?>"
                     data-player data-name="<?= Http::escape(mb_strtolower((string)$player['name'])) ?>"
                     data-guild="<?= Http::escape(mb_strtolower((string)($player['guild_name'] ?? ''))) ?>"
                     data-faction="<?= $faction ?>" data-class="<?= $class ?>">
                    <?= CharacterIcons::avatar($race, (int)$player['gender'], 'world-map-avatar') ?>
                    <span class="world-map-player-info"><strong><?= Http::escape($player['name']) ?></strong><small>Nivel <?= (int)$player['level'] ?> · <?= Http::escape($classNames[$class] ?? 'Clase desconocida') ?></small></span>
                    <?= CharacterIcons::faction($race) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</section>

<?php
use Yaniel\\Core\\Http;
use Yaniel\\Support\\CharacterIcons;
$zones = $worldMapZones ?? [];
$total = (int) ($worldMapTotal ?? 0);
$continents = [];
foreach ($zones as $zone) { $continents[$zone['continent']] = ($continents[$zone['continent']] ?? 0) + (int) $zone['count']; }
?>
<section class="world-map-page" data-world-map>
  <header class="page-heading">
    <div class="eyebrow">ATLAS DEL REINO · WRATH OF THE LICH KING</div>
    <div class="world-map-title-row">
      <div><h1>Mapa del reino</h1><p>Explora dónde se encuentran los personajes conectados y descubre la actividad por zona.</p></div>
      <span class="world-map-live"><i></i> ACTUALIZADO AL CARGAR</span>
    </div>
    <p class="world-map-updated">Datos consultados: <?= Http::escape(date('d/m/Y H:i:s')) ?> · <?= number_format($total) ?> personajes conectados</p>
  </header>

  <?php if (!empty($worldMapDatabaseError)): ?>
    <div class="alert error">No se pudo consultar la base de datos de personajes. Comprueba la conexión local y vuelve a cargar.</div>
  <?php else: ?>
    <div class="world-map-stats">
      <article class="panel"><span>Jugadores conectados</span><strong><?= number_format($total) ?></strong></article>
      <?php foreach (['Reinos del Este','Kalimdor','Terrallende','Rasganorte'] as $continent): ?>
        <article class="panel"><span><?= Http::escape($continent) ?></span><strong><?= number_format((int)($continents[$continent] ?? 0)) ?></strong></article>
      <?php endforeach; ?>
    </div>

    <section class="panel world-map-explorer">
      <div class="world-map-toolbar">
        <label>Buscar personaje o zona<input type="search" data-map-search placeholder="Nombre del personaje o zona…"></label>
        <label>Continente<select data-map-continent><option value="">Todos los continentes</option><?php foreach (['Reinos del Este','Kalimdor','Terrallende','Rasganorte','Otras zonas'] as $name): ?><option value="<?= Http::escape($name) ?>"><?= Http::escape($name) ?></option><?php endforeach; ?></select></label>
        <label>Facción<select data-map-faction><option value="">Ambas facciones</option><option value="alliance">Alianza</option><option value="horde">Horda</option></select></label>
        <label>Clase<select data-map-class><option value="">Todas las clases</option><?php foreach ([1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida'] as $id=>$name): ?><option value="<?= $id ?>"><?= Http::escape($name) ?></option><?php endforeach; ?></select></label>
      </div>

      <?php if ($zones === []): ?>
        <div class="world-map-empty"><span>⌖</span><h2>No hay jugadores conectados</h2><p>Cuando entren personajes al reino, aparecerán agrupados por continente y zona.</p></div>
      <?php else: ?>
        <div class="world-map-zone-grid" data-map-zones>
          <?php foreach ($zones as $zone): ?>
            <article class="world-zone-card" data-zone-card data-continent="<?= Http::escape($zone['continent']) ?>" data-zone="<?= Http::escape(mb_strtolower($zone['zone'])) ?>">
              <button type="button" class="world-zone-toggle" aria-expanded="true">
                <span class="world-zone-pin">⌖</span><span class="world-zone-title"><strong><?= Http::escape($zone['zone']) ?></strong><small><?= Http::escape($zone['continent']) ?></small></span>
                <span class="world-zone-count"><?= (int)$zone['count'] ?></span><span class="world-zone-chevron">⌄</span>
              </button>
              <div class="world-zone-players">
                <?php foreach ($zone['players'] as $player):
                  $race = (int)$player['race'];
                  $class = (int)$player['class'];
                  $faction = in_array($race, [2,5,6,8,10], true) ? 'horde' : 'alliance';
                  $classNames = [1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida'];
                ?>
                  <a class="world-map-player" href="/armeria?guid=<?= (int)$player['guid'] ?>" data-player data-name="<?= Http::escape(mb_strtolower((string)$player['name'])) ?>" data-faction="<?= $faction ?>" data-class="<?= $class ?>">
                    <?= CharacterIcons::avatar($race, (int)$player['gender'], 'world-map-avatar') ?>
                    <span class="world-map-player-info"><strong><?= Http::escape($player['name']) ?></strong><small>Nivel <?= (int)$player['level'] ?> · <?= Http::escape($classNames[$class] ?? 'Clase desconocida') ?></small></span>
                    <?= CharacterIcons::faction($race) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <p class="world-map-footnote">La ubicación corresponde a la zona/mapa guardados por el core. Los marcadores geográficos exactos requieren calibrar las coordenadas de cada mapa con sus imágenes compatibles.</p>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</section>

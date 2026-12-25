<?php
use Yaniel\\Core\\Http;
use Yaniel\\Support\\CharacterIcons;

$zones = $zones ?? [];
$total = (int) ($total ?? 0);
$classNames = [
    1 => 'Guerrero', 2 => 'Paladín', 3 => 'Cazador', 4 => 'Pícaro',
    5 => 'Sacerdote', 6 => 'Caballero de la Muerte', 7 => 'Chamán',
    8 => 'Mago', 9 => 'Brujo', 11 => 'Druida',
];
?>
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

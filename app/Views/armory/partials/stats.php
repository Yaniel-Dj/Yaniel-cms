<?php
use Yaniel\\Core\\Http;
use Yaniel\\Support\\ArmoryPresenter;

$raceId = (int) ($character['race'] ?? 0);
$honorIcon = in_array($raceId, [1, 3, 4, 7, 11], true)
    ? '/assets/img/pvp/IMG_3934.webp'
    : '/assets/img/pvp/IMG_3933.webp';
$honorAlt = in_array($raceId, [1, 3, 4, 7, 11], true) ? 'Alianza' : 'Horda';
?>
<section class="stats-blizzard" aria-label="Estadísticas del personaje">
  <h3 class="stats-blizzard-titulo">Estadísticas del Personaje</h3>
  <div class="stats-grid">
    <div class="stat-block">
      <span class="stat-label">Bajas con honor</span>
      <span class="stat-value"><?= number_format((int) ($character['totalKills'] ?? 0)) ?></span>
      <span class="stat-subtext">asesinatos</span>
    </div>
    <div class="stat-block">
      <span class="stat-label stat-label-currency"><img class="stat-currency-icon" src="/assets/img/pvp/IMG_3935.webp" alt="" width="18" height="18">Puntos Arena</span>
      <span class="stat-value"><?= number_format((int) ($character['arenaPoints'] ?? 0)) ?></span>
      <span class="stat-subtext">disponibles</span>
    </div>
    <div class="stat-block">
      <span class="stat-label stat-label-currency"><img class="stat-currency-icon" src="<?= Http::escape($honorIcon) ?>" alt="<?= Http::escape($honorAlt) ?>" width="18" height="18">Puntos Honor</span>
      <span class="stat-value"><?= number_format((int) ($character['totalHonorPoints'] ?? 0)) ?></span>
      <span class="stat-subtext">acumulados</span>
    </div>
    <div class="stat-block">
      <span class="stat-label">Oro Actual</span>
      <span class="stat-value"><?= number_format((int) floor(((int) ($character['money'] ?? 0)) / 10000)) ?></span>
      <span class="stat-subtext">piezas de oro</span>
    </div>
    <div class="stat-block">
      <span class="stat-label">Tiempo Jugado</span>
      <span class="stat-value"><?= Http::escape(ArmoryPresenter::formatPlayTime((int) ($character['totaltime'] ?? 0))) ?></span>
      <span class="stat-subtext">en el servidor</span>
    </div>
    <?php if ((int) ($character['avg_ilvl'] ?? 0) > 0): ?>
      <div class="stat-block">
        <span class="stat-label">Nivel de objeto</span>
        <span class="stat-value"><?= (int) $character['avg_ilvl'] ?></span>
        <span class="stat-subtext">promedio equipado</span>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php use Yaniel\Core\Http; use Yaniel\Support\ArmoryPresenter; ?>
<section class="stats-blizzard" aria-label="Estadísticas del personaje">
  <h3 class="stats-blizzard-titulo">Estadísticas del Personaje</h3>
  <div class="stats-grid">
    <div class="stat-block"><span class="stat-label">Bajas con honor</span><span class="stat-value"><?= number_format((int) ($character['totalKills'] ?? 0)) ?></span><span class="stat-subtext">asesinatos</span></div>
    <div class="stat-block"><span class="stat-label">Puntos Arena</span><span class="stat-value"><?= number_format((int) ($character['arenaPoints'] ?? 0)) ?></span><span class="stat-subtext">disponibles</span></div>
    <div class="stat-block"><span class="stat-label">Puntos Honor</span><span class="stat-value"><?= number_format((int) ($character['totalHonorPoints'] ?? 0)) ?></span><span class="stat-subtext">acumulados</span></div>
    <div class="stat-block"><span class="stat-label">Oro Actual</span><span class="stat-value"><?= number_format((int) floor(((int) ($character['money'] ?? 0)) / 10000)) ?></span><span class="stat-subtext">piezas de oro</span></div>
    <div class="stat-block"><span class="stat-label">Tiempo Jugado</span><span class="stat-value"><?= Http::escape(ArmoryPresenter::formatPlayTime((int) ($character['totaltime'] ?? 0))) ?></span><span class="stat-subtext">en el servidor</span></div>
    <?php if ((int) ($character['avg_ilvl'] ?? 0) > 0): ?>
      <div class="stat-block"><span class="stat-label">Nivel de objeto</span><span class="stat-value"><?= (int) $character['avg_ilvl'] ?></span><span class="stat-subtext">promedio equipado</span></div>
    <?php endif; ?>
  </div>
</section>

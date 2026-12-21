<?php use Yaniel\Core\Http; use Yaniel\Support\ArmoryPresenter; ?>
<?php if (empty($character['reputations'])): ?>
  <div class="vacio-msg">Este personaje no tiene reputación registrada.</div>
<?php else: ?>
  <section class="rep-lista" aria-label="Reputaciones del personaje">
    <?php foreach ($character['reputations'] as $reputation): ?>
      <?php
        $standing = (int) $reputation['standing'];
        $progress = ArmoryPresenter::reputationProgress($standing);
        $rankName = $progress['rank'];
        $rankColor = $progress['color'];
        $progressText = $progress['next'] !== null
          ? number_format($progress['current'], 0, ',', '.') . ' / ' . number_format($progress['required'], 0, ',', '.') . ' para ' . $progress['next']
          : number_format($standing, 0, ',', '.') . ' puntos · rango máximo';
      ?>
      <div class="rep-item">
        <div class="rep-nombre">
          <span><?= Http::escape($reputation['faction_name']) ?></span>
          <span class="rep-rango" style="color:<?= Http::escape($rankColor) ?>;"><?= Http::escape($rankName) ?></span>
        </div>
        <div class="rep-barra-fondo" role="progressbar"
             aria-label="<?= Http::escape('Progreso de ' . $reputation['faction_name']) ?>"
             aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (float) $progress['percent'] ?>"
             aria-valuetext="<?= Http::escape($progressText) ?>">
          <div class="rep-barra-relleno" style="width:<?= (float) $progress['percent'] ?>%;background:<?= Http::escape($rankColor) ?>;"></div>
        </div>
        <div class="rep-progreso-texto"><?= Http::escape($progressText) ?></div>
      </div>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<?php use Yaniel\Core\Http; use Yaniel\Support\ArmoryPresenter; ?>
<?php if (empty($character['reputations'])): ?>
  <div class="vacio-msg">Este personaje no tiene reputación registrada.</div>
<?php else: ?>
  <?php $reputations = ArmoryPresenter::sortReputationsByProgress($character['reputations']); ?>
  <section class="rep-lista" aria-label="Reputaciones ordenadas por progreso hacia el siguiente rango">
    <p class="rep-orden">Primero aparecen las reputaciones más próximas a alcanzar su siguiente rango.</p>
    <?php foreach ($reputations as $reputation): ?>
      <?php
        $standing = (int) $reputation['standing'];
        $progress = ArmoryPresenter::reputationProgress($standing);
        $rankName = $progress['rank'];
        $rankColor = $progress['color'];
        $closeToExalted = ArmoryPresenter::isCloseToExalted($standing);
        $progressText = $progress['next'] !== null
          ? number_format($progress['current'], 0, ',', '.') . ' / ' . number_format($progress['required'], 0, ',', '.') . ' para ' . $progress['next']
          : number_format($standing, 0, ',', '.') . ' puntos · rango máximo';
      ?>
      <div class="rep-item<?= $closeToExalted ? ' rep-item-cerca-exaltado' : '' ?>">
        <div class="rep-nombre">
          <span class="rep-faccion-nombre"><?= Http::escape($reputation['faction_name']) ?></span>
          <span class="rep-meta">
            <span class="rep-rango" style="color:<?= Http::escape($rankColor) ?>;"><?= Http::escape($rankName) ?></span>
            <?php if ($closeToExalted): ?>
              <span class="rep-cerca-exaltado" title="<?= Http::escape(number_format($progress['remaining'], 0, ',', '.') . ' puntos para Exaltado') ?>">Cerca de Exaltado</span>
            <?php endif; ?>
          </span>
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

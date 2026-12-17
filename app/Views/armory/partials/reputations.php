<?php use Yaniel\Core\Http; use Yaniel\Support\ArmoryPresenter; ?>
<?php if (empty($character['reputations'])): ?>
  <div class="vacio-msg">Este personaje no tiene reputación registrada.</div>
<?php else: ?>
  <section class="rep-lista" aria-label="Reputaciones del personaje">
    <?php foreach ($character['reputations'] as $reputation): ?>
      <?php
        $standing = (int) $reputation['standing'];
        [$rankName, $rankColor] = ArmoryPresenter::reputationRank($standing);
        $progress = min(100, max(0, (($standing + 42000) / 84000) * 100));
      ?>
      <div class="rep-item">
        <div class="rep-nombre">
          <span><?= Http::escape($reputation['faction_name']) ?></span>
          <span class="rep-rango" style="color:<?= Http::escape($rankColor) ?>;"><?= Http::escape($rankName) ?></span>
        </div>
        <div class="rep-barra-fondo">
          <div class="rep-barra-relleno" style="width:<?= (float) $progress ?>%;background:<?= Http::escape($rankColor) ?>;"></div>
        </div>
      </div>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

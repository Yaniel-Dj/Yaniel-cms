<?php
use Yaniel\Core\Http;
use Yaniel\Support\ArmoryPresenter;
use Yaniel\Support\CharacterIcons;

$item = $character['equipment'][$slot] ?? null;
$quality = (int) ($item['Quality'] ?? -1);
$qualityClass = ArmoryPresenter::qualityClass($quality);
?>
<div class="gear-slot <?= Http::escape($qualityClass) ?>" title="<?= Http::escape(ArmoryPresenter::slotName($slot)) ?>">
  <?= CharacterIcons::slot((int) $slot, 'eager') ?>

  <?php if (is_array($item)): ?>
    <div class="tooltip">
      <div class="tt-name" style="color:<?= Http::escape(ArmoryPresenter::qualityColor($quality)) ?>;">
        <?= Http::escape($item['name'] ?? 'Objeto') ?>
      </div>
      <?php if ((int) ($item['ItemLevel'] ?? 0) > 0): ?>
        <div class="tt-ilvl">Nivel de objeto <?= (int) $item['ItemLevel'] ?></div>
      <?php endif; ?>
      <?php if ((int) ($item['armor'] ?? 0) > 0): ?>
        <div class="tt-stat"><?= number_format((int) $item['armor']) ?> Armadura</div>
      <?php endif; ?>

      <?php
        $minimumDamage = (float) ($item['dmg_min1'] ?? 0);
        $maximumDamage = (float) ($item['dmg_max1'] ?? 0);
        $delay = (int) ($item['delay'] ?? 0);
      ?>
      <?php if ($maximumDamage > 0): ?>
        <div class="tt-stat">
          <?= number_format($minimumDamage, 1) ?> - <?= number_format($maximumDamage, 1) ?> Daño
          <?php if ($delay > 0): ?>&nbsp; Vel <?= number_format($delay / 1000, 2) ?><?php endif; ?>
        </div>
        <?php if ($delay > 0): ?>
          <div class="tt-stat">(<?= number_format((($minimumDamage + $maximumDamage) / 2) / ($delay / 1000), 1) ?> dps)</div>
        <?php endif; ?>
      <?php endif; ?>

      <?php for ($index = 1; $index <= 3; $index++): ?>
        <?php
          $statType = (int) ($item['stat_type' . $index] ?? 0);
          $statValue = (int) ($item['stat_value' . $index] ?? 0);
          $statName = ArmoryPresenter::statName($statType);
        ?>
        <?php if ($statValue > 0 && $statName !== null): ?>
          <div class="tt-stat">+<?= $statValue ?> <?= Http::escape($statName) ?></div>
        <?php endif; ?>
      <?php endfor; ?>

      <?php
        $description = (string) ($item['description'] ?? '');
        if ($description !== '') {
            $description = str_replace(
                ['$s1', '$s2', '$s3'],
                [(string) ($item['stat_value1'] ?? ''), (string) ($item['stat_value2'] ?? ''), (string) ($item['stat_value3'] ?? '')],
                $description
            );
            $description = strip_tags($description);
        }
      ?>
      <?php if ($description !== ''): ?>
        <div class="tt-desc">&quot;<?= Http::escape($description) ?>&quot;</div>
      <?php endif; ?>
      <?php if ((int) ($item['RequiredLevel'] ?? 0) > 1): ?>
        <div class="tt-req">Requiere nivel <?= (int) $item['RequiredLevel'] ?></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

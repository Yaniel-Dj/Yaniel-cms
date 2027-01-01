<?php
use Yaniel\Core\Http;
use Yaniel\Support\ArmoryPresenter;

$slotGroups = ArmoryPresenter::slotGroups();
$modelPath = ArmoryPresenter::modelPath((int) $character['race'], (int) ($character['gender'] ?? 0));
$viewerFile = (defined('YANIEL_ROOT') ? YANIEL_ROOT : dirname(__DIR__, 4)) . '/assets/js/armory-viewer.js';
$viewerVersion = is_file($viewerFile) ? (string) filemtime($viewerFile) : '1';
$viewerSource = '/assets/js/armory-viewer.js?v=' . rawurlencode($viewerVersion);
?>
<section class="equipment-wrapper" aria-label="Equipo del personaje">
  <div class="equipment-grid">
    <div class="gear-column left" aria-label="Equipo izquierdo">
      <?php foreach ($slotGroups['left'] as $slot): ?>
        <?php require __DIR__ . '/equipment-slot.php'; ?>
      <?php endforeach; ?>
    </div>

    <div
      class="gear-center-spacer"
      id="contenedor-3d"
      data-model-path="<?= Http::escape($modelPath) ?>"
      data-character-name="<?= Http::escape($character['name']) ?>"
      aria-label="Modelo 3D del personaje"
    >
      <div class="spinner-3d" id="loader-3d">
        <div class="ring"></div>
        <span>El modelo 3D se carga únicamente cuando lo solicitas para acelerar la Armería.</span>
        <button class="button button-gold" type="button" data-armory-load-model data-armory-viewer-src="<?= Http::escape($viewerSource) ?>">Mostrar modelo 3D</button>
      </div>
    </div>

    <div class="gear-column right" aria-label="Equipo derecho">
      <?php foreach ($slotGroups['right'] as $slot): ?>
        <?php require __DIR__ . '/equipment-slot.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="bottom-slots" aria-label="Armas y equipo a distancia">
    <?php foreach ($slotGroups['bottom'] as $slot): ?>
      <?php require __DIR__ . '/equipment-slot.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

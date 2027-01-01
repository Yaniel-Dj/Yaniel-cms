<?php
use Yaniel\Core\{Csrf, Http};

$total = max(1, array_sum(array_filter(array_map(static fn(array $prize): int => (int) $prize['peso'], $premios), static fn(int $weight): bool => $weight > 0)));
$wheelPrizes = array_values(array_filter($premios, static fn(array $prize): bool => (int) $prize['peso'] > 0));
$wheelPayload = array_map(static fn(array $prize): array => [
    'name' => (string) $prize['nombre'],
    'weight' => (int) $prize['peso'],
    'level' => $prize['tipo'] === 'nivel' ? (int) $prize['valor'] : null,
], $wheelPrizes);
$wheelJson = json_encode($wheelPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
if (!is_string($wheelJson)) $wheelJson = '[]';
?>
<section class="auth-card roulette-card" data-roulette-page data-roulette-active="<?= $configActive ? 'true' : 'false' ?>">
  <header class="roulette-heading">
    <span class="roulette-eyebrow">PRUEBA TU SUERTE</span>
    <h1>🎡 Ruleta de premios</h1>
    <p>Cada giro cuesta <strong><?= (int) ($costo / 10000) ?> de oro</strong>. Elige un personaje desconectado y deja que la rueda decida.</p>
  </header>

  <div class="roulette-layout">
    <section class="roulette-game" aria-label="Ruleta">
      <div class="roulette-wheel-stage">
        <div class="roulette-pointer" aria-hidden="true"><span></span></div>
        <div class="roulette-wheel-frame">
          <svg class="roulette-wheel-svg" data-roulette-wheel viewBox="0 0 500 500" role="img" aria-label="Ruleta de premios">
            <circle cx="250" cy="250" r="245" class="roulette-wheel-shadow"/>
            <circle cx="250" cy="250" r="238" class="roulette-wheel-border"/>
            <g data-wheel-slices></g>
            <circle cx="250" cy="250" r="49" class="roulette-wheel-hub-ring"/>
            <circle cx="250" cy="250" r="39" class="roulette-wheel-hub"/>
            <text x="250" y="260" class="roulette-wheel-logo" text-anchor="middle">Y</text>
          </svg>
        </div>
      </div>

      <?php if (!$characters): ?>
        <p class="roulette-status roulette-status-warning">No tienes personajes disponibles.</p>
      <?php else: ?>
        <form class="form roulette-form" method="post" action="/ruleta" data-roulette-form>
          <?= Csrf::field() ?>
          <input type="hidden" name="_operation" value="<?= Http::escape($operationKey) ?>">
          <label for="roulette-character">Personaje
            <select id="roulette-character" name="character_guid" required data-roulette-character>
              <?php foreach ($characters as $character): ?>
                <option value="<?= (int) $character['guid'] ?>" data-level="<?= (int) $character['level'] ?>" <?= (int) $character['online'] === 1 ? 'disabled' : '' ?>>
                  <?= Http::escape($character['name']) ?> (nivel <?= (int) $character['level'] ?><?= (int) $character['online'] === 1 ? ' · conectado' : '' ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <button class="button roulette-spin-button" type="submit" data-roulette-submit <?= !$configActive ? 'disabled' : '' ?>>
            <span aria-hidden="true">✦</span> Girar la ruleta
          </button>
        </form>
      <?php endif; ?>

      <p class="roulette-status" data-roulette-status role="status" aria-live="polite">La suerte está esperando. ¡Que empiece el giro!</p>
      <div class="roulette-result" data-roulette-result hidden aria-live="polite">
        <span>RESULTADO DEL GIRO</span>
        <strong data-roulette-result-name></strong>
        <p data-roulette-result-message></p>
      </div>

      <?php if (!$configActive): ?><p class="alert error">La ruleta está desactivada temporalmente.</p><?php endif; ?>
    </section>

    <aside class="roulette-details">
      <div class="roulette-info-card">
        <span class="roulette-info-icon" aria-hidden="true">◈</span>
        <div><small>COSTE POR GIRO</small><strong><?= number_format((int) ($costo / 10000)) ?> oro</strong></div>
      </div>
      <div class="roulette-prizes-panel">
        <div class="roulette-prizes-heading">
          <div><span class="roulette-eyebrow">LO QUE PUEDES GANAR</span><h2>Premios y probabilidades</h2></div>
          <span class="roulette-prize-count"><?= count($wheelPrizes) ?></span>
        </div>
        <ul class="roulette-prize-list" data-roulette-odds>
          <?php foreach ($wheelPrizes as $index => $prize): ?>
            <li><span class="roulette-prize-dot" style="--prize-index:<?= (int) $index ?>"></span><span><?= Http::escape($prize['nombre']) ?></span><strong><?= number_format((int) $prize['peso'] * 100 / $total, 1) ?>%</strong></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <p class="roulette-footnote">Las porciones representan las probabilidades reales configuradas. Si tu personaje ya alcanzó el nivel de una mejora, esa opción se retira de la rueda antes del cobro.</p>
    </aside>
  </div>

  <script type="application/json" id="roulette-prizes-data"><?= $wheelJson ?></script>
</section>

<?php
use Yaniel\Core\{Csrf, Http};
$total = max(1, array_sum(array_column($premios, 'peso')));
?>
<section class="auth-card roulette-card">
  <h1>🎡 Ruleta</h1>
  <p>Cada giro cuesta <strong><?= (int)($costo / 10000) ?> de oro</strong>. El personaje debe estar desconectado.</p>
  <?php if (!$characters): ?>
    <p>No tienes personajes disponibles.</p>
  <?php else: ?>
    <form class="form" method="post" action="/ruleta">
      <?= Csrf::field() ?>
      <input type="hidden" name="_operation" value="<?= Http::escape($operationKey) ?>">
      <label>Personaje
        <select name="character_guid" required>
          <?php foreach ($characters as $character): ?>
            <option value="<?= (int)$character['guid'] ?>"><?= Http::escape($character['name']) ?> (nivel <?= (int)$character['level'] ?><?= (int)$character['online'] === 1 ? ' · conectado' : '' ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="button" type="submit" <?= !$configActive ? 'disabled' : '' ?>>Girar la ruleta</button>
    </form>
  <?php endif; ?>
  <?php if (!$configActive): ?><p class="alert error">La ruleta está desactivada temporalmente.</p><?php endif; ?>
  <h2>Premios y probabilidades</h2>
  <ul>
    <?php foreach ($premios as $prize): ?>
      <?php if ((int)$prize['peso'] > 0): ?>
        <li><?= Http::escape($prize['nombre']) ?>: <?= round((int)$prize['peso'] * 100 / $total, 1) ?> %</li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ul>
  <p><small>Si tu personaje ya alcanzó el nivel del premio, ese premio se excluye antes del cobro.</small></p>
</section>

<?php
use Yaniel\Core\{Csrf, Http};
$total = array_sum(array_column($premios, 'peso'));
?>
<section class="auth-card">
  <h1>🎡 Ruleta</h1>
  <p>Cada giro cuesta <strong><?= (int) ($costo / 10000) ?> de oro</strong>. Tu personaje debe estar desconectado.</p>
  <?php if (!$characters): ?>
    <p>No tienes personajes disponibles.</p>
  <?php else: ?>
    <form class="form" method="post" action="/ruleta.php">
      <?= Csrf::field() ?>
      <input type="hidden" name="_operation" value="<?= Http::escape($operationKey) ?>">
      <label>Personaje
        <select name="character_guid" required>
          <?php foreach ($characters as $c): ?>
            <option value="<?= (int) $c['guid'] ?>"><?= Http::escape($c['name']) ?> (nivel <?= (int) $c['level'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="button" type="submit">Girar la ruleta</button>
    </form>
  <?php endif; ?>
  <h2>Premios y probabilidades</h2>
  <ul>
    <?php foreach ($premios as $p): ?>
      <li><?= Http::escape($p['nombre']) ?>: <?= round($p['peso'] * 100 / $total, 1) ?> %</li>
    <?php endforeach; ?>
  </ul>
  <p><small>Si tu personaje ya es nivel 80, ese premio se retira y las demás probabilidades se reparten.</small></p>
</section>

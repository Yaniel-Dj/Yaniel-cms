<?php
use Yaniel\Core\{Csrf, Http};
$rows = array_merge($config['premios'] ?? [], array_fill(0, 3, ['nombre' => '', 'tipo' => 'item', 'valor' => '', 'cant' => 1, 'peso' => 0]));
$tipos = ['nada' => 'Sin premio', 'oro' => 'Oro', 'item' => 'Ítem', 'nivel' => 'Subir nivel'];
?>
<section class="panel admin-panel roulette-admin-card">
  <div class="roulette-admin-heading">
    <div>
      <h2>Administración de la ruleta</h2>
      <p class="muted">Configura el precio por giro, activa o pausa la ruleta y administra sus premios.</p>
    </div>
    <a class="button button-small" href="/ruleta" target="_blank" rel="noopener">Ver ruleta pública</a>
  </div>
  <form class="form admin-form" method="post" action="/admin/accion">
    <?= Csrf::field() ?>
    <input type="hidden" name="tab" value="ruleta">
    <input type="hidden" name="action" value="roulette_save">
    <div class="roulette-admin-options">
      <label class="admin-check"><input type="checkbox" name="activa" <?= !empty($config['activa']) ? 'checked' : '' ?>> Ruleta activa</label>
      <label>Precio por giro (oro)
        <input type="number" name="costo" min="1" max="200000" required value="<?= (int)($config['costo'] ?? 100) ?>">
      </label>
    </div>
    <p class="muted">Valor: cantidad de oro, ID del ítem o nivel. Peso: cuanto más alto, más probable. Deja el nombre vacío para quitar un premio.</p>
    <div class="roulette-prize-grid">
      <?php foreach ($rows as $index => $prize): ?>
        <fieldset class="roulette-prize-card">
          <legend>Premio <?= $index + 1 ?></legend>
          <label>Nombre
            <input name="p[<?= $index ?>][nombre]" maxlength="60" value="<?= Http::escape((string)($prize['nombre'] ?? '')) ?>">
          </label>
          <label>Tipo
            <select name="p[<?= $index ?>][tipo]">
              <?php foreach ($tipos as $key => $label): ?>
                <option value="<?= $key ?>" <?= ($prize['tipo'] ?? 'item') === $key ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Valor
            <input type="number" min="0" name="p[<?= $index ?>][valor]" value="<?= Http::escape((string)($prize['valor'] ?? 0)) ?>">
          </label>
          <label>Cantidad (solo ítems)
            <input type="number" min="1" max="1000" name="p[<?= $index ?>][cant]" value="<?= (int)($prize['cant'] ?? 1) ?>">
          </label>
          <label>Peso
            <input type="number" min="0" max="1000000" name="p[<?= $index ?>][peso]" value="<?= (int)($prize['peso'] ?? 0) ?>">
          </label>
        </fieldset>
      <?php endforeach; ?>
    </div>
    <button class="button button-gold" type="submit">Guardar configuración</button>
  </form>
</section>

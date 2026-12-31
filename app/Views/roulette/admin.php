<?php
use Yaniel\Core\{Csrf, Http};
$rows = array_merge($config['premios'], array_fill(0, 3, ['nombre' => '', 'tipo' => 'item', 'valor' => '', 'cant' => 1, 'peso' => 0]));
$tipos = ['nada' => 'Sin premio', 'oro' => 'Oro', 'item' => 'Ítem', 'nivel' => 'Subir nivel'];
?>
<section class="auth-card roulette-admin-card">
  <h1>Configurar ruleta</h1>
  <p><a href="/admin">Volver al Panel GM</a> · <a href="/ruleta">Ver ruleta</a></p>
  <form class="form" method="post" action="/ruleta-admin">
    <?= Csrf::field() ?>
    <label><input type="checkbox" name="activa" <?= $config['activa'] ? 'checked' : '' ?>> Ruleta activa</label>
    <label>Precio por giro (oro)
      <input type="number" name="costo" min="1" max="200000" required value="<?= (int)$config['costo'] ?>">
    </label>
    <p>Valor: cantidad de oro, ID del ítem o nivel. Peso: cuanto más alto, más probable. Borra el nombre para quitar un premio.</p>
    <?php foreach ($rows as $index => $prize): ?>
      <fieldset>
        <legend>Premio <?= $index + 1 ?></legend>
        <label>Nombre
          <input name="p[<?= $index ?>][nombre]" maxlength="60" value="<?= Http::escape((string)$prize['nombre']) ?>">
        </label>
        <label>Tipo
          <select name="p[<?= $index ?>][tipo]">
            <?php foreach ($tipos as $key => $label): ?>
              <option value="<?= $key ?>" <?= $prize['tipo'] === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Valor
          <input type="number" min="0" name="p[<?= $index ?>][valor]" value="<?= Http::escape((string)$prize['valor']) ?>">
        </label>
        <label>Cantidad (solo ítems)
          <input type="number" min="1" max="1000" name="p[<?= $index ?>][cant]" value="<?= (int)$prize['cant'] ?>">
        </label>
        <label>Peso
          <input type="number" min="0" max="1000000" name="p[<?= $index ?>][peso]" value="<?= (int)$prize['peso'] ?>">
        </label>
      </fieldset>
    <?php endforeach; ?>
    <button class="button" type="submit">Guardar cambios</button>
  </form>
</section>

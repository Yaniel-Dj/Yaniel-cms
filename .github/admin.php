<?php
use Yaniel\Core\{Csrf, Http};
$rows = array_merge($config['premios'], array_fill(0, 3, ['nombre' => '', 'tipo' => 'item', 'valor' => '', 'cant' => 1, 'peso' => 0]));
$tipos = ['nada' => 'Sin premio', 'oro' => 'Oro', 'item' => 'Ítem', 'nivel' => 'Subir nivel'];
?>
<section class="auth-card">
  <h1>Configurar ruleta</h1>
  <p><a href="/admin">Volver al Panel GM</a> · <a href="/ruleta.php">Ver ruleta</a></p>
  <form class="form" method="post" action="/ruleta-admin.php">
    <?= Csrf::field() ?>
    <label><input type="checkbox" name="activa" <?= $config['activa'] ? 'checked' : '' ?>> Ruleta activa</label>
    <label>Precio por giro (oro) <input type="number" name="costo" min="1" max="200000" required value="<?= (int) $config['costo'] ?>"></label>
    <p>Valor: cantidad de oro, ID del ítem o nivel. Peso: cuanto más alto, más sale. Borra el nombre para quitar un premio. Al guardar aparecen 3 filas nuevas.</p>
    <?php foreach ($rows as $i => $p): ?>
      <fieldset>
        <legend>Premio <?= $i + 1 ?></legend>
        <label>Nombre <input name="p[<?= $i ?>][nombre]" maxlength="60" value="<?= Http::escape($p['nombre']) ?>"></label>
        <label>Tipo <select name="p[<?= $i ?>][tipo]">
          <?php foreach ($tipos as $k => $label): ?>
            <option value="<?= $k ?>" <?= $p['tipo'] === $k ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select></label>
        <label>Valor <input type="number" min="0" name="p[<?= $i ?>][valor]" value="<?= Http::escape((string) $p['valor']) ?>"></label>
        <label>Cantidad (solo ítems) <input type="number" min="1" max="1000" name="p[<?= $i ?>][cant]" value="<?= (int) $p['cant'] ?>"></label>
        <label>Peso <input type="number" min="0" name="p[<?= $i ?>][peso]" value="<?= (int) $p['peso'] ?>"></label>
      </fieldset>
    <?php endforeach; ?>
    <button class="button" type="submit">Guardar cambios</button>
  </form>
</section>

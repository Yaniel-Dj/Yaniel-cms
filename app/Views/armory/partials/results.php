<?php
use Yaniel\Core\Http;
use Yaniel\Support\ArmoryPresenter;
use Yaniel\Support\CharacterIcons;
?>
<?php if ($search === ''): ?>
  <div class="info-msg">Mostrando los <strong>primeros 100 personajes</strong> del reino.</div>
<?php else: ?>
  <div class="info-msg">Resultados para: <strong>&quot;<?= Http::escape($search) ?>&quot;</strong></div>
<?php endif; ?>

<div class="armory-table-scroll">
  <table class="nice_table">
    <thead>
      <tr>
        <th scope="col">Avatar</th>
        <th scope="col">Nombre</th>
        <th scope="col">Nivel</th>
        <th scope="col">Facción</th>
        <th scope="col">Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$results): ?>
        <tr><td colspan="5" class="no-results">No se encontraron personajes.</td></tr>
      <?php else: ?>
        <?php foreach ($results as $row): ?>
          <?php $race = (int) $row['race']; $class = (int) $row['class']; ?>
          <tr>
            <td class="race-cell"><?= CharacterIcons::raceOnly($race, (int) ($row['gender'] ?? 0), 'sm') ?></td>
            <td>
              <div class="character-name-cell">
                <?= CharacterIcons::classOnly($class, 'sm') ?>
                <span class="character-name" style="color:<?= Http::escape(ArmoryPresenter::classColor($class)) ?>;">
                  <?= Http::escape($row['name']) ?>
                </span>
              </div>
            </td>
            <td class="level-cell"><?= (int) $row['level'] ?></td>
            <td class="faction-cell"><?= CharacterIcons::faction($race, 'sm') ?></td>
            <td>
              <a
                href="/armeria?<?= $search !== '' ? 'search=' . rawurlencode($search) . '&amp;' : '' ?>guid=<?= (int) $row['guid'] ?>"
                class="nice_button table-action"
              >Ver Equipo</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

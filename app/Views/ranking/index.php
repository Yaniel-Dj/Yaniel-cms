<?php
use Yaniel\Core\Http;

$labels = $labels ?? [];
$rankings = $rankings ?? [
    'nivel' => ['title' => 'Nivel', 'icon' => '★'],
    'oro' => ['title' => 'Oro', 'icon' => '◈'],
    'tiempo' => ['title' => 'Tiempo jugado', 'icon' => '◷'],
    'pvp' => ['title' => 'Bajas JcJ', 'icon' => '⚔'],
];
$rankingConfig = $rankingConfig ?? ($rankings[$metric] ?? ['title' => 'Ranking']);
$classColors = [
    1 => '#C79C6E', 2 => '#F58CBA', 3 => '#ABD473', 4 => '#FFF569',
    5 => '#FFFFFF', 6 => '#C41F3B', 7 => '#0070DE', 8 => '#69CCF0',
    9 => '#9482C9', 11 => '#FF7D0A',
];
$classNames = $labels['class_names'] ?? [];
$raceNames = $labels['race_names'] ?? [];
?>
<section class="page-heading ranking-heading">
  <div class="eyebrow"><?= Http::escape($labels['eyebrow'] ?? 'HÉROES DE AZEROTH') ?></div>
  <h1><span aria-hidden="true">🏆</span> <?= Http::escape($labels['title'] ?? 'Ranking') ?></h1>
  <p><?= Http::escape($labels['subtitle'] ?? 'Los 50 mejores personajes del reino.') ?></p>
</section>

<section class="ranking-panel" aria-label="<?= Http::escape($labels['title'] ?? 'Ranking') ?>">
  <!-- Pestañas del ranking original -->
  <nav class="ranking-tabs" aria-label="<?= Http::escape($labels['title'] ?? 'Ranking') ?>">
    <?php foreach ($rankings as $key => $definition): ?>
      <a href="/ranking?tipo=<?= rawurlencode((string) $key) ?>"
         class="ranking-tab <?= $metric === $key ? 'active' : '' ?>"
         <?= $metric === $key ? 'aria-current="page"' : '' ?>>
        <span class="ranking-tab-icon" aria-hidden="true"><?= Http::escape($definition['icon'] ?? '◆') ?></span>
        <?= Http::escape($definition['title'] ?? $key) ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- Tabla completa: posición, personaje, nivel, raza, clase y valor del ranking -->
  <?php if (!empty($databaseError)): ?>
    <div class="ranking-empty" role="alert">
      <span aria-hidden="true">⚠</span><?= Http::escape($labels['db_error'] ?? 'No se pudo cargar el ranking.') ?>
    </div>
  <?php elseif (empty($rows)): ?>
    <div class="ranking-empty">
      <span aria-hidden="true">🏆</span><?= Http::escape($labels['empty'] ?? 'No hay datos para este ranking.') ?>
    </div>
  <?php else: ?>
    <div class="table-wrap ranking-table-wrap">
      <table class="ranking-table">
        <thead>
          <tr>
            <th class="ranking-position-heading"><?= Http::escape($labels['position'] ?? '#') ?></th>
            <th><?= Http::escape($labels['character'] ?? 'Personaje') ?></th>
            <th><?= Http::escape($labels['level'] ?? 'Nivel') ?></th>
            <th><?= Http::escape($labels['race'] ?? 'Raza') ?></th>
            <th><?= Http::escape($labels['class'] ?? 'Clase') ?></th>
            <th class="ranking-value-heading"><?= Http::escape($rankingConfig['title'] ?? 'Ranking') ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $index => $row): ?>
            <?php
              $position = $index + 1;
              $classId = (int) ($row['class'] ?? 0);
              $raceId = (int) ($row['race'] ?? 0);
              $gender = (int) ($row['gender'] ?? 0);
              $color = $classColors[$classId] ?? '#c9d8f0';
              $positionClass = $position === 1 ? 'pos-1' : ($position === 2 ? 'pos-2' : ($position === 3 ? 'pos-3' : 'pos-other'));
              $isOnline = (int) ($row['online'] ?? 0) === 1;
              $className = $classNames[$classId] ?? '?';
              $raceName = $raceNames[$raceId] ?? '?';
            ?>
            <tr>
              <td class="ranking-position <?= $positionClass ?>">
                <?php if ($position <= 3): ?><span class="ranking-crown" aria-hidden="true">♛</span><?php endif; ?>
                <span><?= $position ?></span>
              </td>
              <td class="ranking-character-cell">
                <a class="ranking-character-name" style="--class-color: <?= Http::escape($color) ?>" href="/armeria?guid=<?= (int) ($row['guid'] ?? 0) ?>">
                  <?= Http::escape($row['name'] ?? '') ?>
                </a>
                <span class="ranking-status <?= $isOnline ? 'is-online' : 'is-offline' ?>"
                      title="<?= Http::escape($isOnline ? ($labels['online'] ?? 'En línea') : ($labels['offline'] ?? 'Desconectado')) ?>"
                      aria-label="<?= Http::escape($isOnline ? ($labels['online'] ?? 'En línea') : ($labels['offline'] ?? 'Desconectado')) ?>">●</span>
              </td>
              <td><?= (int) ($row['level'] ?? 0) ?></td>
              <td class="ranking-identity-cell" title="<?= Http::escape($raceName) ?>">
                <?= \Yaniel\Support\CharacterIcons::raceOnly($raceId, $gender) ?>
                <span><?= Http::escape($raceName) ?></span>
              </td>
              <td class="ranking-identity-cell" title="<?= Http::escape($className) ?>">
                <?= \Yaniel\Support\CharacterIcons::classOnly($classId) ?>
                <span style="color: <?= Http::escape($color) ?>"><?= Http::escape($className) ?></span>
              </td>
              <td class="ranking-value">
                <?= Http::escape($row['ranking_value'] ?? '') ?>
                <?php if (in_array($metric, ['arena2','arena3','arena5'], true) && isset($row['maxMMR'])): ?>
                  <small class="ranking-value-note">Máximo histórico: <?= number_format((int) $row['maxMMR']) ?> MMR</small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="ranking-footnote">Top <?= count($rows) ?> · <?= Http::escape($rankingConfig['title'] ?? 'Ranking') ?></p>
  <?php endif; ?>
</section>

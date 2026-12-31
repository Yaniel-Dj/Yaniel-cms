<?php
declare(strict_types=1);

use Yaniel\Core\Http;

$talentBuilds = is_array($talentBuilds ?? null) ? $talentBuilds : ['available' => false, 'specs' => [], 'message' => 'No hay datos de talentos disponibles.'];
$talentError = (string) ($talentError ?? '');
?>
<section class="armory-talents" aria-label="Talentos del personaje">
  <header class="armory-talents-heading">
    <div>
      <p class="armory-talents-eyebrow">CONFIGURACIÓN DEL PERSONAJE</p>
      <h2>Talentos del personaje</h2>
      <p>Árboles de talentos y glifos guardados en el reino.</p>
    </div>
    <?php if (!empty($talentBuilds['available'])): ?>
      <span class="armory-talents-total"><?= (int) ($talentBuilds['total_talents'] ?? 0) ?> talentos disponibles</span>
    <?php endif; ?>
  </header>

  <?php if ($talentError !== ''): ?>
    <p class="armory-talents-message is-error" role="alert"><?= Http::escape($talentError) ?></p>
  <?php elseif (empty($talentBuilds['available'])): ?>
    <p class="armory-talents-message"><?= Http::escape((string) ($talentBuilds['message'] ?? 'No se pudieron cargar los talentos.')) ?></p>
  <?php elseif (empty($talentBuilds['specs'])): ?>
    <p class="armory-talents-message">Este personaje todavía no tiene talentos asignados.</p>
  <?php else: ?>
    <?php if (count($talentBuilds['specs']) > 1): ?>
      <nav class="armory-spec-switch" role="group" aria-label="Cambiar especialización" data-armory-spec-controls hidden>
        <?php foreach ($talentBuilds['specs'] as $spec): ?>
          <?php $specIndex = (int) ($spec['index'] ?? 0); ?>
          <button
            type="button"
            class="armory-spec-switch-button<?= !empty($spec['active']) ? ' is-active' : '' ?>"
            data-armory-spec-switch="<?= $specIndex ?>"
            aria-pressed="<?= !empty($spec['active']) ? 'true' : 'false' ?>"
            aria-label="<?= Http::escape((string) $spec['label']) ?>"
          ><?= Http::escape((string) $spec['label']) ?></button>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <?php foreach ($talentBuilds['specs'] as $spec): ?>
      <section class="armory-talent-spec" data-armory-spec-panel="<?= (int) ($spec['index'] ?? 0) ?>">
        <header class="armory-spec-heading">
          <div>
            <h3><?= Http::escape((string) $spec['label']) ?><?php if (!empty($spec['active'])): ?> <span class="armory-active-label">Activa</span><?php endif; ?></h3>
            <p>
              <?= (int) $spec['points'] ?> puntos gastados
              <?php if (!empty($spec['dominant_tree']['name']) && (int) $spec['dominant_tree']['points'] > 0): ?>
                · Especialización principal: <?= Http::escape((string) $spec['dominant_tree']['name']) ?>
              <?php endif; ?>
            </p>
          </div>
        </header>

        <div class="armory-talent-trees">
          <?php foreach ($spec['trees'] as $tree): ?>
            <article class="armory-talent-tree">
              <header class="armory-tree-heading">
                <h4><?= Http::escape((string) $tree['name']) ?></h4>
                <span><?= (int) $tree['points'] ?> puntos</span>
              </header>
              <div class="armory-tree-grid" aria-label="Talentos de <?= Http::escape((string) $tree['name']) ?>">
                <?php foreach ($tree['talents'] as $talent): ?>
                  <?php
                    $rank = (int) $talent['rank'];
                    $maxRank = (int) $talent['max'];
                    $tooltip = (string) $talent['name'] . ' (' . $rank . '/' . $maxRank . ')';
                    if ($rank > 0 && (string) $talent['description'] !== '') $tooltip .= ' — ' . (string) $talent['description'];
                  ?>
                  <div
                    class="armory-talent-node <?= $rank > 0 ? 'is-selected' : 'is-empty' ?>"
                    style="grid-column:<?= (int) $talent['col'] ?>;grid-row:<?= (int) $talent['row'] ?>;"
                    title="<?= Http::escape($tooltip) ?>"
                    data-armory-tooltip="<?= Http::escape($tooltip) ?>"
                    tabindex="0"
                    role="img"
                    aria-label="<?= Http::escape($tooltip) ?>"
                  >
                    <img src="<?= Http::escape((string) $talent['icon']) ?>" alt="" loading="lazy">
                    <span class="armory-talent-rank"><?= $rank ?>/<?= $maxRank ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <section class="armory-glyph-section" aria-label="Glifos de la especialización">
          <?php foreach (['major' => 'Glifos sublimes', 'minor' => 'Glifos menores'] as $type => $heading): ?>
            <div class="armory-glyph-group">
              <h4><?= Http::escape($heading) ?></h4>
              <div class="armory-glyph-list">
                <?php foreach ($spec['glyphs'][$type] as $slot): ?>
                  <?php $glyph = $slot['glyph']; ?>
                  <div class="armory-glyph <?= $glyph !== null ? 'has-glyph' : 'is-empty' ?>">
                    <?php if ($glyph !== null): ?>
                      <img src="<?= Http::escape((string) $glyph['icon']) ?>" alt="" loading="lazy">
                      <span>
                        <strong><?= Http::escape((string) $glyph['name']) ?></strong>
                        <?php if ((string) $glyph['effect'] !== ''): ?>
                          <small><?= Http::escape((string) $glyph['effect']) ?></small>
                        <?php endif; ?>
                      </span>
                    <?php else: ?>
                      <span class="armory-glyph-placeholder">Espacio <?= (int) $slot['slot'] ?> vacío</span>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </section>
      </section>
    <?php endforeach; ?>
    <?php if (array_sum(array_map(static fn(array $spec): int => (int) $spec['points'], $talentBuilds['specs'])) === 0): ?>
      <p class="armory-talents-message">No se han encontrado puntos de talento gastados para este personaje.</p>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php
declare(strict_types=1);

use Yaniel\Core\Http;

$petCollection = $petCollection ?? ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
$petItems = $petCollection['items'] ?? [];
$petCounts = $petCollection['counts'] ?? ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0];
$categoryNames = ['companion' => 'Compañía', 'dragon' => 'Dragón', 'mechanical' => 'Mecánica', 'seasonal' => 'Festiva'];
$sourceNames = ['vendor' => 'Vendedor', 'quest' => 'Misión', 'dungeon' => 'Mazmorra', 'raid' => 'Banda', 'rare' => 'Criatura poco común', 'crafted' => 'Profesión', 'pvp' => 'JcJ', 'achievement' => 'Logro', 'class' => 'Clase', 'container' => 'Botín / contenedor'];
$factionNames = ['alliance' => 'Alianza', 'horde' => 'Horda', 'both' => 'Ambas facciones'];
?>
<section class="mount-collection" aria-label="Colección de mascotas">
  <?php if (($petError ?? '') !== ''): ?>
    <div class="armory-error" role="alert"><?= Http::escape($petError) ?></div>
  <?php else: ?>
    <header class="mount-collection-header">
      <div><span class="mount-eyebrow">WOTLK 3.3.5A · GUÍA Y COLECCIÓN</span><h2>Colección de mascotas</h2><p>Consulta cómo conseguir cada mascota de compañía y cuáles conoce este personaje.</p></div>
      <div class="mount-progress-percent"><?= (int) ($petCounts['percent'] ?? 0) ?>%</div>
    </header>
    <div class="mount-progress-track" role="progressbar" aria-valuenow="<?= (int) ($petCounts['percent'] ?? 0) ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Progreso de colección de mascotas"><span style="width:<?= (int) ($petCounts['percent'] ?? 0) ?>%"></span></div>
    <div class="mount-collection-stats">
      <article><span>Conseguidas</span><strong><?= number_format((int) ($petCounts['owned'] ?? 0)) ?></strong></article>
      <article><span>Pendientes</span><strong><?= number_format((int) ($petCounts['missing'] ?? 0)) ?></strong></article>
      <article><span>Catálogo</span><strong><?= number_format((int) ($petCounts['total'] ?? 0)) ?></strong></article>
    </div>
    <div class="mount-collection-toolbar">
      <label><span>Buscar mascota</span><input type="search" id="mount-search" placeholder="Nombre de mascota..." autocomplete="off"></label>
      <label><span>Estado</span><select id="mount-status"><option value="all">Todas</option><option value="owned">Conseguidas</option><option value="missing">Pendientes</option></select></label>
      <label><span>Tipo de mascota</span><select id="mount-type"><option value="all">Todos los tipos</option><?php foreach ($categoryNames as $key => $label): ?><option value="<?= Http::escape($key) ?>"><?= Http::escape($label) ?></option><?php endforeach; ?></select></label>
      <span class="mount-visible-count" id="mount-visible-count" aria-live="polite"><?= count($petItems) ?> mostradas</span>
    </div>
    <?php if (!$petItems): ?>
      <div class="vacio-msg">El catálogo local de mascotas está vacío o no disponible.</div>
    <?php else: ?>
      <div class="mount-collection-grid" id="mount-collection-grid">
        <?php foreach ($petItems as $pet): ?>
          <?php
          $owned = !empty($pet['owned']);
          $category = in_array(($pet['category'] ?? ''), ['companion','dragon','mechanical','seasonal'], true) ? $pet['category'] : 'companion';
          $name = (string) ($pet['name_es'] ?? '');
          $spellIds = array_values(array_filter(array_map('intval', (array) ($pet['owned_spell_ids'] ?? $pet['spell_ids'] ?? []))));
          $spellId = (int) ($spellIds[0] ?? 0);
          $source = (string) ($pet['source_type'] ?? '');
          $faction = (string) ($pet['faction'] ?? '');
          $classProfession = trim((string) ($pet['class'] ?? '') . ' ' . (string) ($pet['profession'] ?? ''));
          $itemEntries = array_values(array_filter(array_map('intval', (array) ($pet['item_entries'] ?? []))));
          ?>
          <article class="mount-collection-card <?= $owned ? 'is-owned' : 'is-missing' ?>" data-mount-card data-mount-name="<?= Http::escape(function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name)) ?>" data-mount-type="<?= Http::escape($category) ?>" data-mount-status="<?= $owned ? 'owned' : 'missing' ?>">
            <button type="button" class="mount-detail-trigger" data-mount-detail aria-label="Ver ficha de <?= Http::escape($name) ?>">
              <span class="mount-collection-art"><img src="/assets/images/pets/companion.svg" alt="" loading="lazy"><?php if ($owned): ?><span class="mount-owned-check" title="Conseguida">✓</span><?php else: ?><span class="mount-missing-lock" aria-hidden="true">◇</span><?php endif; ?></span>
              <span class="mount-collection-info"><strong><?= Http::escape($name) ?></strong><span class="mount-collection-meta"><span><?= Http::escape($categoryNames[$category]) ?></span><span><?= $owned ? 'Conseguida' : 'Pendiente' ?></span></span><small>Hechizo #<?= $spellId ?></small><em>Ver ficha completa ↗</em></span>
            </button>
            <template data-mount-detail-content>
              <h3><?= Http::escape($name) ?></h3>
              <p><?= Http::escape((string) ($pet['description'] ?? '')) ?: 'Mascota de compañía de WotLK 3.3.5a. Los datos de obtención se completan a partir de la base de datos world cuando están disponibles.' ?></p>
              <dl>
                <div><dt>Tipo</dt><dd><?= Http::escape($categoryNames[$category]) ?></dd></div>
                <div><dt>Velocidad</dt><dd>No aplica · mascota de compañía</dd></div>
                <div><dt>Nivel requerido</dt><dd><?= !empty($pet['required_level']) ? (int) $pet['required_level'] : 'No indicado en el objeto' ?></dd></div>
                <div><dt>Habilidad de equitación</dt><dd>No aplica</dd></div>
                <div><dt>Facción</dt><dd><?= Http::escape($factionNames[$faction] ?? 'No especificada') ?></dd></div>
                <div><dt>Obtención</dt><dd><?= Http::escape($sourceNames[$source] ?? 'Por verificar') ?></dd></div>
                <div><dt>Vendedor / jefe / NPC</dt><dd><?= Http::escape((string) ($pet['source_name'] ?? '')) ?: 'Por verificar' ?></dd></div>
                <div><dt>Zona / ubicación</dt><dd><?= Http::escape((string) ($pet['location'] ?? '')) ?: 'Por verificar' ?></dd></div>
                <div><dt>Reputación</dt><dd><?= Http::escape((string) ($pet['reputation'] ?? '')) ?: 'Sin requisito confirmado' ?></dd></div>
                <div><dt>Probabilidad de botín</dt><dd><?= Http::escape((string) ($pet['drop_chance'] ?? '')) ?: 'Por verificar' ?></dd></div>
                <div><dt>Clase / profesión</dt><dd><?= Http::escape($classProfession) ?: 'No indicada' ?></dd></div>
                <div><dt>Hechizo</dt><dd><?= $spellId > 0 ? '#' . $spellId : 'No identificado' ?></dd></div>
                <div><dt>Objeto de aprendizaje</dt><dd><?= $itemEntries ? '#' . implode(', #', $itemEntries) : 'No identificado' ?></dd></div>
              </dl>
              <?php if (!empty($pet['source_detail'])): ?><p><?= Http::escape((string) $pet['source_detail']) ?></p><?php endif; ?>
            </template>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="mount-no-filter-results vacio-msg" id="mount-no-filter-results" hidden>No hay mascotas que coincidan con esos filtros.</div>
      <p class="mount-data-note">Las fichas usan los datos de objetos, vendedores, botines y NPC presentes en la base de datos world del reino. Los datos no presentes en esa versión se dejan indicados como pendientes de confirmar.</p>
      <dialog class="mount-detail-dialog" id="mount-detail-dialog" aria-labelledby="mount-detail-title"><div class="mount-detail-dialog-inner"><button type="button" class="mount-detail-close" data-mount-close aria-label="Cerrar">×</button><div id="mount-detail-body"></div></div></dialog>
    <?php endif; ?>
  <?php endif; ?>
</section>

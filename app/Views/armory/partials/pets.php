<?php
declare(strict_types=1);

use Yaniel\\Core\\Http;

$petCollection = $petCollection ?? ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
$petItems = $petCollection['items'] ?? [];
$petCounts = $petCollection['counts'] ?? ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0];
$categoryNames = ['companion' => 'Compañía', 'dragon' => 'Dragón', 'mechanical' => 'Mecánica', 'seasonal' => 'Festiva'];
?>
<section class="mount-collection" aria-label="Colección de mascotas">
  <?php if (($petError ?? '') !== ''): ?>
    <div class="armory-error" role="alert"><?= Http::escape($petError) ?></div>
  <?php else: ?>
    <header class="mount-collection-header">
      <div><span class="mount-eyebrow">COLECCIÓN DEL PERSONAJE</span><h2>Colección de mascotas</h2><p>Mascotas de compañía no combatientes aprendidas por este personaje.</p></div>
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
          <?php $owned = !empty($pet['owned']); $category = in_array(($pet['category'] ?? ''), ['companion','dragon','mechanical','seasonal'], true) ? $pet['category'] : 'companion'; $name = (string) ($pet['name_es'] ?? ''); $spellId = (int) (($pet['owned_spell_ids'][0] ?? $pet['spell_ids'][0] ?? 0)); ?>
          <article class="mount-collection-card <?= $owned ? 'is-owned' : 'is-missing' ?>" data-mount-card data-mount-name="<?= Http::escape(function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name)) ?>" data-mount-type="<?= Http::escape($category) ?>" data-mount-status="<?= $owned ? 'owned' : 'missing' ?>">
            <div class="mount-collection-art"><img src="/assets/images/pets/companion.svg" alt="" loading="lazy"><?php if ($owned): ?><span class="mount-owned-check" title="Conseguida">✓</span><?php else: ?><span class="mount-missing-lock" aria-hidden="true">◇</span><?php endif; ?></div>
            <div class="mount-collection-info"><h3><?= Http::escape($name) ?></h3><div class="mount-collection-meta"><span><?= Http::escape($categoryNames[$category]) ?></span><span><?= $owned ? 'Conseguida' : 'Pendiente' ?></span></div><small>Hechizo #<?= $spellId ?></small></div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="mount-no-filter-results vacio-msg" id="mount-no-filter-results" hidden>No hay mascotas que coincidan con esos filtros.</div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php
declare(strict_types=1);

use Yaniel\Core\Http;

$mountCollection = $mountCollection ?? ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
$mountItems = $mountCollection['items'] ?? [];
$mountCounts = $mountCollection['counts'] ?? ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0];
$typeNames = [
    'ground' => 'Terrestre',
    'flying' => 'Voladora',
    'aquatic' => 'Acuática',
];
?>
<section class="mount-collection" aria-label="<?= 'Colección de monturas' ?>">
  <?php if (($mountError ?? '') !== ''): ?>
    <div class="armory-error" role="alert"><?= Http::escape($mountError) ?></div>
  <?php else: ?>
    <header class="mount-collection-header">
      <div>
        <span class="mount-eyebrow"><?= 'COLECCIÓN DEL PERSONAJE' ?></span>
        <h2><?= 'Colección de monturas' ?></h2>
        <p><?= 'Monturas aprendidas por este personaje, consultadas directamente en la base local del reino.' ?></p>
      </div>
      <div class="mount-progress-percent"><?= (int) ($mountCounts['percent'] ?? 0) ?>%</div>
    </header>

    <div class="mount-progress-track" role="progressbar" aria-valuenow="<?= (int) ($mountCounts['percent'] ?? 0) ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= 'Progreso de colección de monturas' ?>">
      <span style="width:<?= (int) ($mountCounts['percent'] ?? 0) ?>%"></span>
    </div>

    <div class="mount-collection-stats">
      <article><span><?= 'Conseguidas' ?></span><strong><?= number_format((int) ($mountCounts['owned'] ?? 0)) ?></strong></article>
      <article><span><?= 'Pendientes' ?></span><strong><?= number_format((int) ($mountCounts['missing'] ?? 0)) ?></strong></article>
      <article><span><?= 'Catálogo' ?></span><strong><?= number_format((int) ($mountCounts['total'] ?? 0)) ?></strong></article>
    </div>

    <p class="mount-catalog-reference">
      Referencia de WotLK 3.3.5: <strong>195 monturas obtenibles</strong>, según el catálogo de Legacy of Warcraft.
      El contador de colección de arriba sigue usando las entradas del catálogo local de Yaniel CMS.
      <a href="https://legacyofwarcraft.com/db/wrath/items/mounts.html" target="_blank" rel="noopener noreferrer">Consultar fuente</a>.
    </p>

    <div class="mount-collection-toolbar">
      <label class="mount-search-label">
        <span><?= 'Buscar montura' ?></span>
        <input type="search" id="mount-search" placeholder="<?= 'Nombre de montura...' ?>" autocomplete="off">
      </label>
      <label>
        <span><?= 'Estado' ?></span>
        <select id="mount-status">
          <option value="all"><?= 'Todas' ?></option>
          <option value="owned"><?= 'Conseguidas' ?></option>
          <option value="missing"><?= 'Pendientes' ?></option>
        </select>
      </label>
      <label>
        <span><?= 'Tipo de montura' ?></span>
        <select id="mount-type">
          <option value="all"><?= 'Todos los tipos' ?></option>
          <option value="ground"><?= $typeNames['ground'] ?></option>
          <option value="flying"><?= $typeNames['flying'] ?></option>
          <option value="aquatic"><?= $typeNames['aquatic'] ?></option>
        </select>
      </label>
      <span class="mount-visible-count" id="mount-visible-count" aria-live="polite"><?= count($mountItems) ?> <?= 'mostradas' ?></span>
    </div>

    <?php if (!$mountItems): ?>
      <div class="vacio-msg"><?= 'El catálogo local de monturas está vacío o no disponible.' ?></div>
    <?php else: ?>
      <div class="mount-collection-grid" id="mount-collection-grid">
        <?php foreach ($mountItems as $mount): ?>
          <?php
            $owned = !empty($mount['owned']);
            $type = in_array(($mount['type'] ?? ''), ['ground', 'flying', 'aquatic'], true) ? $mount['type'] : 'ground';
            $name = (string) ($mount['name_es'] ?? '');
            $spellId = (int) (($mount['owned_spell_ids'][0] ?? $mount['spell_ids'][0] ?? 0));
          ?>
          <article class="mount-collection-card <?= $owned ? 'is-owned' : 'is-missing' ?>"
            data-mount-card
            data-mount-name="<?= Http::escape(function_exists('mb_strtolower') ? mb_strtolower((string) $name, 'UTF-8') : strtolower((string) $name)) ?>"
            data-mount-type="<?= Http::escape($type) ?>"
            data-mount-status="<?= $owned ? 'owned' : 'missing' ?>">
            <div class="mount-collection-art <?= Http::escape($type) ?>">
              <?php $mountImage=(string)($mount['image']??''); $mountImageFile=basename($mountImage); $hasMountImage=$mountImageFile!=='' && $mountImageFile===$mountImage && is_file(YANIEL_ROOT.'/uploads/monturas/'.$mountImageFile); ?>
              <?php if($hasMountImage): ?><img src="/uploads/monturas/<?= rawurlencode($mountImageFile) ?>" alt="<?= Http::escape($name) ?>" loading="lazy"><?php else: ?><img src="/assets/images/mounts/<?= Http::escape($type) ?>.svg" alt="" loading="lazy"><?php endif; ?>
              <?php if ($owned): ?><span class="mount-owned-check" title="<?= 'Conseguida' ?>">✓</span><?php else: ?><span class="mount-missing-lock" aria-hidden="true">◇</span><?php endif; ?>
            </div>
            <div class="mount-collection-info">
              <h3><?= Http::escape($name) ?></h3>
              <div class="mount-collection-meta">
                <span><?= Http::escape($typeNames[$type]) ?></span>
                <span><?= $owned ? ('Conseguida') : ('Pendiente') ?></span>
              </div>
              <small><?= 'Hechizo' ?> #<?= $spellId ?></small>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="mount-no-filter-results vacio-msg" id="mount-no-filter-results" hidden><?= 'No hay monturas que coincidan con esos filtros.' ?></div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php
declare(strict_types=1);

use Yaniel\Core\Http;

$mountCollection = $mountCollection ?? ['items' => [], 'counts' => ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0]];
$mountItems = $mountCollection['items'] ?? [];
$mountCounts = $mountCollection['counts'] ?? ['total' => 0, 'owned' => 0, 'missing' => 0, 'percent' => 0];
$isEnglish = \Yaniel\Core\Translator::lang() === 'en';
$typeNames = [
    'ground' => $isEnglish ? 'Ground' : 'Terrestre',
    'flying' => $isEnglish ? 'Flying' : 'Voladora',
    'aquatic' => $isEnglish ? 'Aquatic' : 'Acuática',
];
?>
<section class="mount-collection" aria-label="<?= $isEnglish ? 'Mount collection' : 'Colección de monturas' ?>">
  <?php if (($mountError ?? '') !== ''): ?>
    <div class="armory-error" role="alert"><?= Http::escape($mountError) ?></div>
  <?php else: ?>
    <header class="mount-collection-header">
      <div>
        <span class="mount-eyebrow"><?= $isEnglish ? 'CHARACTER COLLECTION' : 'COLECCIÓN DEL PERSONAJE' ?></span>
        <h2><?= $isEnglish ? 'Mounts' : 'Colección de monturas' ?></h2>
        <p><?= $isEnglish ? 'Mounts learned by this character, read directly from the local realm database.' : 'Monturas aprendidas por este personaje, consultadas directamente en la base local del reino.' ?></p>
      </div>
      <div class="mount-progress-percent"><?= (int) ($mountCounts['percent'] ?? 0) ?>%</div>
    </header>

    <div class="mount-progress-track" role="progressbar" aria-valuenow="<?= (int) ($mountCounts['percent'] ?? 0) ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= $isEnglish ? 'Mount collection completion' : 'Progreso de colección de monturas' ?>">
      <span style="width:<?= (int) ($mountCounts['percent'] ?? 0) ?>%"></span>
    </div>

    <div class="mount-collection-stats">
      <article><span><?= $isEnglish ? 'Collected' : 'Conseguidas' ?></span><strong><?= number_format((int) ($mountCounts['owned'] ?? 0)) ?></strong></article>
      <article><span><?= $isEnglish ? 'Not collected' : 'Pendientes' ?></span><strong><?= number_format((int) ($mountCounts['missing'] ?? 0)) ?></strong></article>
      <article><span><?= $isEnglish ? 'Catalogue' : 'Catálogo' ?></span><strong><?= number_format((int) ($mountCounts['total'] ?? 0)) ?></strong></article>
    </div>

    <div class="mount-collection-toolbar">
      <label class="mount-search-label">
        <span><?= $isEnglish ? 'Search mount' : 'Buscar montura' ?></span>
        <input type="search" id="mount-search" placeholder="<?= $isEnglish ? 'Mount name...' : 'Nombre de montura...' ?>" autocomplete="off">
      </label>
      <label>
        <span><?= $isEnglish ? 'Collection status' : 'Estado' ?></span>
        <select id="mount-status">
          <option value="all"><?= $isEnglish ? 'All mounts' : 'Todas' ?></option>
          <option value="owned"><?= $isEnglish ? 'Collected' : 'Conseguidas' ?></option>
          <option value="missing"><?= $isEnglish ? 'Not collected' : 'Pendientes' ?></option>
        </select>
      </label>
      <label>
        <span><?= $isEnglish ? 'Mount type' : 'Tipo de montura' ?></span>
        <select id="mount-type">
          <option value="all"><?= $isEnglish ? 'All types' : 'Todos los tipos' ?></option>
          <option value="ground"><?= $typeNames['ground'] ?></option>
          <option value="flying"><?= $typeNames['flying'] ?></option>
          <option value="aquatic"><?= $typeNames['aquatic'] ?></option>
        </select>
      </label>
      <span class="mount-visible-count" id="mount-visible-count" aria-live="polite"><?= count($mountItems) ?> <?= $isEnglish ? 'shown' : 'mostradas' ?></span>
    </div>

    <?php if (!$mountItems): ?>
      <div class="vacio-msg"><?= $isEnglish ? 'The local mount catalogue is empty or unavailable.' : 'El catálogo local de monturas está vacío o no disponible.' ?></div>
    <?php else: ?>
      <div class="mount-collection-grid" id="mount-collection-grid">
        <?php foreach ($mountItems as $mount): ?>
          <?php
            $owned = !empty($mount['owned']);
            $type = in_array(($mount['type'] ?? ''), ['ground', 'flying', 'aquatic'], true) ? $mount['type'] : 'ground';
            $name = $isEnglish ? ($mount['name_en'] ?? $mount['name_es']) : ($mount['name_es'] ?? $mount['name_en']);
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
              <?php if ($owned): ?><span class="mount-owned-check" title="<?= $isEnglish ? 'Collected' : 'Conseguida' ?>">✓</span><?php else: ?><span class="mount-missing-lock" aria-hidden="true">◇</span><?php endif; ?>
            </div>
            <div class="mount-collection-info">
              <h3><?= Http::escape($name) ?></h3>
              <div class="mount-collection-meta">
                <span><?= Http::escape($typeNames[$type]) ?></span>
                <span><?= $owned ? ($isEnglish ? 'Collected' : 'Conseguida') : ($isEnglish ? 'Not collected' : 'Pendiente') ?></span>
              </div>
              <small><?= $isEnglish ? 'Spell' : 'Hechizo' ?> #<?= $spellId ?></small>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="mount-no-filter-results vacio-msg" id="mount-no-filter-results" hidden><?= $isEnglish ? 'No mounts match these filters.' : 'No hay monturas que coincidan con esos filtros.' ?></div>
    <?php endif; ?>
  <?php endif; ?>
</section>

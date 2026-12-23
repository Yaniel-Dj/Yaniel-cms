<?php use Yaniel\Core\Http; ?>
<section class="page-heading">
  <div class="eyebrow">CENTRO DE GUÍAS · WOTLK 3.3.5a</div>
  <h1>Guías de profesiones</h1>
  <p>Consulta la progresión de cada profesión del nivel 1 al 450, con zonas recomendadas y consejos para avanzar.</p>
  <a class="button button-small" href="/guias">← Volver a Guías</a>
</section>

<?php
$guideProfessionIcons = [
    'alquimia' => 'IMG_3899.webp',
    'herreria' => 'IMG_3900.webp',
    'inscripcion' => 'IMG_3901.webp',
    'ingenieria' => 'IMG_3902.webp',
    'herboristeria' => 'IMG_3903.webp',
    'mineria' => 'IMG_3904.webp',
    'sastreria' => 'IMG_3906.webp',
    'joyeria' => 'IMG_3905.webp',
    'primeros_auxilios' => 'IMG_3908.webp',
    'peleteria' => 'IMG_3911.jpeg',
    'desuello' => 'IMG_3912.jpeg',
    'cocina' => 'IMG_3907.webp',
    'pesca' => 'IMG_3909.webp',
];
?>

<?php if (!empty($guides)): ?>
<nav class="guide-nav" aria-label="Ir a una profesión">
<?php foreach ($guides as $guide): ?>
  <?php $guideIconFile = $guideProfessionIcons[$guide['slug'] ?? ''] ?? null; ?>
  <a href="#<?= Http::escape($guide['slug']) ?>">
    <?php if ($guideIconFile !== null): ?>
      <img class="guide-icon-image guide-nav-icon" src="/assets/img/profesiones/<?= Http::escape($guideIconFile) ?>" alt="" width="24" height="24" loading="lazy" decoding="async">
    <?php else: ?>
      <span class="guide-icon guide-nav-fallback" aria-hidden="true"><?= Http::escape($guide['icono'] ?? '✦') ?></span>
    <?php endif; ?>
    <span><?= Http::escape($guide['nombre']) ?></span>
  </a>
<?php endforeach; ?>
</nav>

<div class="guide-sections" id="profesiones">
<?php foreach ($guides as $guide): ?>
<?php $guideIconFile = $guideProfessionIcons[$guide['slug'] ?? ''] ?? null; ?>
<section class="panel guide-panel" id="<?= Http::escape($guide['slug']) ?>" style="--guide-accent:<?= Http::escape($guide['color'] ?? '#c9a64a') ?>">
  <header class="guide-title">
    <?php if ($guideIconFile !== null): ?>
      <img class="guide-icon-image guide-title-icon" src="/assets/img/profesiones/<?= Http::escape($guideIconFile) ?>" alt="" width="56" height="56" loading="lazy" decoding="async">
    <?php else: ?>
      <span class="guide-icon"><?= Http::escape($guide['icono'] ?? '✦') ?></span>
    <?php endif; ?>
    <div><div class="eyebrow">PROFESIÓN</div><h2><?= Http::escape($guide['nombre']) ?></h2><p>Progresión completa · 1–450</p></div>
  </header>
  <div class="guide-levels">
  <?php foreach (($guide['niveles'] ?? []) as $level): ?>
    <article class="guide-level">
      <div class="guide-range"><?= Http::escape($level['rango'] ?? '') ?></div>
      <div>
        <h3>Zona recomendada</h3><p><?= Http::escape($level['zonas'] ?? '') ?></p>
        <h3>Consejo</h3><p><?= Http::escape($level['consejo'] ?? '') ?></p>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty">Las guías de profesiones no están disponibles en este momento.</div>
<?php endif; ?>

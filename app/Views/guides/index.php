<?php use Yaniel\Core\Http; ?>
<section class="page-heading"><div class="eyebrow">PROGRESIÓN DE PROFESIONES · WOTLK 3.3.5a</div><h1>Guías de profesiones 1–450</h1><p>Rutas de farmeo, materiales recomendados y consejos para subir cada profesión en Rasganorte.</p></section>
<nav class="guide-nav" aria-label="Profesiones">
<?php foreach ($guides as $guide): ?><a href="#<?= Http::escape($guide['slug']) ?>"><?= Http::escape($guide['nombre']) ?></a><?php endforeach; ?>
</nav>
<div class="guide-sections">
<?php foreach ($guides as $guide): ?>
<section class="panel guide-panel" id="<?= Http::escape($guide['slug']) ?>" style="--guide-accent:<?= Http::escape($guide['color'] ?? '#c9a64a') ?>">
  <header class="guide-title"><span class="guide-icon"><?= Http::escape($guide['icono'] ?? '✦') ?></span><div><div class="eyebrow">PROFESIÓN</div><h2><?= Http::escape($guide['nombre']) ?></h2><p>Progresión completa · 1–450</p></div></header>
  <div class="guide-levels">
  <?php foreach (($guide['niveles'] ?? []) as $level): ?>
    <article class="guide-level"><div class="guide-range"><?= Http::escape($level['rango'] ?? '') ?></div><div><h3>Zona recomendada</h3><p><?= Http::escape($level['zonas'] ?? '') ?></p><h3>Consejo</h3><p><?= Http::escape($level['consejo'] ?? '') ?></p></div></article>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
</div>

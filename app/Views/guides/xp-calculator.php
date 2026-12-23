<?php use Yaniel\Core\Http; ?>
<section class="page-heading xp-page-heading">
  <div class="eyebrow">HERRAMIENTAS · WOTLK 3.3.5a</div>
  <h1>Calculador de XP</h1>
  <p>Calcula cuánta experiencia necesitas para alcanzar cualquier nivel hasta 80. Introduce tu progreso actual y elige tu objetivo.</p>
</section>
<div class="xp-calculator panel" data-xp-calculator>
  <div class="xp-form-grid">
    <label class="xp-field"><span>Tu nivel actual</span><input type="number" min="1" max="80" step="1" value="1" data-xp-level inputmode="numeric"></label>
    <label class="xp-field"><span>XP acumulada en este nivel</span><input type="number" min="0" step="1" value="0" data-xp-current inputmode="numeric"></label>
    <label class="xp-field"><span>Nivel objetivo</span><select data-xp-target aria-label="Nivel objetivo"></select></label>
  </div>
  <p class="xp-validation" data-xp-error role="status" aria-live="polite"></p>
  <div class="xp-results" aria-live="polite">
    <article class="xp-result xp-result-primary"><span>XP que te falta para el nivel 80</span><strong data-xp-to-80>24.067.200</strong></article>
    <article class="xp-result"><span>XP que te falta para tu objetivo</span><strong data-xp-to-target>24.067.200</strong></article>
    <article class="xp-result"><span>Niveles que faltan hasta tu objetivo</span><strong data-xp-levels>79</strong><small data-xp-levels-range>1 → 80</small></article>
    <article class="xp-result"><span>Progreso del nivel actual</span><strong data-xp-progress-label>0 / 400 XP</strong><div class="xp-progress-track"><span data-xp-progress-bar></span></div></article>
  </div>
  <section class="xp-total-progress" aria-label="Progreso total hasta nivel 80">
    <div class="xp-total-progress-heading"><div><div class="eyebrow">PROGRESO DEL PERSONAJE</div><h2>Experiencia total hasta nivel 80</h2></div><strong data-xp-total-progress-label>0,00%</strong></div>
    <div class="xp-progress-track xp-progress-track-large"><span data-xp-total-progress-bar></span></div>
    <div class="xp-total-progress-legend">
      <span><i class="xp-legend-dot xp-legend-earned"></i><span data-xp-earned>0 XP conseguidos</span></span>
      <span><i class="xp-legend-dot xp-legend-remaining"></i><span data-xp-remaining>24.067.200 XP restantes</span></span>
    </div>
  </section>
  <div class="xp-table-heading"><div><div class="eyebrow">PROGRESIÓN COMPLETA</div><h2>Experiencia por nivel</h2><p>XP necesaria para subir cada nivel y experiencia total acumulada hasta ese punto.</p></div><button type="button" class="xp-reset" data-xp-reset>Restablecer</button></div>
  <div class="xp-table-wrap"><table class="xp-table"><thead><tr><th>Nivel</th><th>XP para subir</th><th>XP total acumulada</th></tr></thead><tbody data-xp-rows></tbody></table></div>
  <p class="xp-note">Valores de experiencia de World of Warcraft: Wrath of the Lich King. La experiencia obtenida por misiones, enemigos y descanso depende de tu actividad dentro del juego.</p>
</div>
<nav class="xp-back-nav"><a href="/guias">← Volver a Guías</a></nav>

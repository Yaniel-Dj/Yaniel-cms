<?php
declare(strict_types=1);
?>
<section class="talent-calculator" id="yaniel-talent-calculator" data-data-url="/assets/data/wotlk-talent-data.json">
<header class="talent-hero"><div><span class="talent-eyebrow">YANIEL CMS · WRATH OF THE LICH KING</span><h1>Calculador de talentos</h1><p>Planifica tu build para World of Warcraft 3.3.5a.</p></div><div class="talent-level-control"><label for="talent-level">Nivel del personaje</label><select id="talent-level"><option value="80" selected>80</option><option value="79">79</option><option value="70">70</option><option value="60">60</option><option value="10">10</option></select></div></header>
<div class="talent-class-picker" id="talent-class-picker" aria-label="Seleccionar clase"></div>
<div class="talent-toolbar"><div class="talent-points"><strong id="talent-spent">0</strong><span> / <b id="talent-available">71</b> puntos utilizados</span></div><div class="talent-actions"><button type="button" class="talent-btn" id="talent-reset-tree">Reiniciar árbol</button><button type="button" class="talent-btn" id="talent-reset-all">Reiniciar todo</button><button type="button" class="talent-btn talent-btn-primary" id="talent-share">Copiar build</button></div></div>
<div class="talent-status" id="talent-status" role="status" aria-live="polite">Selecciona una clase para comenzar.</div><div class="talent-trees" id="talent-trees"></div>
<aside class="talent-detail" id="talent-detail"><div class="talent-detail-icon">✦</div><div><strong>Detalles del talento</strong><p>Selecciona un talento para consultar sus rangos y requisitos.</p></div></aside><p class="talent-footnote">Calculador independiente de Yaniel CMS. Los iconos se cargan desde los recursos locales de esta instalación.</p>
</section>
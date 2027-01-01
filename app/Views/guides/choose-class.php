<?php use Yaniel\Core\Http; ?>
<section class="page-heading">
  <div class="eyebrow">CENTRO DE GUÍAS · WOTLK 3.3.5a</div>
  <h1>Elegir una clase</h1>
  <p>Compara las diez clases de Wrath of the Lich King según su función, armadura, especializaciones y habilidades. Usa los filtros para encontrar el estilo de juego que buscas.</p>
  <a class="button button-small" href="/guias">← Volver a Guías</a>
</section>

<?php
$classes = [
  ['id'=>'warrior','name'=>'Guerrero','mark'=>'⚔','roles'=>['tank','damage'],'roleNames'=>['Tanque','Daño'],'armor'=>'plate','armorName'=>'Placas · Escudo','specs'=>'Armas · Furia · Protección','races'=>'Humano, Enano, Elfo de la noche, Gnomo, Draenei, Orco, No-muerto, Tauren, Trol','traits'=>[],'summary'=>'Combatiente cuerpo a cuerpo que domina las armas y puede proteger al grupo con escudo.','color'=>'#c69b6d'],
  ['id'=>'paladin','name'=>'Paladín','mark'=>'✦','roles'=>['tank','healer','damage'],'roleNames'=>['Tanque','Sanador','Daño'],'armor'=>'plate','armorName'=>'Placas · Escudo','specs'=>'Sagrado · Protección · Reprensión','races'=>'Humano, Enano, Draenei, Elfo de sangre','traits'=>['resurrect'],'summary'=>'Guerrero sagrado capaz de proteger, sanar y combatir con poder de la Luz.','color'=>'#f48cba'],
  ['id'=>'hunter','name'=>'Cazador','mark'=>'➶','roles'=>['damage'],'roleNames'=>['Daño'],'armor'=>'mail','armorName'=>'Malla','specs'=>'Bestias · Puntería · Supervivencia','races'=>'Enano, Elfo de la noche, Draenei, Orco, Tauren, Trol, Elfo de sangre','traits'=>['pet'],'summary'=>'Especialista a distancia que combate junto a una mascota domada.','color'=>'#aad372'],
  ['id'=>'rogue','name'=>'Pícaro','mark'=>'☠','roles'=>['damage'],'roleNames'=>['Daño'],'armor'=>'leather','armorName'=>'Cuero','specs'=>'Asesinato · Combate · Sutileza','races'=>'Humano, Enano, Elfo de la noche, Gnomo, Orco, No-muerto, Trol, Elfo de sangre','traits'=>['stealth'],'summary'=>'Atacante sigiloso que utiliza energía, venenos y golpes precisos.','color'=>'#fff468'],
  ['id'=>'priest','name'=>'Sacerdote','mark'=>'✚','roles'=>['healer','damage'],'roleNames'=>['Sanador','Daño'],'armor'=>'cloth','armorName'=>'Tela','specs'=>'Disciplina · Sagrado · Sombra','races'=>'Humano, Enano, Elfo de la noche, Draenei, No-muerto, Trol, Elfo de sangre','traits'=>['resurrect'],'summary'=>'Sanador versátil que también puede utilizar magia de las sombras para infligir daño.','color'=>'#ffffff'],
  ['id'=>'deathknight','name'=>'Caballero de la Muerte','mark'=>'☠','roles'=>['tank','damage'],'roleNames'=>['Tanque','Daño'],'armor'=>'plate','armorName'=>'Placas','specs'=>'Sangre · Escarcha · Profano','races'=>'Humano, Enano, Elfo de la noche, Gnomo, Draenei, Orco, No-muerto, Tauren, Trol, Elfo de sangre','traits'=>[],'summary'=>'Héroe caído que combina enfermedades, runas y poderes profanos.','color'=>'#c41e3a'],
  ['id'=>'shaman','name'=>'Chamán','mark'=>'ϟ','roles'=>['healer','damage'],'roleNames'=>['Sanador','Daño'],'armor'=>'mail','armorName'=>'Malla · Escudo','specs'=>'Elemental · Mejora · Restauración','races'=>'Draenei, Orco, Tauren, Trol','traits'=>['resurrect'],'summary'=>'Domina los elementos, fortalece a sus aliados y puede sanar al grupo.','color'=>'#0070dd'],
  ['id'=>'mage','name'=>'Mago','mark'=>'✧','roles'=>['damage'],'roleNames'=>['Daño'],'armor'=>'cloth','armorName'=>'Tela','specs'=>'Arcano · Fuego · Escarcha','races'=>'Humano, Gnomo, Draenei, No-muerto, Trol, Elfo de sangre','traits'=>[],'summary'=>'Lanzador de hechizos que controla los elementos y causa gran daño mágico.','color'=>'#3fc7eb'],
  ['id'=>'warlock','name'=>'Brujo','mark'=>'♨','roles'=>['damage'],'roleNames'=>['Daño'],'armor'=>'cloth','armorName'=>'Tela','specs'=>'Aflicción · Demonología · Destrucción','races'=>'Humano, Gnomo, Orco, No-muerto, Elfo de sangre','traits'=>['pet'],'summary'=>'Utiliza magia vil, maldiciones y demonios para debilitar y destruir enemigos.','color'=>'#8788ee'],
  ['id'=>'druid','name'=>'Druida','mark'=>'❀','roles'=>['tank','healer','damage'],'roleNames'=>['Tanque','Sanador','Daño'],'armor'=>'leather','armorName'=>'Cuero','specs'=>'Equilibrio · Combate feral · Restauración','races'=>'Elfo de la noche, Tauren','traits'=>['stealth','resurrect'],'summary'=>'Clase híbrida con formas animales para tanquear, sanar o hacer daño.','color'=>'#ff7c0a'],
];
$roleLabels = ['tank'=>'Tanque','healer'=>'Sanador','damage'=>'Daño'];
$armorLabels = ['cloth'=>'Tela','leather'=>'Cuero','mail'=>'Malla','plate'=>'Placas'];
?>
<section class="choose-class" data-class-guide>
  <div class="class-guide-toolbar">
    <label class="class-guide-search">
      <span>Buscar clase</span>
      <input type="search" data-class-search placeholder="Nombre, especialización o raza..." autocomplete="off">
    </label>
    <div class="class-guide-filter-group">
      <span>Rol</span>
      <div class="class-guide-filters" data-filter-group="role">
        <button type="button" class="class-guide-filter is-active" data-filter-value="all" aria-pressed="true">Todos</button>
        <?php foreach ($roleLabels as $key=>$label): ?>
          <button type="button" class="class-guide-filter" data-filter-value="<?= Http::escape($key) ?>" aria-pressed="false"><?= Http::escape($label) ?></button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="class-guide-filter-group">
      <span>Armadura</span>
      <div class="class-guide-filters" data-filter-group="armor">
        <button type="button" class="class-guide-filter is-active" data-filter-value="all" aria-pressed="true">Todas</button>
        <?php foreach ($armorLabels as $key=>$label): ?>
          <button type="button" class="class-guide-filter" data-filter-value="<?= Http::escape($key) ?>" aria-pressed="false"><?= Http::escape($label) ?></button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="class-guide-filter-group">
      <span>Habilidades</span>
      <div class="class-guide-filters" data-filter-group="trait">
        <button type="button" class="class-guide-filter is-active" data-filter-value="all" aria-pressed="true">Todas</button>
        <button type="button" class="class-guide-filter" data-filter-value="pet" aria-pressed="false">Mascota o demonio</button>
        <button type="button" class="class-guide-filter" data-filter-value="stealth" aria-pressed="false">Sigilo</button>
        <button type="button" class="class-guide-filter" data-filter-value="resurrect" aria-pressed="false">Resurrección</button>
      </div>
    </div>
  </div>

  <div class="class-guide-result-line"><strong data-class-count>10 de 10 clases</strong><button type="button" class="class-guide-reset" data-class-reset>Limpiar filtros</button></div>
  <div class="class-guide-grid" data-class-grid>
    <?php foreach ($classes as $class): ?>
      <article class="class-guide-card"
        data-class-card
        data-name="<?= Http::escape((function_exists('mb_strtolower') ? mb_strtolower($class['name'].' '.$class['specs'].' '.$class['races'], 'UTF-8') : strtolower($class['name'].' '.$class['specs'].' '.$class['races']))) ?>"
        data-roles="<?= Http::escape(implode(' ', $class['roles'])) ?>"
        data-armor="<?= Http::escape($class['armor']) ?>"
        data-traits="<?= Http::escape(implode(' ', $class['traits'])) ?>"
        style="--class-accent:<?= Http::escape($class['color']) ?>">
        <header class="class-guide-card-head">
          <span class="class-guide-emblem" aria-hidden="true">
            <img src="/assets/img/calculador-talentos/class-images/<?= rawurlencode($class['id']) ?>.png" alt="" width="56" height="56" loading="lazy" decoding="async">
          </span>
          <div><h2><?= Http::escape($class['name']) ?></h2><p><?= Http::escape($class['summary']) ?></p></div>
        </header>
        <div class="class-guide-tags">
          <?php foreach ($class['roleNames'] as $role): ?><span><?= Http::escape($role) ?></span><?php endforeach; ?>
          <?php foreach ($class['traits'] as $trait): ?>
            <span><?= $trait === 'pet' ? 'Mascota o demonio' : ($trait === 'stealth' ? 'Sigilo' : 'Resucita') ?></span>
          <?php endforeach; ?>
        </div>
        <dl class="class-guide-details">
          <div><dt>Especializaciones</dt><dd><?= Http::escape($class['specs']) ?></dd></div>
          <div><dt>Armadura</dt><dd><?= Http::escape($class['armorName']) ?></dd></div>
          <div><dt>Razas disponibles</dt><dd><?= Http::escape($class['races']) ?></dd></div>
        </dl>
        <a class="class-guide-talents" href="/calculador-talentos">Abrir calculadora de talentos <span aria-hidden="true">→</span></a>
      </article>
    <?php endforeach; ?>
    <p class="class-guide-empty" data-class-empty hidden>No hay clases que coincidan con esos filtros. Prueba con otra combinación.</p>
  </div>
  <p class="class-guide-note">Información correspondiente a World of Warcraft: Wrath of the Lich King 3.3.5a. Las funciones disponibles pueden variar según la especialización elegida.</p>
</section>

<?php
use Yaniel\Core\{Csrf,Http};
$goldPerCopper=10000;
$races=[1=>'Humano',2=>'Orco',3=>'Enano',4=>'Elfo de la Noche',5=>'No-Muerto',6=>'Tauren',7=>'Gnomo',8=>'Trol',10=>'Elfo de Sangre',11=>'Draenei'];
$classes=[1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida'];
?>
<section class="teleport-hero">
  <div class="teleport-hero-copy"><div class="eyebrow">SERVICIO DEL REINO</div><h1>🌀 Teletransporte</h1><p>Elige un personaje y un destino. Paga con el oro que lleva tu personaje y aparecerá en el nuevo lugar cuando vuelva a conectarse.</p></div>
  <div class="teleport-hero-mark">✦</div>
</section>
<?php if(empty($characters)): ?>
  <section class="panel teleport-empty"><h2>No tienes personajes disponibles</h2><p>Necesitas un personaje en tu cuenta para reservar un viaje.</p></section>
<?php elseif(empty($destinations)): ?>
  <section class="panel teleport-empty"><h2>No hay destinos disponibles</h2><p>El servicio todavía no tiene destinos activos. Contacta con un GM.</p></section>
<?php else: ?>
  <section class="panel teleport-character-panel">
    <label for="teleport-character">Personaje que viajará</label>
    <select id="teleport-character" class="teleport-character-select">
      <?php foreach($characters as $character): ?>
        <option value="<?= (int)$character['guid'] ?>" data-money="<?= (int)$character['money'] ?>" data-race="<?= (int)$character['race'] ?>" data-online="<?= (int)$character['online'] ?>" <?= (int)$character['online']===1?'disabled':'' ?>>
          <?= Http::escape($character['name']) ?> · Nivel <?= (int)$character['level'] ?> · <?= number_format((int)$character['money']/10000,0,',','.') ?> oro<?= (int)$character['online']===1?' · Conectado':'' ?>
        </option>
      <?php endforeach; ?>
    </select>
    <p id="teleport-character-status" class="teleport-hint">El personaje debe estar desconectado para realizar el viaje.</p>
  </section>
  <div class="teleport-section-heading"><div><div class="eyebrow">DESTINOS DISPONIBLES</div><h2>Elige dónde quieres aparecer</h2></div><span class="tag"><?= count($destinations) ?> destinos</span></div>
  <div class="teleport-destinations">
    <?php foreach($destinations as $destination): ?>
      <article class="teleport-destination" data-faction="<?= (int)$destination['faction'] ?>" data-price="<?= (int)$destination['price_copper'] ?>">
        <div class="teleport-destination-art"><span>✧</span><small>MAPA <?= (int)$destination['map_id'] ?></small></div>
        <div class="teleport-destination-info">
          <div class="eyebrow"><?= (int)$destination['faction']===1?'ALIANZA':((int)$destination['faction']===2?'HORDA':'TODAS LAS FACCIONES') ?></div>
          <h3><?= Http::escape($destination['name_es']) ?></h3>
          <p><?= Http::escape($destination['name_en']??'') ?></p>
          <strong class="teleport-price"><?= number_format((int)$destination['price_copper']/10000,0,',','.') ?> oro</strong>
          <form method="post" action="/teletransporte/comprar" class="teleport-buy-form" onsubmit="return confirm('¿Confirmas el viaje? Se descontará el oro del personaje y el destino se aplicará al volver a conectarse.')">
            <?= Csrf::field() ?>
            <input type="hidden" name="_operation" value="<?= Http::escape($operationKey) ?>">
            <input type="hidden" name="character_guid" value="">
            <input type="hidden" name="destination_id" value="<?= (int)$destination['id'] ?>">
            <button class="button button-gold teleport-buy" type="submit">Viajar ahora</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="teleport-footnote">El cobro y el cambio de ubicación se realizan juntos en la base de personajes. No se modifica el personaje mientras está conectado.</p>
  <script>
  (()=> {
    const select=document.getElementById('teleport-character');
    const status=document.getElementById('teleport-character-status');
    const forms=[...document.querySelectorAll('.teleport-buy-form')];
    const destinations=[...document.querySelectorAll('.teleport-destination')];
    const update=()=>{
      const option=select.options[select.selectedIndex];
      const guid=select.value;
      const money=Number(option?.dataset.money||0);
      const race=Number(option?.dataset.race||0);
      const online=Number(option?.dataset.online||0);
      const faction=[1,3,4,7,11].includes(race)?1:([2,5,6,8,10].includes(race)?2:0);
      status.textContent=online?'Este personaje está conectado. Desconéctalo para viajar.':'Saldo disponible: '+Math.floor(money/10000).toLocaleString('es-ES')+' oro.';
      forms.forEach(form=>{
        const card=form.closest('.teleport-destination');
        const price=Number(card.dataset.price||0);
        const destFaction=Number(card.dataset.faction||0);
        const wrongFaction=destFaction!==0 && destFaction!==faction;
        const button=form.querySelector('button');
        form.querySelector('[name="character_guid"]').value=guid;
        button.disabled=!guid||online===1||money<price||wrongFaction;
        if(wrongFaction)button.textContent='Otra facción';
        else if(online===1)button.textContent='Personaje conectado';
        else if(money<price)button.textContent='Oro insuficiente';
        else button.textContent='Viajar ahora';
        card.hidden=wrongFaction;
      });
    };
    if(select){select.addEventListener('change',update);update();}
  })();
  </script>
<?php endif; ?>

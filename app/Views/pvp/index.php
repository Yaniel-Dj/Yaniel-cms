<?php
use Yaniel\Core\Http;
$pvpSummary=$pvpSummary??['fighters'=>0,'totalKills'=>0,'bestKills'=>0,'arenaTeams'=>0,'seasonGames'=>0,'seasonWins'=>0];
$topKills=$topKills??[];
$arenaByBracket=$arenaByBracket??[2=>[],3=>[],5=>[]];
$arenaTeamsByBracket=$arenaTeamsByBracket??[2=>[],3=>[],5=>[]];
$classNames=[1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida'];
$classColors=[1=>'#C79C6E',2=>'#F58CBA',3=>'#ABD473',4=>'#FFF569',5=>'#FFFFFF',6=>'#C41F3B',7=>'#0070DE',8=>'#69CCF0',9=>'#9482C9',11=>'#FF7D0A'];
?>
<div class="home-page pvp-page">
  <section class="page-heading ranking-heading">
    <div class="eyebrow">GLORIA EN EL CAMPO DE BATALLA</div>
    <h1><span aria-hidden="true">⚔</span> PvP y JcJ</h1>
    <p>Clasificaciones de honor, arenas y equipos del reino. Estos datos se consultan aquí y ya no ralentizan la portada.</p>
  </section>
  <section class="section home-pvp-section">
  <div class="section-heading"><div><div class="eyebrow">GLORIA EN EL CAMPO DE BATALLA</div><h2>Clasificación JcJ</h2></div><a href="/ranking">Otros rankings del reino →</a></div>
  <div class="home-pvp-summary">
    <div><span>Bajas acumuladas</span><strong><?= number_format((int)($pvpSummary['totalKills']??0)) ?></strong></div>
    <div><span>Combatientes</span><strong><?= number_format((int)($pvpSummary['fighters']??0)) ?></strong></div>
    <div><span>Equipos de arena</span><strong><?= number_format((int)($pvpSummary['arenaTeams']??0)) ?></strong></div>
    <div><span>Partidas de temporada</span><strong><?= number_format((int)($pvpSummary['seasonGames']??0)) ?></strong></div>
  </div>
  <div class="home-pvp-grid">
    <article class="panel home-pvp-card">
      <div class="home-panel-heading"><div><div class="eyebrow">HONOR Y COMBATE</div><h3>Más bajas JcJ</h3></div><span class="home-panel-emblem">⚔</span></div>
      <?php if(empty($topKills)): ?><div class="home-inline-empty">Aún no hay bajas JcJ registradas.</div>
      <?php else: ?><ol class="home-pvp-list"><?php foreach($topKills as $index=>$player): ?>
        <?php $classId=(int)($player['class']??0);$classColor=$classColors[$classId]??'#c9d8f0'; ?>
        <li><span class="home-pvp-position"><?= $index+1 ?></span><div class="home-pvp-player"><a style="--class-color:<?= Http::escape($classColor) ?>" href="/armeria?guid=<?= (int)($player['guid']??0) ?>"><?= Http::escape($player['name']??'Personaje') ?></a><small><?= Http::escape($classNames[$classId]??'Clase desconocida') ?> · Nv. <?= (int)($player['level']??0) ?></small></div><strong class="home-pvp-value"><?= number_format((int)($player['totalKills']??0)) ?></strong></li>
      <?php endforeach; ?></ol><?php endif; ?>
    </article>
    <?php foreach([2=>'2v2',3=>'3v3',5=>'5v5'] as $bracket=>$label): ?>
      <article class="panel home-pvp-card">
        <div class="home-panel-heading"><div><div class="eyebrow">ARENA · <?= $label ?></div><h3>Mejores jugadores</h3></div><span class="home-panel-emblem">♛</span></div>
        <?php if(empty($arenaByBracket[$bracket])): ?><div class="home-inline-empty">No hay rating disponible para <?= $label ?>.</div>
        <?php else: ?><ol class="home-pvp-list"><?php foreach($arenaByBracket[$bracket] as $index=>$player): ?>
          <?php $classId=(int)($player['class']??0);$classColor=$classColors[$classId]??'#c9d8f0'; ?>
          <li><span class="home-pvp-position"><?= $index+1 ?></span><div class="home-pvp-player"><a style="--class-color:<?= Http::escape($classColor) ?>" href="/armeria?guid=<?= (int)($player['guid']??0) ?>"><?= Http::escape($player['name']??'Personaje') ?></a><small><?= Http::escape($classNames[$classId]??'Clase desconocida') ?> · Nv. <?= (int)($player['level']??0) ?></small></div><strong class="home-pvp-value"><?= number_format((int)($player['arenaRating']??0)) ?><small> MMR</small></strong></li>
        <?php endforeach; ?></ol><?php endif; ?>
        <a class="home-pvp-more" href="/ranking?tipo=arena<?= $bracket===2?'2':($bracket===3?'3':'5') ?>">Ver ranking <?= $label ?> →</a>
      </article>
    <?php endforeach; ?>
  </div>
  <div class="home-arena-teams">
    <?php foreach([2=>'2v2',3=>'3v3',5=>'5v5'] as $bracket=>$label): ?>
      <article class="panel home-arena-team-panel">
        <div class="home-panel-heading"><div><div class="eyebrow">ARENA · <?= $label ?></div><h3>Top equipos</h3></div><span class="home-panel-emblem">♜</span></div>
        <?php if(empty($arenaTeamsByBracket[$bracket])): ?><div class="home-inline-empty">No hay equipos <?= $label ?> clasificados.</div>
        <?php else: ?><ol class="home-team-list"><?php foreach($arenaTeamsByBracket[$bracket] as $index=>$team): ?>
          <?php $games=(int)($team['seasonGames']??0);$wins=(int)($team['seasonWins']??0);$winRate=$games>0?round(($wins/$games)*100,1):0; ?>
          <li><span class="home-pvp-position"><?= $index+1 ?></span><div class="home-team-main"><strong><?= Http::escape($team['name']??'Equipo') ?></strong><small>Capitán: <?= Http::escape($team['captainName']??'No disponible') ?> · <?= (int)($team['members']??0) ?> miembros · <?= (int)($team['onlineMembers']??0) ?> conectados</small><small>Temporada: <?= $wins ?>/<?= $games ?> victorias (<?= number_format($winRate,1) ?>%) · Semana: <?= (int)($team['weekWins']??0) ?>/<?= (int)($team['weekGames']??0) ?></small></div><strong class="home-team-rating"><?= number_format((int)($team['rating']??0)) ?><small> rating</small></strong></li>
        <?php endforeach; ?></ol><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>


</div>

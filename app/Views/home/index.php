<?php
use Yaniel\Core\{Auth,Http};
$serverUptimeSeconds=max(0,(int)($uptime??0));
$serverUptimeDays=intdiv($serverUptimeSeconds,86400);
$serverUptimeHours=intdiv($serverUptimeSeconds%86400,3600);
$serverUptimeMinutes=intdiv($serverUptimeSeconds%3600,60);
$serverUptimeRemainder=$serverUptimeSeconds%60;
?>
<div class="home-page">
<section class="hero auth-hero home-hero <?= Auth::check() ? "is-connected" : "is-guest" ?>">
  <div class="home-hero-primary">
    <?php if (!Auth::check()): ?>
      <div class="auth-story">
        <div class="auth-wordmark">
          <span class="auth-sigil" aria-hidden="true">Y</span>
          <span class="auth-wordmark-copy"><strong>YANIEL</strong><small>WORLD OF WARCRAFT · 3.3.5a</small></span>
        </div>
        <div class="eyebrow">AZEROTHCORE · LA IRA DEL REY EXÁNIME</div>
        <h1>Tu aventura<br>comienza en <span>Azeroth.</span></h1>
        <p>Entra en tu reino, reúne a tus aliados y escribe tu propia historia. Tu próxima aventura te está esperando.</p>
        <div class="home-hero-actions">
          <a class="button button-gold" href="/armeria">Explorar personajes</a>
          <a class="home-hero-secondary" href="/guias">Consultar guías <span aria-hidden="true">→</span></a>
        </div>
        <div class="auth-highlights home-hero-highlights" aria-label="Características del reino">
          <div><span aria-hidden="true">⚔</span><strong>Un mundo por explorar</strong></div>
          <div><span aria-hidden="true">✦</span><strong>Una comunidad de jugadores</strong></div>
          <div><span aria-hidden="true">♛</span><strong>Tu leyenda comienza aquí</strong></div>
        </div>
      </div>
    <?php else: ?>
      <div class="auth-story home-hero-story">
        <div class="eyebrow">AZEROTHCORE · LA IRA DEL REY EXÁNIME</div>
        <h1>El reino te espera.<br><span>Continúa tu leyenda.</span></h1>
        <p>Tu comunidad, tus personajes y tus próximas aventuras están a un solo paso.</p>
        <div class="home-hero-actions">
          <a class="button button-gold" href="/cuenta">Ir a mi cuenta</a>
          <a class="home-hero-secondary" href="/armeria">Explorar personajes <span aria-hidden="true">→</span></a>
        </div>
      </div>
    <?php endif; ?>
    <div class="home-server-uptime <?= !empty($serverOnline) ? "is-online" : "is-offline" ?>" data-server-uptime="<?= $serverUptimeSeconds ?>" aria-label="Estado y tiempo activo del servidor">
      <div class="home-server-uptime-state">
        <span class="home-server-uptime-symbol" aria-hidden="true">◷</span>
        <div><span class="eyebrow">ESTADO DEL REINO</span><strong><?= !empty($serverOnline) ? "Reino en línea" : "Reino desconectado" ?></strong><small>Tiempo de actividad del servidor</small></div>
      </div>
      <div class="home-server-uptime-display">
        <span class="home-server-uptime-caption">TIEMPO EN LÍNEA</span>
        <div class="home-server-uptime-clock" role="group" aria-label="Tiempo activo">
          <span class="home-server-time-unit"><strong data-uptime-days><?= $serverUptimeDays ?></strong><small>Días</small></span>
          <span class="home-server-time-unit"><strong data-uptime-hours><?= str_pad((string)$serverUptimeHours,2,"0",STR_PAD_LEFT) ?></strong><small>Horas</small></span>
          <span class="home-server-time-unit"><strong data-uptime-minutes><?= str_pad((string)$serverUptimeMinutes,2,"0",STR_PAD_LEFT) ?></strong><small>Minutos</small></span>
          <span class="home-server-time-unit"><strong data-uptime-seconds><?= str_pad((string)$serverUptimeRemainder,2,"0",STR_PAD_LEFT) ?></strong><small>Segundos</small></span>
        </div>
      </div>
      <div class="home-server-uptime-foot"><span class="home-server-uptime-live-dot" aria-hidden="true"></span> Contador actualizado en tiempo real</div>
    </div>
    <?php $realmStatus = is_array($realmStatus ?? null) ? $realmStatus : []; ?>
    <section class="realm-status-card" aria-labelledby="realm-status-title">
      <div class="realm-status-heading">
        <div>
          <div class="eyebrow">REALM STATUS</div>
          <h2 id="realm-status-title"><?= Http::escape($realmStatus['realmName'] ?? 'EverDawn') ?></h2>
        </div>
        <span class="realm-status-badge <?= !empty($realmStatus['online']) ? 'is-online' : 'is-offline' ?>">
          <span aria-hidden="true"></span><?= !empty($realmStatus['online']) ? 'Online' : 'Offline' ?>
        </span>
      </div>
      <div class="realm-status-population">
        <strong><?= (int)($realmStatus['total'] ?? 0) ?></strong>
        <span>online now</span>
      </div>
      <div class="realm-status-bar" role="img" aria-label="Alianza <?= (int)($realmStatus['alliance'] ?? 0) ?> jugadores, Horda <?= (int)($realmStatus['horde'] ?? 0) ?> jugadores">
        <span class="realm-status-bar-alliance" style="width:<?= number_format((float)($realmStatus['alliancePercent'] ?? 50), 2, '.', '') ?>%"></span>
        <span class="realm-status-bar-horde" style="width:<?= number_format((float)($realmStatus['hordePercent'] ?? 50), 2, '.', '') ?>%"></span>
      </div>
      <div class="realm-status-factions">
        <span class="realm-status-faction alliance"><i aria-hidden="true"></i><strong>Alliance <?= (int)($realmStatus['alliance'] ?? 0) ?></strong></span>
        <span class="realm-status-faction horde"><i aria-hidden="true"></i><strong><?= (int)($realmStatus['horde'] ?? 0) ?> Horde</strong></span>
      </div>
      <div class="realm-status-records">
        <div><span>24-hour peak</span><strong><?= (int)($realmStatus['peak24h'] ?? 0) ?></strong></div>
        <div><span>All-time peak</span><strong><?= (int)($realmStatus['allTimePeak'] ?? 0) ?></strong></div>
      </div>
      <div class="realm-status-foot">
        <span>Player counts show real players only, not bots.</span>
        <span>Tracking since <?= Http::escape($realmStatus['trackingSince'] ?? date('M j, Y')) ?></span>
      </div>
    </section>
    <?php
      $wintergraspAvailable = is_array($wintergrasp ?? null) && !empty($wintergrasp['available']);
      $wintergraspInBattle = $wintergraspAvailable && !empty($wintergrasp['inBattle']);
      $wintergraspSeconds = $wintergraspAvailable ? max(0, (int)($wintergrasp['remainingSeconds'] ?? 0)) : 0;
      $wintergraspHours = intdiv($wintergraspSeconds, 3600);
      $wintergraspMinutes = intdiv($wintergraspSeconds % 3600, 60);
      $wintergraspRemainder = $wintergraspSeconds % 60;
    ?>
    <section class="wintergrasp-widget panel<?= $wintergraspAvailable ? '' : ' is-unavailable' ?>" aria-labelledby="wintergrasp-title">
      <div class="wintergrasp-intro">
        <div class="wintergrasp-emblem" aria-hidden="true">❄</div>
        <div class="wintergrasp-copy">
          <div class="eyebrow">EVENTO DEL REINO · RASGANORTE</div>
          <h2 id="wintergrasp-title">Conquista del Invierno</h2>
          <p class="wintergrasp-phase" data-wintergrasp-phase>
            <?= !$wintergraspAvailable ? 'Temporizador sin sincronizar' : ($wintergraspInBattle ? 'Batalla en curso' : 'Próxima batalla') ?>
          </p>
        </div>
      </div>
      <div class="wintergrasp-clock">
        <span class="wintergrasp-clock-caption" data-wintergrasp-caption>
          <?= !$wintergraspAvailable ? 'Esperando datos del reino' : ($wintergraspInBattle ? 'La batalla termina en' : 'La batalla comienza en') ?>
        </span>
        <?php if ($wintergraspAvailable): ?>
          <div class="wintergrasp-countdown" data-wintergrasp-countdown data-remaining-seconds="<?= $wintergraspSeconds ?>" role="timer" aria-label="Cuenta atrás de Conquista del Invierno">
            <span><strong data-wg-hours><?= str_pad((string)$wintergraspHours, 2, '0', STR_PAD_LEFT) ?></strong><small>HORAS</small></span>
            <i>:</i>
            <span><strong data-wg-minutes><?= str_pad((string)$wintergraspMinutes, 2, '0', STR_PAD_LEFT) ?></strong><small>MIN</small></span>
            <i>:</i>
            <span><strong data-wg-seconds><?= str_pad((string)$wintergraspRemainder, 2, '0', STR_PAD_LEFT) ?></strong><small>SEG</small></span>
          </div>
        <?php else: ?>
          <div class="wintergrasp-unavailable-value">--:--:--</div>
          <small class="wintergrasp-unavailable-note">Se necesita conexión con el reino</small>
        <?php endif; ?>
      </div>
      <p class="wintergrasp-note">
        <span aria-hidden="true">⚔</span>
        <?= !$wintergraspAvailable ? 'El reino todavía no ha proporcionado los datos del temporizador.' : ($wintergraspInBattle ? 'El campo de batalla está activo en Rasganorte.' : 'Prepara a tu personaje para el próximo combate.') ?>
      </p>
    </section>
  </div>
  <?php if (Auth::check()): ?>
    <div class="panel welcome-card home-welcome-card">
      <div class="eyebrow">CUENTA CONECTADA</div>
      <h2>Bienvenido, <?= Http::escape(Auth::username()) ?></h2>
      <p>Gestiona tus personajes, compras, recompensas y actividad del reino.</p>
      <div class="home-welcome-actions"><a href="/guias">Consultar guías →</a></div>
    </div>
  <?php endif; ?>
</section>
<?php
$classNames=[1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida'];
$raceNames=[1=>'Humano',2=>'Orco',3=>'Enano',4=>'Elfo de la Noche',5=>'No-muerto',6=>'Tauren',7=>'Gnomo',8=>'Trol',10=>'Elfo de Sangre',11=>'Draenei'];
$classColors=[1=>'#C79C6E',2=>'#F58CBA',3=>'#ABD473',4=>'#FFF569',5=>'#FFFFFF',6=>'#C41F3B',7=>'#0070DE',8=>'#69CCF0',9=>'#9482C9',11=>'#FF7D0A'];
$totalCharacters=array_sum(array_map(static fn(array $row):int=>(int)($row['quantity']??0),$classStats??[]));
$pvpSummary=$pvpSummary??[];
$arenaByBracket=$arenaByBracket??[2=>[],3=>[],5=>[]];
$arenaTeamsByBracket=$arenaTeamsByBracket??[2=>[],3=>[],5=>[]];
?>
<section class="stats-grid home-stats-grid">
  <div class="stat-card"><span class="faction-stat-label"><?= \Yaniel\Support\CharacterIcons::faction(1) ?> Alianza</span><strong><?= (int)($factions['alliance_total']??0) ?></strong><small><?= (int)($factions['alliance_online']??0) ?> en línea</small></div>
  <div class="stat-card"><span class="faction-stat-label"><?= \Yaniel\Support\CharacterIcons::faction(2) ?> Horda</span><strong><?= (int)($factions['horde_total']??0) ?></strong><small><?= (int)($factions['horde_online']??0) ?> en línea</small></div>
  <div class="stat-card"><span>Personajes del reino</span><strong><?= $totalCharacters ?></strong><small>Diez clases disponibles</small></div>
  <div class="stat-card home-pvp-stat-card"><span>Eliminaciones JcJ</span><strong><?= number_format((int)($pvpSummary['totalKills']??0)) ?></strong><small><?= number_format((int)($pvpSummary['fighters']??0)) ?> combatientes</small></div>
</section>

<section class="section home-news-section">
  <div class="section-heading"><div><div class="eyebrow">COMUNIDAD</div><h2>Últimas noticias</h2></div><a href="/noticias">Ver todas →</a></div>
  <?php if(empty($news)): ?>
    <div class="empty">Todavía no hay noticias publicadas.</div>
  <?php else: ?>
    <div class="home-news-grid">
      <?php foreach($news as $newsIndex=>$item): ?>
        <?php
          $newsImage=(string)($item['imagen']??'');
          $newsImage=preg_match('/^news_[a-f0-9]{32}\.jpg$/D',$newsImage)?$newsImage:'';
          $newsImagePath=YANIEL_ROOT.'/uploads/noticias/'.$newsImage;
          $newsImageExists=$newsImage!=='' && is_file($newsImagePath);
          $newsBody=(string)($item['contenido']??'');
          $newsExcerpt=mb_substr($newsBody,0,320);
        ?>
        <article class="home-news-card<?= $newsIndex===0?' is-featured':'' ?>">
          <div class="home-news-image">
            <?php if($newsImageExists): ?>
              <img src="/uploads/noticias/<?= rawurlencode($newsImage) ?>" alt="Imagen de <?= Http::escape($item['titulo']??'noticia') ?>" loading="lazy" decoding="async">
            <?php else: ?>
              <div class="home-news-placeholder"><span aria-hidden="true">✦</span><strong>YANIEL CMS</strong><small>NOTICIAS DEL REINO</small></div>
            <?php endif; ?>
          </div>
          <div class="home-news-copy">
            <div class="home-news-meta"><span><?= Http::escape($item['fecha']??'') ?></span><span><?= Http::escape($item['autor']??'GM') ?></span></div>
            <h3><?= Http::escape($item['titulo']??'Noticia') ?></h3>
            <p><?= nl2br(Http::escape($newsExcerpt)) ?><?= mb_strlen($newsBody)>320?'…':'' ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="section">
  <div class="section-heading"><div><div class="eyebrow">HÉROES DEL REINO</div><h2>Mayor nivel</h2></div><a href="/ranking?tipo=nivel">Ver ranking completo →</a></div>
  <div class="table-wrap"><table class="home-level-table">
    <thead><tr><th>#</th><th>Personaje</th><th>Nivel</th><th>Raza</th><th>Clase</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach(($topCharacters??[]) as $index=>$row): ?>
      <?php $classId=(int)($row['class']??0);$raceId=(int)($row['race']??0);$classColor=$classColors[$classId]??'#c9d8f0';$isOnline=(int)($row['online']??0)===1; ?>
      <tr>
        <td class="home-rank-position"><?= $index+1 ?></td>
        <td><a class="home-character-link" style="--class-color:<?= Http::escape($classColor) ?>" href="/armeria?guid=<?= (int)($row['guid']??0) ?>"><?= Http::escape($row['name']??'Personaje') ?></a></td>
        <td><strong><?= (int)($row['level']??0) ?></strong></td>
        <td class="home-identity-cell"><?= \Yaniel\Support\CharacterIcons::raceOnly($raceId,(int)($row['gender']??0)) ?><span><?= Http::escape($raceNames[$raceId]??'Raza desconocida') ?></span></td>
        <td class="home-identity-cell"><?= \Yaniel\Support\CharacterIcons::classOnly($classId) ?><span style="color:<?= Http::escape($classColor) ?>"><?= Http::escape($classNames[$classId]??'Clase desconocida') ?></span></td>
        <td><span class="home-online-state <?= $isOnline?'is-online':'is-offline' ?>"><?= $isOnline?'En línea':'Desconectado' ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if(empty($topCharacters)): ?><tr><td colspan="6" class="home-table-empty">Todavía no hay personajes para mostrar.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<section class="section home-community-grid">
  <article class="panel home-guild-panel">
    <div class="home-panel-heading"><div><div class="eyebrow">COMUNIDAD</div><h2>Top hermandades</h2></div><span class="home-panel-emblem" aria-hidden="true">♜</span></div>
    <?php if(empty($guilds)): ?><div class="home-inline-empty">Todavía no hay hermandades registradas.</div>
    <?php else: ?>
      <div class="home-guild-list">
        <?php foreach($guilds as $index=>$guild): ?>
          <article class="home-guild-card">
            <div class="home-guild-card-head">
              <span class="home-guild-rank"><?= $index+1 ?></span>
              <span class="home-guild-crest" aria-hidden="true">♜</span>
              <div class="home-guild-main">
                <strong><?= Http::escape($guild['name']??'Hermandad') ?></strong>
                <small>Maestro: <?= Http::escape($guild['leader_name']??'No disponible') ?></small>
              </div>
            </div>
            <div class="home-guild-faction">
              <span><?= \Yaniel\Support\CharacterIcons::faction(1) ?> Alianza <?= (int)($guild['alliance_members']??0) ?></span>
              <span><?= \Yaniel\Support\CharacterIcons::faction(2) ?> Horda <?= (int)($guild['horde_members']??0) ?></span>
            </div>
            <div class="home-guild-card-stats">
              <div><strong><?= (int)($guild['members']??0) ?></strong><small>Miembros</small></div>
              <div><strong><?= (int)($guild['online_members']??0) ?></strong><small>Conectados</small></div>
              <div><strong><?= (int)($guild['average_level']??0) ?></strong><small>Nivel medio</small></div>
              <div><strong><?= (int)($guild['top_level']??0) ?></strong><small>Nivel máximo</small></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </article>

  <article class="panel home-class-panel">
    <div class="home-panel-heading"><div><div class="eyebrow">POBLACIÓN DEL REINO</div><h2>Clases más jugadas</h2></div><span class="home-panel-emblem" aria-hidden="true">✦</span></div>
    <p class="home-panel-description">Porcentaje de personajes creados por clase.</p>
    <?php if(empty($classStats)): ?><div class="home-inline-empty">No hay estadísticas de clases disponibles.</div>
    <?php else: ?><div class="home-class-list"><?php foreach($classStats as $class): ?>
      <?php $classId=(int)($class['class']??0);$classColor=$classColors[$classId]??'#c9d8f0';$quantity=(int)($class['quantity']??0);$percentage=max(0,min(100,(float)($class['percentage']??0))); ?>
      <div class="home-class-stat" style="--class-color:<?= Http::escape($classColor) ?>">
        <div class="home-class-stat-heading">
          <span class="home-class-name"><?= \Yaniel\Support\CharacterIcons::classOnly($classId) ?><?= Http::escape($classNames[$classId]??'Clase desconocida') ?></span>
          <strong><?= number_format($quantity) ?> <small><?= number_format($percentage,1) ?>%</small></strong>
        </div>
        <div class="home-class-track" role="progressbar" aria-label="<?= Http::escape($classNames[$classId]??'Clase') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= number_format($percentage,1,'.','') ?>"><span style="width:<?= number_format($percentage,1,'.','') ?>%"></span></div>
      </div>
    <?php endforeach; ?></div><?php endif; ?>
  </article>
</section>

<section class="section home-pvp-section">
  <div class="section-heading"><div><div class="eyebrow">GLORIA EN EL CAMPO DE BATALLA</div><h2>Clasificación JcJ</h2></div><a href="/ranking?tipo=pvp">Todos los rankings JcJ →</a></div>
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

<section class="section home-newest-section">
  <div class="section-heading"><div><div class="eyebrow">NUEVOS AVENTUREROS</div><h2>Últimos personajes creados</h2></div><a href="/armeria">Explorar personajes →</a></div>
  <?php if(empty($newest)): ?><div class="empty">Todavía no hay personajes creados.</div>
  <?php else: ?><div class="home-newest-grid"><?php foreach($newest as $player): ?>
    <?php
      $raceId=(int)($player['race']??0);$classId=(int)($player['class']??0);$classColor=$classColors[$classId]??'#c9d8f0';
      $creationDate=$player['creation_date']??null;$creationLabel='Fecha de creación no disponible';
      if($creationDate!==null && $creationDate!=='' && $creationDate!=='0'){
        $timestamp=is_numeric($creationDate)?(int)$creationDate:strtotime((string)$creationDate);
        if($timestamp!==false && $timestamp>0)$creationLabel='Creado el '.date('d/m/Y',$timestamp);
      }
    ?>
    <article class="panel home-new-character" style="--class-color:<?= Http::escape($classColor) ?>">
      <a class="home-new-character-link" href="/armeria?guid=<?= (int)($player['guid']??0) ?>" aria-label="Ver personaje <?= Http::escape($player['name']??'') ?>">
        <div class="home-new-character-avatar"><?= \Yaniel\Support\CharacterIcons::avatar($raceId,(int)($player['gender']??0),'home-new-avatar') ?></div>
        <div class="home-new-character-info">
          <strong><?= Http::escape($player['name']??'Personaje') ?></strong>
          <span><?= \Yaniel\Support\CharacterIcons::classOnly($classId) ?><?= Http::escape($classNames[$classId]??'Clase desconocida') ?></span>
          <small><?= \Yaniel\Support\CharacterIcons::raceOnly($raceId,(int)($player['gender']??0)) ?><?= Http::escape($raceNames[$raceId]??'Raza desconocida') ?> · <?= \Yaniel\Support\CharacterIcons::faction($raceId) ?> <?= in_array($raceId,[2,5,6,8,10],true)?'Horda':'Alianza' ?></small>
          <small class="home-new-created"><?= Http::escape($creationLabel) ?></small>
        </div>
        <span class="home-new-level">Nv. <?= (int)($player['level']??0) ?></span>
      </a>
    </article>
  <?php endforeach; ?></div><?php endif; ?>
</section>
</div>

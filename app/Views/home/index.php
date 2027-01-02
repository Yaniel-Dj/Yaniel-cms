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
          <a class="button home-mail-button" href="/correo/" aria-label="Abrir Yaniel Mail"><span aria-hidden="true">✉</span> Correo</a>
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
?>
<section class="stats-grid home-stats-grid" aria-label="Población por facción">
  <div class="stat-card"><span class="faction-stat-label"><?= \Yaniel\Support\CharacterIcons::faction(1) ?> Alianza</span><strong><?= (int)($factions['alliance_total']??0) ?></strong><small><?= (int)($factions['alliance_online']??0) ?> en línea</small></div>
  <div class="stat-card"><span class="faction-stat-label"><?= \Yaniel\Support\CharacterIcons::faction(2) ?> Horda</span><strong><?= (int)($factions['horde_total']??0) ?></strong><small><?= (int)($factions['horde_online']??0) ?> en línea</small></div>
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

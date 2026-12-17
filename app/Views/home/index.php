<?php use Yaniel\Core\{Auth,Csrf,Http}; ?>
<section class="hero auth-hero">
  <?php if (!Auth::check()): ?>
    <div class="auth-story">
      <div class="auth-wordmark">
        <span class="auth-sigil" aria-hidden="true">Y</span>
        <span class="auth-wordmark-copy"><strong>YANIEL</strong><small>WORLD OF WARCRAFT · 3.3.5a</small></span>
      </div>
      <div class="eyebrow">AZEROTHCORE · WRATH OF THE LICH KING</div>
      <h1>Tu aventura<br>comienza en <span>Azeroth.</span></h1>
      <p>Entra en tu reino, reúne a tus aliados y escribe tu propia historia. Tu próxima aventura te está esperando.</p>
      <div class="auth-highlights" aria-label="Características del reino">
        <div><span aria-hidden="true">⚔</span><strong>Un mundo por explorar</strong></div>
        <div><span aria-hidden="true">✦</span><strong>Una comunidad de jugadores</strong></div>
        <div><span aria-hidden="true">♛</span><strong>Tu leyenda comienza aquí</strong></div>
      </div>
      <div class="status <?= !empty($serverOnline) ? 'online' : 'offline' ?>">
        <i></i>
        <?= !empty($serverOnline) ? 'Reino en línea' : 'Reino desconectado' ?>
        <small> · <?= $lang === 'en' ? 'Uptime:' : 'Tiempo activo:' ?> <?= max(0, (int) intdiv((int) $uptime, 86400)) ?> <?= $lang === 'en' ? 'days' : 'días' ?>, <?= max(0, (int) intdiv((int) $uptime % 86400, 3600)) ?> <?= $lang === 'en' ? 'hours' : 'horas' ?>, <?= max(0, (int) intdiv((int) $uptime % 3600, 60)) ?> <?= $lang === 'en' ? 'minutes' : 'minutos' ?></small>
      </div>
    </div>

    <section class="auth-card" aria-label="Acceso a la cuenta de Yaniel">
      <div class="auth-card-heading">
        <div class="auth-card-mark" aria-hidden="true">Y</div>
        <div><span class="eyebrow">CUENTA DE JUGADOR</span><h2>Bienvenido a Yaniel</h2></div>
      </div>

      <nav class="auth-tabs" aria-label="Acceso o registro">
        <a class="auth-tab auth-tab-login" href="#login">Iniciar sesión</a>
        <a class="auth-tab auth-tab-register" href="#register">Crear cuenta</a>
      </nav>

      <div class="auth-forms">
        <form class="form auth-form auth-login" method="post" action="/login" id="login">
          <div class="auth-form-intro"><h3>Inicia tu aventura</h3><p>Introduce los datos de tu cuenta para continuar.</p></div>
          <?= Csrf::field() ?>
          <label>Nombre de cuenta
            <input name="username" minlength="3" maxlength="16" required autocomplete="username" placeholder="Tu nombre de usuario">
          </label>
          <label>Contraseña
            <input name="password" type="password" required autocomplete="current-password" placeholder="Tu contraseña">
          </label>
          <button class="button auth-submit" type="submit">Entrar al reino</button>
          <p class="auth-form-footer">¿Todavía no tienes cuenta? <a href="#register">Crear cuenta</a></p>
        </form>

        <form class="form auth-form auth-register" method="post" action="/register" id="register">
          <div class="auth-form-intro"><h3>Crea tu cuenta</h3><p>Prepárate para descubrir Azeroth.</p></div>
          <?= Csrf::field() ?>
          <label>Nombre de cuenta
            <input name="username" minlength="3" maxlength="16" pattern="[A-Za-z0-9]+" required autocomplete="username" placeholder="Elige un nombre de usuario">
          </label>
          <label>Contraseña
            <input name="password" type="password" minlength="6" maxlength="16" required autocomplete="new-password" placeholder="Crea una contraseña">
          </label>
          <label>Repetir contraseña
            <input name="password_confirm" type="password" minlength="6" maxlength="16" required autocomplete="new-password" placeholder="Repite tu contraseña">
          </label>
          <button class="button auth-submit" type="submit">Crear mi cuenta</button>
          <p class="auth-form-footer">¿Ya tienes una cuenta? <a href="#login">Iniciar sesión</a></p>
        </form>
      </div>
      <div class="auth-security"><span aria-hidden="true">🔒</span> Acceso protegido · Autenticación SRP6 de AzerothCore</div>
    </section>
  <?php else: ?>
    <div class="auth-story">
      <div class="eyebrow">AZEROTHCORE · WRATH OF THE LICH KING</div>
      <h1>Tu reino.<br><span>Tu leyenda.</span></h1>
      <p>Portal de comunidad y gestión del reino.</p>
      <div class="status <?= !empty($serverOnline) ? 'online' : 'offline' ?>"><i></i><?= !empty($serverOnline) ? 'Reino en línea' : 'Reino desconectado' ?><small> · <?= $lang === 'en' ? 'Uptime:' : 'Tiempo activo:' ?> <?= max(0, (int) intdiv((int) $uptime, 86400)) ?> <?= $lang === 'en' ? 'days' : 'días' ?>, <?= max(0, (int) intdiv((int) $uptime % 86400, 3600)) ?> <?= $lang === 'en' ? 'hours' : 'horas' ?>, <?= max(0, (int) intdiv((int) $uptime % 3600, 60)) ?> <?= $lang === 'en' ? 'minutes' : 'minutos' ?></small></div>
    </div>
    <div class="panel welcome-card"><div class="eyebrow">CUENTA CONECTADA</div><h2>Bienvenido, <?= Http::escape(Auth::username()) ?></h2><p>Gestiona tus personajes, compras, recompensas y actividad del reino.</p><a class="button button-gold" href="/cuenta">Abrir mi cuenta</a></div>
  <?php endif; ?>
</section>
<?php
$wintergraspAvailable = is_array($wintergrasp ?? null) && !empty($wintergrasp['available']);
$wintergraspInBattle = $wintergraspAvailable && !empty($wintergrasp['inBattle']);
$wintergraspSeconds = $wintergraspAvailable ? max(0, (int) ($wintergrasp['remainingSeconds'] ?? 0)) : 0;
$wintergraspHours = intdiv($wintergraspSeconds, 3600);
$wintergraspMinutes = intdiv($wintergraspSeconds % 3600, 60);
$wintergraspRemainder = $wintergraspSeconds % 60;
$isEnglish = ($lang ?? 'es') === 'en';
?>
<section class="wintergrasp-widget panel<?= $wintergraspAvailable ? '' : ' is-unavailable' ?>" aria-labelledby="wintergrasp-title">
  <div class="wintergrasp-intro">
    <div class="wintergrasp-emblem" aria-hidden="true">❄</div>
    <div>
      <div class="eyebrow"><?= $isEnglish ? 'WORLD EVENT · NORTHREND' : 'EVENTO DEL REINO · RASGANORTE' ?></div>
      <h2 id="wintergrasp-title"><?= $isEnglish ? 'Wintergrasp' : 'Conquista del Invierno' ?></h2>
      <p class="wintergrasp-phase" data-wintergrasp-phase>
        <?php if (!$wintergraspAvailable): ?>
          <?= $isEnglish ? 'Timer not synchronized' : 'Temporizador sin sincronizar' ?>
        <?php elseif ($wintergraspInBattle): ?>
          <?= $isEnglish ? 'Battle in progress' : 'Batalla en curso' ?>
        <?php else: ?>
          <?= $isEnglish ? 'Next battle' : 'Próxima batalla' ?>
        <?php endif; ?>
      </p>
    </div>
  </div>
  <div class="wintergrasp-clock">
    <span class="wintergrasp-clock-caption" data-wintergrasp-caption>
      <?php if (!$wintergraspAvailable): ?>
        <?= $isEnglish ? 'Waiting for realm data' : 'Esperando datos del reino' ?>
      <?php elseif ($wintergraspInBattle): ?>
        <?= $isEnglish ? 'Battle ends in' : 'La batalla termina en' ?>
      <?php else: ?>
        <?= $isEnglish ? 'Battle starts in' : 'La batalla comienza en' ?>
      <?php endif; ?>
    </span>
    <?php if ($wintergraspAvailable): ?>
      <div class="wintergrasp-countdown" data-wintergrasp-countdown data-remaining-seconds="<?= $wintergraspSeconds ?>" role="timer" aria-label="<?= $isEnglish ? 'Wintergrasp countdown' : 'Cuenta atrás de Conquista del Invierno' ?>">
        <span data-wg-hours><?= str_pad((string) $wintergraspHours, 2, '0', STR_PAD_LEFT) ?></span><i>:</i><span data-wg-minutes><?= str_pad((string) $wintergraspMinutes, 2, '0', STR_PAD_LEFT) ?></span><i>:</i><span data-wg-seconds><?= str_pad((string) $wintergraspRemainder, 2, '0', STR_PAD_LEFT) ?></span>
      </div>
      <span class="wintergrasp-clock-legend"><?= $isEnglish ? 'HOURS : MINUTES : SECONDS' : 'HORAS : MINUTOS : SEGUNDOS' ?></span>
    <?php else: ?>
      <div class="wintergrasp-unavailable-value">--:--:--</div>
      <span class="wintergrasp-clock-legend"><?= $isEnglish ? 'Realm connection required' : 'Se necesita conexión con el reino' ?></span>
    <?php endif; ?>
  </div>
  <div class="wintergrasp-note">
    <span aria-hidden="true">⚔</span>
    <p><?php if (!$wintergraspAvailable): ?><?= $isEnglish ? 'The realm has not provided Wintergrasp timer data yet.' : 'El reino todavía no ha proporcionado los datos del temporizador.' ?><?php elseif ($wintergraspInBattle): ?><?= $isEnglish ? 'The battlefield is active in Northrend.' : 'El campo de batalla está activo en Rasganorte.' ?><?php else: ?><?= $isEnglish ? 'Get your character ready for the next fight.' : 'Prepara a tu personaje para el próximo combate.' ?><?php endif; ?></p>
  </div>
</section>
<section class="stats-grid">
  <div class="stat-card"><span class="faction-stat-label"><?= \Yaniel\Support\CharacterIcons::faction(1) ?> Alianza</span><strong><?= (int) ($factions['alliance_total'] ?? 0) ?></strong><small><?= (int) ($factions['alliance_online'] ?? 0) ?> en línea</small></div>
  <div class="stat-card"><span class="faction-stat-label"><?= \Yaniel\Support\CharacterIcons::faction(2) ?> Horda</span><strong><?= (int) ($factions['horde_total'] ?? 0) ?></strong><small><?= (int) ($factions['horde_online'] ?? 0) ?> en línea</small></div>
  <div class="stat-card"><span>Personajes recientes</span><strong><?= count($newest ?? []) ?></strong><small>Últimos aventureros</small></div>
</section>
<section class="section"><div class="section-heading"><div><div class="eyebrow">COMUNIDAD</div><h2>Últimas noticias</h2></div><a href="/noticias">Ver todas →</a></div>
  <?php if (empty($news)): ?><div class="empty">Todavía no hay noticias publicadas.</div><?php else: ?><div class="cards-grid"><?php foreach ($news as $item): ?><article class="panel content-card"><div class="eyebrow"><?= Http::escape($item['fecha'] ?? '') ?> · <?= Http::escape($item['autor'] ?? '') ?></div><h3><?= Http::escape($item['titulo'] ?? 'Noticia') ?></h3><p><?= nl2br(Http::escape($item['contenido'] ?? '')) ?></p></article><?php endforeach; ?></div><?php endif; ?>
</section>
<section class="section"><div class="section-heading"><div><div class="eyebrow">HÉROES DEL REINO</div><h2>Mayor nivel</h2></div><a href="/ranking">Ranking completo →</a></div><div class="table-wrap"><table><thead><tr><th>Personaje</th><th>Nivel</th><th>Raza</th><th>Clase</th></tr></thead><tbody><?php foreach (($topCharacters ?? []) as $row): ?><tr><td><a href="/armeria?guid=<?= (int) $row['guid'] ?>"><?= Http::escape($row['name']) ?></a></td><td><?= (int) $row['level'] ?></td><td><?= \Yaniel\Support\CharacterIcons::raceOnly((int) $row['race'], (int) ($row['gender'] ?? 0)) ?></td><td><?= \Yaniel\Support\CharacterIcons::classOnly((int) $row['class']) ?></td></tr><?php endforeach; ?><?php if (empty($topCharacters)): ?><tr><td colspan="4">Sin datos de personajes.</td></tr><?php endif; ?></tbody></table></div></section>

<section class="section"><div class="section-heading"><div><div class="eyebrow">CLASIFICACIONES</div><h2>Los mejores del reino</h2></div></div><div class="cards-grid"><article class="panel"><h3>Top hermandades</h3><?php foreach (($guilds ?? []) as $i => $g): ?><p><strong><?= $i + 1 ?>. <?= Http::escape($g['name']) ?></strong><span class="muted"> · <?= (int) $g['members'] ?> miembros</span></p><?php endforeach; ?><?php if (empty($guilds)): ?><p class="muted">Sin hermandades.</p><?php endif; ?></article><article class="panel"><h3>Top JcJ</h3><?php foreach (($arena ?? []) as $i => $p): ?><p class="arena-top-row"><?= \Yaniel\Support\CharacterIcons::identity((int) $p['race'], (int) ($p['gender'] ?? 0), (int) $p['class']) ?> <strong><?= $i + 1 ?>. <?= Http::escape($p['name']) ?></strong><span class="muted"> · <?= (int) $p['matchmakerRating'] ?> MMR</span></p><?php endforeach; ?><?php if (empty($arena)): ?><p class="muted">Sin clasificación JcJ.</p><?php endif; ?></article><article class="panel"><h3>Clases más jugadas</h3><?php foreach (array_slice(($classStats ?? []), 0, 5) as $c): ?><p class="class-stat-row"><?= \Yaniel\Support\CharacterIcons::classOnly((int) $c['class']) ?> <span class="muted"> · <?= (int) $c['quantity'] ?> personajes</span></p><?php endforeach; ?><?php if (empty($classStats)): ?><p class="muted">Sin datos.</p><?php endif; ?></article></div></section>
<section class="section"><div class="section-heading"><div><div class="eyebrow">NUEVOS AVENTUREROS</div><h2>Últimos personajes creados</h2></div></div><div class="cards-grid"><?php foreach (($newest ?? []) as $p): ?><article class="panel character-card"><div class="character-level">Nv. <?= (int) $p['level'] ?></div><h3><a href="/armeria?guid=<?= (int) $p['guid'] ?>"><?= Http::escape($p['name']) ?></a></h3><p class="character-card-identity"><?= \Yaniel\Support\CharacterIcons::identity((int) $p['race'], (int) ($p['gender'] ?? 0), (int) $p['class']) ?></p></article><?php endforeach; ?><?php if (empty($newest)): ?><div class="empty">Todavía no hay personajes creados.</div><?php endif; ?></div></section>

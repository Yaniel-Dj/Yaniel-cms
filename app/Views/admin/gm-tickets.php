<?php use Yaniel\Core\{Csrf,Http}; ?>
<section class="panel admin-panel gm-ticket-admin">
  <div class="section-heading">
    <div>
      <h2>Consultas enviadas desde el juego</h2>
      <p class="muted">Avisos casi instantáneos, consulta de ubicación y accesos rápidos para atender al jugador.</p>
    </div>
    <div class="gm-ticket-heading-actions">
      <button class="button button-small" type="button" data-gm-notifications-enable>Activar avisos y sonido</button>
      <a class="button button-small" href="/admin?tab=consultas&amp;estado=<?= rawurlencode((string)($ticketFilter??'abiertas')) ?>&amp;buscar=<?= rawurlencode((string)($ticketSearch??'')) ?>">Actualizar lista</a>
    </div>
  </div>
  <p class="gm-ticket-notification-status muted" data-gm-notification-status>El panel revisa nuevas consultas cada 3 segundos. Los avisos del navegador requieren permiso.</p>
  <div class="gm-ticket-stats">
    <div class="gm-ticket-stat"><strong><?= (int)($ticketCounts['new']??0) ?></strong><span>Nuevas sin revisar</span></div>
    <div class="gm-ticket-stat"><strong><?= (int)($ticketCounts['open']??0) ?></strong><span>Abiertas</span></div>
    <div class="gm-ticket-stat"><strong><?= (int)($ticketCounts['followup']??0) ?></strong><span>Solicitan más ayuda</span></div>
    <div class="gm-ticket-stat"><strong><?= (int)($ticketCounts['closed']??0) ?></strong><span>Cerradas</span></div>
  </div>
  <form method="get" action="/admin" class="admin-search gm-ticket-toolbar">
    <input type="hidden" name="tab" value="consultas">
    <label>Estado
      <select name="estado">
        <option value="nuevas" <?= ($ticketFilter??'')==='nuevas'?'selected':'' ?>>Nuevas sin revisar</option>
        <option value="abiertas" <?= ($ticketFilter??'abiertas')==='abiertas'?'selected':'' ?>>Todas las abiertas</option>
        <option value="cerradas" <?= ($ticketFilter??'')==='cerradas'?'selected':'' ?>>Cerradas</option>
        <option value="todas" <?= ($ticketFilter??'')==='todas'?'selected':'' ?>>Todas</option>
      </select>
    </label>
    <label>Buscar personaje, mensaje o número
      <input name="buscar" maxlength="80" value="<?= Http::escape($ticketSearch??'') ?>" placeholder="Nombre o ID del ticket">
    </label>
    <button class="button" type="submit">Filtrar</button>
  </form>
</section>

<?php if (!empty($ticketSystemError)): ?>
  <!-- La consulta no está disponible; no mostrar alertas técnicas en la página. -->
<?php elseif(empty($tickets)): ?>
  <div class="empty">No hay consultas en este filtro. Cuando un jugador abra una consulta desde el juego, aparecerá aquí.</div>
<?php else: ?>
  <div class="gm-ticket-list">
    <?php foreach(($tickets??[]) as $ticket): ?>
      <?php
        $ticketId=(int)($ticket['id']??0);
        $ticketType=(int)($ticket['type']??0);
        $ticketViewed=(int)($ticket['viewed']??0);
        $ticketNeedsHelp=(int)($ticket['needMoreHelp']??0)===1;
        $ticketCreated=(int)($ticket['createTime']??0);
        $ticketStatus=$ticketType===0?((int)($ticket['completed']??0)===1?'Respondida':'Abierta'):($ticketType===1?'Cerrada':'Personaje eliminado');
      ?>
      <article class="panel gm-ticket-card <?= $ticketType===0 && ($ticketViewed===0 || $ticketNeedsHelp)?'is-new':'' ?>">
        <div class="section-heading gm-ticket-heading">
          <div>
            <div class="eyebrow">CONSULTA #<?= $ticketId ?><?= $ticketCreated>0?' · '.date('d/m/Y H:i:s',$ticketCreated):'' ?></div>
            <h3><?= Http::escape($ticket['name']??'Personaje desconocido') ?></h3>
            <p class="muted">GUID <?= (int)($ticket['playerGuid']??0) ?> · Cuenta ID <?= (int)($ticket['accountId']??0) ?> · Nivel <?= (int)($ticket['characterLevel']??0) ?></p>
          </div>
          <div class="gm-ticket-labels">
            <span class="tag"><?= Http::escape($ticketStatus) ?></span>
            <?php if($ticketType===0 && ($ticketViewed===0 || $ticketNeedsHelp)): ?><span class="tag gm-ticket-new-label"><?= $ticketNeedsHelp?'Nueva respuesta del jugador':'Nueva' ?></span><?php endif; ?>
            <?php if($ticketNeedsHelp): ?><span class="tag gm-ticket-help-label">Necesita más ayuda</span><?php endif; ?>
            <?php if($ticketType===0 && (int)($ticket['characterOnline']??0)===1): ?><span class="tag gm-ticket-online-label">En línea</span><?php endif; ?>
          </div>
        </div>
        <div class="gm-ticket-description"><?= nl2br(Http::escape($ticket['description']??'')) ?></div>
        <?php
          $locationOnline = (int)($ticket['characterOnline']??0) === 1;
          $locationMapId = (int)($ticket['currentMapId']??$ticket['mapId']??0);
          $locationSource = (string)($ticket['locationSource']??'ticket');
          $locationSourceLabel = $locationSource === 'character' ? 'Última posición guardada del personaje' : 'Posición capturada al abrir la consulta';
        ?>
        <section class="gm-ticket-location" aria-label="Ubicación del personaje">
          <div class="gm-ticket-location-status">
            <span>Estado actual</span>
            <strong class="<?= $locationOnline?'is-online':'is-offline' ?>"><?= $locationOnline?'En línea':'Desconectado' ?></strong>
          </div>
          <div class="gm-ticket-location-place">
            <span><?= Http::escape($locationSourceLabel) ?></span>
            <strong><?= Http::escape((string)($ticket['currentLocationName']??'Ubicación no disponible')) ?></strong>
            <small><?= Http::escape((string)($ticket['currentMapName']??('Mapa #'.$locationMapId))) ?> · Mapa ID <?= $locationMapId ?> · Zona ID <?= (int)($ticket['currentZoneId']??0) ?></small>
          </div>
          <div class="gm-ticket-location-coords">
            <span>Coordenadas registradas (X · Y · Z)</span>
            <strong><?= number_format((float)($ticket['currentPosX']??$ticket['posX']??0),2,'.','') ?> · <?= number_format((float)($ticket['currentPosY']??$ticket['posY']??0),2,'.','') ?> · <?= number_format((float)($ticket['currentPosZ']??$ticket['posZ']??0),2,'.','') ?></strong>
          </div>
        </section>
        <div class="gm-ticket-meta">
          <span>Consulta abierta en mapa <strong>#<?= (int)($ticket['mapId']??0) ?></strong> · <?= number_format((float)($ticket['posX']??0),2,'.','') ?>, <?= number_format((float)($ticket['posY']??0),2,'.','') ?>, <?= number_format((float)($ticket['posZ']??0),2,'.','') ?></span>
          <span>Asignado a cuenta: <strong><?= (int)($ticket['assignedTo']??0) ?: 'Sin asignar' ?></strong></span>
        </div>
        <?php if(trim((string)($ticket['comment']??''))!==''): ?>
          <div class="gm-ticket-note"><strong>Nota interna del GM</strong><p><?= nl2br(Http::escape($ticket['comment'])) ?></p></div>
        <?php endif; ?>
        <?php if(trim((string)($ticket['response']??''))!==''): ?>
          <div class="gm-ticket-note gm-ticket-response"><strong>Respuesta registrada</strong><p><?= nl2br(Http::escape($ticket['response'])) ?></p></div>
        <?php endif; ?>
        <?php if($ticketType===0): ?>
          <div class="gm-ticket-actions">
            <a class="button button-small button-gold" href="/admin/consultas/mapa?id=<?= $ticketId ?>">Ver ubicación en el mapa</a>
            <?php if(!empty($ticket['appearCommand'])): ?>
              <button class="button button-small" type="button" data-copy-gm-command="<?= Http::escape((string)$ticket['appearCommand']) ?>">Copiar .appear</button>
            <?php endif; ?>
            <button class="button button-small" type="button" data-copy-gm-command="<?= Http::escape((string)($ticket['goTicketCommand']??('.go ticket '.$ticketId))) ?>">Copiar .go ticket</button>
            <?php if($ticketViewed===0): ?>
              <form method="post" action="/admin/accion" class="inline-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="consultas">
                <input type="hidden" name="estado" value="<?= Http::escape($ticketFilter??'abiertas') ?>">
                <input type="hidden" name="buscar" value="<?= Http::escape($ticketSearch??'') ?>">
                <input type="hidden" name="id" value="<?= $ticketId ?>">
                <button class="button button-small" type="submit" name="action" value="ticket_view">Marcar como revisada</button>
              </form>
            <?php endif; ?>
            <details class="gm-ticket-reply">
              <summary>Responder al jugador</summary>
              <form method="post" action="/admin/accion" class="form">
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="consultas">
                <input type="hidden" name="estado" value="<?= Http::escape($ticketFilter??'abiertas') ?>">
                <input type="hidden" name="buscar" value="<?= Http::escape($ticketSearch??'') ?>">
                <input type="hidden" name="id" value="<?= $ticketId ?>">
                <input type="hidden" name="action" value="ticket_reply">
                <label>Mensaje para el jugador<textarea name="message" rows="3" maxlength="400" placeholder="Escribe la respuesta que recibirá el jugador en el juego..." required></textarea></label>
                <button class="button button-gold" type="submit">Enviar respuesta</button>
              </form>
            </details>
            <form method="post" action="/admin/accion" class="inline-form" onsubmit="return confirm('¿Cerrar esta consulta en el servidor?')">
              <?= Csrf::field() ?>
              <input type="hidden" name="tab" value="consultas">
              <input type="hidden" name="estado" value="<?= Http::escape($ticketFilter??'abiertas') ?>">
              <input type="hidden" name="buscar" value="<?= Http::escape($ticketSearch??'') ?>">
              <input type="hidden" name="id" value="<?= $ticketId ?>">
              <button class="button button-small button-danger" type="submit" name="action" value="ticket_close">Cerrar consulta</button>
            </form>
            <span class="gm-ticket-copy-status" data-gm-copy-status aria-live="polite">Los comandos se copian para ejecutarlos dentro del juego con tu personaje GM.</span>
          </div>
        <?php else: ?>
          <p class="muted gm-ticket-closed-at">Última modificación: <?= (int)($ticket['lastModifiedTime']??0)>0?date('d/m/Y H:i:s',(int)$ticket['lastModifiedTime']):'—' ?></p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>



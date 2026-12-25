<?php
use Yaniel\Core\Http;
?>
<section class="global-chat-page" data-global-chat data-data-url="/chat-global/datos">
  <header class="page-heading global-chat-heading">
    <div>
      <div class="eyebrow">COMUNIDAD · ACTIVIDAD EN DIRECTO</div>
      <h1>Chat Global</h1>
      <p>Mensajes del canal Global del reino, recibidos directamente desde el servidor.</p>
    </div>
    <div class="global-chat-live <?= !empty($bridgeOnline) ? 'is-online' : 'is-offline' ?>" data-chat-connection>
      <span></span><strong data-chat-connection-label><?= !empty($bridgeOnline) ? 'SERVIDOR CONECTADO' : 'PUENTE DESCONECTADO' ?></strong>
    </div>
  </header>

  <div class="global-chat-info">
    <span class="global-chat-info-icon" aria-hidden="true">◎</span>
    <p>Este visor es de solo lectura. Los mensajes se capturan del canal Global del juego; no se escriben mensajes dentro de la página.</p>
  </div>

  <section class="panel global-chat-panel" aria-label="Mensajes del canal Global">
    <div class="global-chat-panel-head">
      <div>
        <div class="eyebrow">CANAL DEL REINO</div>
        <h2><span class="global-chat-channel-dot"></span> Global</h2>
      </div>
      <div class="global-chat-count"><strong data-chat-count><?= count($messages ?? []) ?></strong><span>mensajes recientes</span></div>
    </div>

    <?php if (empty($schemaReady)): ?>
      <div class="global-chat-setup" data-chat-setup>
        <strong>El puente de Eluna todavía no está preparado.</strong>
        <p>Instala deployment/eluna/yaniel_global_chat.lua en la carpeta lua_scripts de tu worldserver y reinicia o recarga Eluna.</p>
      </div>
    <?php endif; ?>

    <div class="global-chat-feed" data-chat-feed role="log" aria-live="polite" aria-relevant="additions text">
      <?php if (!empty($messages)): ?>
        <?php foreach ($messages as $message): ?>
          <?php
            $createdAt = (string) ($message['created_at'] ?? '');
            $timeLabel = $createdAt !== '' ? date('H:i:s', strtotime($createdAt) ?: time()) : '';
          ?>
          <article class="global-chat-message" data-message-id="<?= (int) ($message['id'] ?? 0) ?>">
            <div class="global-chat-message-meta">
              <strong><?= Http::escape($message['character_name'] ?? '') ?></strong>
              <span><?= Http::escape($timeLabel) ?></span>
            </div>
            <p><?= Http::escape($message['message'] ?? '') ?></p>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="global-chat-empty" data-chat-empty>
          <span aria-hidden="true">✧</span>
          <strong><?= !empty($schemaReady) ? 'Todavía no hay mensajes capturados.' : 'Esperando la conexión con el reino.' ?></strong>
          <p><?= !empty($schemaReady) ? 'Cuando alguien escriba en el canal Global del juego, aparecerá aquí.' : 'Los mensajes aparecerán cuando el puente de Eluna esté activo.' ?></p>
        </div>
      <?php endif; ?>
    </div>

    <footer class="global-chat-panel-foot">
      <span class="global-chat-refresh-dot"></span>
      <span data-chat-refresh-label>Actualización automática cada 4 segundos</span>
      <span class="global-chat-readonly">SOLO LECTURA</span>
    </footer>
  </section>

  <?php if (!empty($canSendAnnouncements)): ?>
    <section class="panel global-chat-announcement">
      <div class="global-chat-announcement-heading">
        <div>
          <div class="eyebrow">HERRAMIENTA EXCLUSIVA DE LA CUENTA AUTORIZADA</div>
          <h2>Anuncio del servidor</h2>
          <p>Este mensaje no se publica como jugador ni dentro del canal Global. El worldserver lo difundirá como mensaje del sistema a todos los jugadores conectados.</p>
        </div>
        <span class="global-chat-owner-mark" aria-label="Cuenta autorizada">Y</span>
      </div>
      <form class="form global-chat-announcement-form" method="post" action="/chat-global/anuncio">
        <?= \Yaniel\Core\Csrf::field() ?>
        <label for="global-server-announcement">Mensaje para todo el reino</label>
        <textarea id="global-server-announcement" name="message" rows="3" maxlength="240" minlength="1" required placeholder="Escribe el anuncio que recibirán los jugadores..." <?= empty($bridgeOnline) ? 'disabled' : '' ?>></textarea>
        <div class="global-chat-announcement-actions">
          <small>Máximo 240 caracteres · Se envía a todos los jugadores conectados.</small>
          <button class="button button-gold" type="submit" <?= empty($bridgeOnline) ? 'disabled' : '' ?>>Difundir anuncio</button>
        </div>
        <?php if (empty($bridgeOnline)): ?>
          <p class="global-chat-offline-note">No se puede enviar mientras el puente de Eluna esté desconectado.</p>
        <?php endif; ?>
      </form>
    </section>
  <?php else: ?>
    <p class="global-chat-permission-note">Los anuncios del servidor están reservados a la cuenta autorizada. Los jugadores y los demás GM solo pueden visualizar el chat.</p>
  <?php endif; ?>
</section>

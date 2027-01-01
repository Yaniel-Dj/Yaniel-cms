<?php use Yaniel\Core\Http; ?>
<div class="admin-page">
  <section class="page-heading">
    <div class="eyebrow">GESTIÓN DEL REINO</div>
    <h1>Yaniel Mail</h1>
    <p>Comprueba la conexión privada entre YanielCMS y los buzones internos de Yaniel Mail.</p>
    <p><a class="chip" href="/admin">← Volver al Panel GM</a></p>
  </section>

  <section class="panel admin-panel">
    <div class="section-heading">
      <div><h2>Configuración detectada</h2><p class="muted">La URL y el secreto de integración se leen del archivo privado .env; el secreto nunca se muestra.</p></div>
      <span class="tag"><?= !empty($mailSettings['enabled']) ? 'Conexión configurada' : 'Falta configuración' ?></span>
    </div>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th>Servicio</th><td><?= Http::escape((string) $mailSettings['provider']) ?></td></tr>
          <tr><th>Estado</th><td><?= !empty($mailSettings['enabled']) ? 'Preparado para enviar' : 'No configurado' ?></td></tr>
          <tr><th>Servidor API</th><td><?= Http::escape((string) $mailSettings['host']) ?></td></tr>
          <tr><th>Puerto</th><td><?= (int) $mailSettings['port'] ?></td></tr>
          <tr><th>Protección</th><td><?= Http::escape((string) $mailSettings['encryption']) ?></td></tr>
          <tr><th>Autenticación API</th><td><?= !empty($mailSettings['authenticated']) ? 'Configurada' : 'Falta secreto' ?></td></tr>
          <tr><th>Remitente</th><td><?= Http::escape((string) $mailSettings['from_name']) ?> · <?= Http::escape((string) $mailSettings['from']) ?></td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel admin-panel">
    <h2>Enviar mensaje de prueba</h2>
    <p class="muted">El destinatario debe ser una cuenta activa de Yaniel Mail. El mensaje aparecerá en su bandeja privada.</p>
    <form method="post" action="/admin-correo.php" class="form admin-form">
      <input type="hidden" name="_csrf" value="<?= Http::escape(\Yaniel\Core\Csrf::token()) ?>">
      <label for="test_recipient">Destinatario de prueba</label>
      <input id="test_recipient" type="email" name="test_recipient" maxlength="254" placeholder="jugador@yaniel.mail" required autocomplete="email">
      <button class="button button-gold" type="submit" <?= empty($mailSettings['enabled']) ? 'disabled' : '' ?>>Enviar mensaje de prueba</button>
    </form>
    <?php if (empty($mailSettings['enabled'])): ?>
      <div class="alert error">Configura YANIEL_MAIL_API_URL y YANIEL_MAIL_API_SECRET en el archivo privado .env de YanielCMS. El mismo secreto debe estar configurado en Yaniel Mail.</div>
    <?php endif; ?>
  </section>
</div>

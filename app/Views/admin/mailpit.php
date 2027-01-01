<?php use Yaniel\Core\Http; ?>
<div class="admin-page">
  <section class="page-heading">
    <div class="eyebrow">GESTIÓN DEL REINO</div>
    <h1>Correo y SMTP</h1>
    <p>Prueba el envío de correo de YanielCMS. En Laragon se utiliza Mailpit; en el VPS podrás configurar un servidor SMTP real.</p>
    <p><a class="chip" href="/admin">← Volver al Panel GM</a> <a class="chip" href="http://localhost:8025" target="_blank" rel="noopener noreferrer">Abrir bandeja Mailpit ↗</a></p>
  </section>

  <?php if (!empty($flash)): ?>
    <div class="alert <?= ($flash['type'] ?? '') === 'success' ? 'success' : 'error' ?>" role="status"><?= Http::escape((string) ($flash['message'] ?? '')) ?></div>
  <?php endif; ?>

  <section class="panel admin-panel">
    <div class="section-heading">
      <div><h2>Configuración detectada</h2><p class="muted">Las credenciales se leen del archivo privado .env y nunca se muestran en esta página.</p></div>
      <span class="tag"><?= !empty($mailSettings['enabled']) ? 'Envío habilitado' : 'Envío deshabilitado' ?></span>
    </div>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th>Servicio</th><td><?= Http::escape((string) $mailSettings['provider']) ?></td></tr>
          <tr><th>Estado</th><td><?= !empty($mailSettings['enabled']) ? 'Preparado para enviar' : 'No configurado' ?></td></tr>
          <tr><th>Servidor</th><td><?= Http::escape((string) $mailSettings['host']) ?></td></tr>
          <tr><th>Puerto</th><td><?= (int) $mailSettings['port'] ?></td></tr>
          <tr><th>Cifrado</th><td><?= Http::escape((string) $mailSettings['encryption']) ?></td></tr>
          <tr><th>Autenticación SMTP</th><td><?= !empty($mailSettings['authenticated']) ? 'Activada' : 'No requerida' ?></td></tr>
          <tr><th>Remitente</th><td><?= Http::escape((string) $mailSettings['from_name']) ?> · <?= Http::escape((string) $mailSettings['from']) ?></td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel admin-panel">
    <h2>Enviar correo de prueba</h2>
    <p class="muted">Escribe cualquier dirección válida. Con Mailpit el mensaje queda capturado localmente y no se entrega a una bandeja externa.</p>
    <form method="post" action="/admin-correo.php" class="form admin-form">
      <input type="hidden" name="_csrf" value="<?= Http::escape(\Yaniel\Core\Csrf::token()) ?>">
      <label for="test_recipient">Destinatario de prueba</label>
      <input id="test_recipient" type="email" name="test_recipient" maxlength="254" placeholder="prueba@ejemplo.local" required autocomplete="email">
      <button class="button button-gold" type="submit" <?= empty($mailSettings['enabled']) ? 'disabled' : '' ?>>Enviar correo de prueba</button>
    </form>
    <?php if (empty($mailSettings['enabled'])): ?>
      <div class="alert error">El envío está desactivado. En Laragon entra usando localhost o un dominio terminado en .test, .local o .localhost. Para otros entornos configura MAIL_* en el archivo .env.</div>
    <?php endif; ?>
  </section>

  <section class="panel admin-panel">
    <h2>Configuración manual para el VPS</h2>
    <p class="muted">Estas variables se guardan en .env, nunca en la base de datos. No publiques ese archivo ni compartas sus contraseñas.</p>
    <pre><code>MAIL_ENABLED=true
MAIL_HOST=smtp.tu-dominio.com
MAIL_PORT=587
MAIL_ENCRYPTION=starttls
MAIL_USERNAME=tu-usuario
MAIL_PASSWORD=tu-clave
MAIL_FROM_ADDRESS=noreply@tu-dominio.com
MAIL_FROM_NAME="YanielCMS"
MAIL_TIMEOUT=8</code></pre>
  </section>
</div>

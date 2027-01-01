<section class="auth-card" style="max-width:560px;margin:40px auto">
  <div class="auth-card-heading">
    <div class="auth-card-mark" aria-hidden="true">Y</div>
    <div><span class="eyebrow">SEGURIDAD DE LA CUENTA</span><h2>Crear nueva contraseña</h2></div>
  </div>
  <?php if (empty($tokenValid)): ?>
    <div class="alert error">Este enlace no es válido, ha caducado o ya se utilizó. Solicita uno nuevo.</div>
    <p class="auth-form-footer"><a href="/recuperar">Solicitar otro enlace</a></p>
  <?php else: ?>
    <div class="auth-form-intro"><p>Elige una contraseña nueva para tu cuenta. Debe tener entre 6 y 16 caracteres.</p></div>
    <form class="form auth-form" method="post" action="/restablecer">
      <?= \Yaniel\Core\Csrf::field() ?>
      <input type="hidden" name="token" value="<?= \Yaniel\Core\Http::escape($token) ?>">
      <label>Nueva contraseña
        <input type="password" name="password" minlength="6" maxlength="16" required autocomplete="new-password">
      </label>
      <label>Repetir contraseña
        <input type="password" name="password_confirm" minlength="6" maxlength="16" required autocomplete="new-password">
      </label>
      <button class="button auth-submit" type="submit">Guardar nueva contraseña</button>
    </form>
  <?php endif; ?>
</section>

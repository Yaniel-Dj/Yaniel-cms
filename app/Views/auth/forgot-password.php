<section class="auth-card" style="max-width:560px;margin:40px auto">
  <div class="auth-card-heading">
    <div class="auth-card-mark" aria-hidden="true">Y</div>
    <div><span class="eyebrow">SEGURIDAD DE LA CUENTA</span><h2>He olvidado mi contraseña</h2></div>
  </div>
  <div class="auth-form-intro">
    <p>Escribe la dirección de Yaniel Mail asociada a tu cuenta. Si la cuenta está activa y el buzón coincide, enviaremos un enlace de recuperación.</p>
  </div>
  <form class="form auth-form" method="post" action="/recuperar">
    <?= \Yaniel\Core\Csrf::field() ?>
    <label>Correo de Yaniel Mail
      <input type="email" name="email" maxlength="254" required autocomplete="email" placeholder="jugador@yaniel.mail">
    </label>
    <label class="auth-captcha-label">Verificación matemática · <?= \Yaniel\Core\Http::escape($captchaQuestion) ?>
      <input name="captcha_answer" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="2" required autocomplete="off" placeholder="Resultado">
    </label>
    <?= $captchaTokenField ?>
    <button class="button auth-submit" type="submit">Enviar enlace de recuperación</button>
  </form>
  <p class="auth-form-footer"><a href="/#login">Volver al inicio de sesión</a></p>
</section>

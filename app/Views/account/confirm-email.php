<section class="auth-card" style="max-width:560px;margin:40px auto">
  <div class="auth-card-heading"><div class="auth-card-mark" aria-hidden="true">Y</div><div><span class="eyebrow">SEGURIDAD DE LA CUENTA</span><h2>Confirmar correo electrónico</h2></div></div>
  <?php if (empty($tokenValid)): ?>
    <div class="alert error">Este enlace no es válido, ha caducado o ya se utilizó. Vuelve a Mi cuenta y solicita otro.</div>
    <p class="auth-form-footer"><a href="/cuenta?tab=seguridad">Volver a Seguridad</a></p>
  <?php else: ?>
    <p>Al confirmar, YanielCMS guardará esta dirección en los campos <strong>email</strong> y <strong>reg_mail</strong> de tu cuenta de AzerothCore.</p>
    <form class="form auth-form" method="post" action="/cuenta/correo/confirmar">
      <?= \Yaniel\Core\Csrf::field() ?>
      <input type="hidden" name="token" value="<?= \Yaniel\Core\Http::escape($token) ?>">
      <button class="button auth-submit" type="submit">Confirmar y vincular correo</button>
    </form>
  <?php endif; ?>
</section>

<section class="auth-card" style="max-width:560px;margin:40px auto">
  <div class="auth-card-heading"><div class="auth-card-mark" aria-hidden="true">Y</div><div><span class="eyebrow">ACTIVACIÓN DE CUENTA</span><h2>Confirmar cuenta de YanielCMS</h2></div></div>
  <?php if (empty($tokenValid)): ?>
    <div class="alert error">Este enlace no es válido, ha caducado o ya se utilizó. Solicita un nuevo registro o contacta con la administración.</div>
    <p class="auth-form-footer"><a href="/#login">Volver al inicio de sesión</a></p>
  <?php else: ?>
    <p>Confirma que tienes acceso al buzón de Yaniel Mail para activar tu cuenta de juego.</p>
    <form class="form auth-form" method="post" action="/activar">
      <?= \Yaniel\Core\Csrf::field() ?>
      <input type="hidden" name="token" value="<?= \Yaniel\Core\Http::escape($token) ?>">
      <button class="button auth-submit" type="submit">Activar mi cuenta</button>
    </form>
  <?php endif; ?>
</section>

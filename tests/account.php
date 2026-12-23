<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$view = file_get_contents($root . '/app/Views/account/index.php');
$controller = file_get_contents($root . '/app/Controllers/AccountController.php');
$css = file_get_contents($root . '/assets/css/account.css');
$js = file_get_contents($root . '/assets/js/account.js');
$profileImageService = file_get_contents($root . '/app/Services/ProfileImageService.php');

if (!str_contains($view, 'accept="image/jpeg,image/png,image/webp,image/gif"')) {
    fwrite(STDERR, "El selector de fotos de perfil debe permitir WEBP.\\n");
    exit(1);
}
if (!str_contains($js, "'image/webp'")) {
    fwrite(STDERR, "La vista previa de fotos de perfil debe aceptar WEBP.\\n");
    exit(1);
}
if (
    !str_contains($profileImageService, "'image/webp' => IMAGETYPE_WEBP")
    || !str_contains($profileImageService, "IMAGETYPE_WEBP => function_exists('imagecreatefromwebp')")
    || !str_contains($profileImageService, "'avatar_' . bin2hex(random_bytes(16)) . '.jpg'")
) {
    fwrite(STDERR, "El servicio de fotos de perfil debe decodificar WEBP y generar el avatar optimizado compatible.\\n");
    exit(1);
}


$requiredViewFragments = [
    'class="cuenta-tabs"',
    'class="seccion-cuenta',
    "'personajes' => '👥 ' . Translator::t('my_characters')",
    "'password' => '🔑 ' . Translator::t('change_password')",
    "'historial' => '📜 ' . Translator::t('purchase_history')",
    "'canjear' => '🎁 ' . Translator::t('redeem_code')",
    "'rifa' => '🎟️ ' . Translator::t('current_raffle')",
    'name="action" value="change_password"',
    'name="action" value="redeem_code"',
    'name="action" value="buy_raffle_ticket"',
    'id="countdown-cuenta"',
    'tabla-participantes-cuenta',
];

if (str_contains($view, 'restore_character') || str_contains($controller, 'restore_character')) {
    fwrite(STDERR, "La recuperación de personajes sigue presente en Mi cuenta.\n");
    exit(1);
}

foreach ($requiredViewFragments as $fragment) {
    if (!str_contains($view, $fragment)) {
        fwrite(STDERR, "Falta en la vista de cuenta: {$fragment}\n");
        exit(1);
    }
}

foreach (['change_password', 'redeem_code', 'buy_raffle_ticket'] as $action) {
    if (!str_contains($controller, "case '{$action}'")) {
        fwrite(STDERR, "Falta la acción MVC: {$action}\n");
        exit(1);
    }
}

foreach (['.cuenta-tabs', '.seccion-cuenta', '.char-card', '.rifa-card-cuenta', '.tabla-participantes-cuenta'] as $selector) {
    if (!str_contains($css, $selector)) {
        fwrite(STDERR, "Falta el estilo de cuenta: {$selector}\n");
        exit(1);
    }
}

if (!str_contains($js, 'countdown-cuenta') || !str_contains($js, 'setInterval') || !str_contains($js, 'timer = null')) {
    fwrite(STDERR, "No se encontró el contador de la rifa.\n");
    exit(1);
}

if (substr_count($view, 'Csrf::field()') !== 3) {
    fwrite(STDERR, "Cada formulario de Mi cuenta debe incluir protección CSRF.\n");
    exit(1);
}

echo "OK: las cinco pestañas, las tres acciones, CSRF, el diseño y el contador de Mi cuenta están presentes.\n";

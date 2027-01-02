<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/storage/yaniel-mail/app/bootstrap.php';

use Yaniel\Services\EmailTemplateService;

$html = \\Yaniel\\Services\\EmailTemplateService::render(
    'Restablecer contraseña',
    '<p>Hola <strong>Yaniel</strong>. Recibimos una solicitud para cambiar tu contraseña.</p>',
    'https://example.test/restablecer?token=abc123',
    'Crear nueva contraseña',
    'El enlace caduca en 30 minutos y solo puede utilizarse una vez.'
);
$clean = sanitize_message_html($html);

$checks = [
    'branded_header_keeps_its_background' => str_contains($clean, 'background-color:#142238'),
    'main_card_keeps_its_border_and_radius' => str_contains($clean, 'border:1px solid #dce3ed') && str_contains($clean, 'border-radius:16px'),
    'button_keeps_its_inline_styles' => str_contains($clean, 'background-color:#d7b66d') && str_contains($clean, 'display:inline-block'),
    'action_link_is_preserved' => str_contains($clean, 'href="https://example.test/restablecer?token=abc123"') && str_contains($clean, 'Crear nueva contraseña'),
    'security_notice_is_preserved' => str_contains($clean, 'El enlace caduca en 30 minutos'),
    'no_style_blocks_or_active_content' => !str_contains($clean, '<style') && !str_contains($clean, '<script'),
];

$hostile = sanitize_message_html(
    '<p style="color:#123456;background-image:url(https://evil.test/x);position:fixed;display:none">Texto</p>'
    . '<script>alert(1)</script><a href="javascript:alert(1)">enlace</a>'
);
$checks['unsafe_css_and_javascript_are_removed'] = !str_contains($hostile, 'url(')
    && !str_contains($hostile, 'position:fixed')
    && !str_contains($hostile, 'display:none')
    && !str_contains($hostile, 'javascript:')
    && !str_contains($hostile, '<script');

foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if (in_array(false, $checks, true)) {
    exit(1);
}
echo "OK: las plantillas HTML conservan su diseño y el filtro bloquea CSS peligroso y contenido activo.\n";

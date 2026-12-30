<?php
declare(strict_types=1);

define('YANIEL_ROOT', dirname(__DIR__));
require YANIEL_ROOT . '/app/Core/Env.php';
require YANIEL_ROOT . '/app/Core/Session.php';
require YANIEL_ROOT . '/app/Core/Captcha.php';
require YANIEL_ROOT . '/app/Core/LoginThrottle.php';

use Yaniel\\Core\\Captcha;
use Yaniel\\Core\\LoginThrottle;

session_save_path(sys_get_temp_dir());
session_id('yaniel-auth-security-' . bin2hex(random_bytes(8)));
session_start();

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

$question = Captcha::question('test-login');
expect((bool) preg_match('/^(\\d+) \\+ (\\d+) = \\?$/', $question, $parts), 'El CAPTCHA debe generar una suma sencilla.');
$tokenField = Captcha::tokenField('test-login');
expect((bool) preg_match('/value="([a-f0-9]{48})"/', $tokenField, $token), 'El CAPTCHA debe generar un token de sesión.');
$answer = (string) ((int) $parts[1] + (int) $parts[2]);
expect(Captcha::verify('test-login', $token[1], $answer), 'El resultado correcto debe aceptarse.');
expect(!Captcha::verify('test-login', $token[1], $answer), 'El token del CAPTCHA no debe poder reutilizarse.');

$question = Captcha::question('test-register');
preg_match('/^(\\d+) \\+ (\\d+) = \\?$/', $question, $parts);
$tokenField = Captcha::tokenField('test-register');
preg_match('/value="([a-f0-9]{48})"/', $tokenField, $token);
$answer = (string) ((int) $parts[1] + (int) $parts[2]);
expect(!Captcha::verify('test-register', $token[1], (string) ($answer + 1)), 'Una respuesta incorrecta debe rechazarse.');

$key = 'test-' . bin2hex(random_bytes(12));
expect(LoginThrottle::hit($key, 1, 60), 'El primer intento debe permitirse.');
expect(!LoginThrottle::hit($key, 1, 60), 'El segundo intento debe bloquearse.');
LoginThrottle::clear($key);

session_destroy();
echo "Pruebas de CAPTCHA y limitador superadas.\\n";

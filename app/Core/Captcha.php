<?php
declare(strict_types=1);

namespace Yaniel\\Core;

/** CAPTCHA matemático local, ligado a la sesión y validado exclusivamente en servidor. */
final class Captcha
{
    private static function ensure(string $scope): array
    {
        Session::start();
        $scope = preg_replace('/[^a-z0-9_-]/i', '', $scope) ?: 'auth';
        $key = '_captcha_' . $scope;
        $challenge = $_SESSION[$key] ?? null;

        if (!is_array($challenge) || !isset($challenge['token'], $challenge['answer']) || (int) ($challenge['expires'] ?? 0) < time()) {
            $left = random_int(2, 9);
            $right = random_int(1, 9);
            $token = bin2hex(random_bytes(24));
            $challenge = [
                'token' => $token,
                'answer' => hash('sha256', (string) ($left + $right)),
                'expires' => time() + 900,
                'question' => $left . ' + ' . $right . ' = ?',
            ];
            $_SESSION[$key] = $challenge;
        }

        return $challenge;
    }

    public static function question(string $scope): string
    {
        return (string) self::ensure($scope)['question'];
    }

    public static function tokenField(string $scope): string
    {
        $token = (string) self::ensure($scope)['token'];
        return '<input type="hidden" name="captcha_token" value="' . htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }

    public static function verify(string $scope, ?string $token, ?string $answer): bool
    {
        Session::start();
        $scope = preg_replace('/[^a-z0-9_-]/i', '', $scope) ?: 'auth';
        $key = '_captcha_' . $scope;
        $challenge = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        if (!is_array($challenge) || (int) ($challenge['expires'] ?? 0) < time()
            || !is_string($token) || !is_string($answer)
            || !isset($challenge['token'], $challenge['answer'])
            || !hash_equals((string) $challenge['token'], $token)) {
            return false;
        }

        $answer = trim($answer);
        return $answer !== '' && ctype_digit($answer)
            && hash_equals((string) $challenge['answer'], hash('sha256', $answer));
    }
}

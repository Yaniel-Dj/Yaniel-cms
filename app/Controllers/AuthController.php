<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use RuntimeException;
use Throwable;
use Yaniel\Core\{Auth, Captcha, Flash, Guard, Http, LoginThrottle, Translator};
use Yaniel\Models\AccountRepository;
use Yaniel\Models\AccountSecurityLogRepository;
use Yaniel\Services\Srp6Service;

final class AuthController
{
    public function __construct(
        private readonly AccountRepository $accounts = new AccountRepository(),
        private readonly Srp6Service $srp = new Srp6Service()
    ) {}

    public function login(): void
    {
        Guard::post();

        if (!Captcha::verify('login', $_POST['captcha_token'] ?? null, $_POST['captcha_answer'] ?? null)) {
            Flash::set('error', 'La verificación matemática no es correcta. Resuelve el nuevo cálculo e inténtalo otra vez.');
            Http::redirect('/#login');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '' || $password === '' || strlen($username) > 16 || strlen($password) > 128) {
            Flash::set('error', Translator::t('login_invalid'));
            Http::redirect('/#login');
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $accountKey = 'login-account|' . $ip . '|' . strtoupper($username);
        if (!LoginThrottle::hit('login-ip|' . $ip, 50, 900) || !LoginThrottle::hit($accountKey, 5, 900)) {
            Flash::set('error', 'Demasiados intentos. Espera 15 minutos antes de volver a intentarlo.');
            Http::redirect('/#login');
        }

        try {
            $account = $this->accounts->findByUsername($username);
            if (!$account || !$this->srp->verify($username, $password, (string) $account['salt'], (string) $account['verifier'])
                || (int) ($account['locked'] ?? 0) === 1
                || $this->accounts->isBanned((int) $account['id'])) {
                if ($account) {
                    try {
                        (new AccountSecurityLogRepository())->record((int) $account['id'], 'login', 'failure', 'Intento de inicio de sesión rechazado.');
                    } catch (Throwable $logError) {
                        error_log('[auth:security-log] ' . $logError->getMessage());
                    }
                }
                Flash::set('error', Translator::t('login_invalid'));
                Http::redirect('/#login');
            }

            $gmLevel = $this->accounts->gmLevel((int) $account['id']);
            LoginThrottle::clear($accountKey);
            Auth::login((int) $account['id'], (string) $account['username'], $gmLevel >= 4);

            try {
                (new AccountSecurityLogRepository())->record((int) $account['id'], 'login', 'success', 'Inicio de sesión correcto.');
            } catch (Throwable $logError) {
                error_log('[auth:security-log] ' . $logError->getMessage());
            }

            Flash::set('success', 'Bienvenido, ' . (string) $account['username'] . '.');
            Http::redirect('/');
        } catch (Throwable $error) {
            error_log('[auth:login] ' . $error->getMessage());
            Flash::set('error', Translator::t('error'));
            Http::redirect('/#login');
        }
    }

    public function register(): void
    {
        Guard::post();

        if (!Captcha::verify('register', $_POST['captcha_token'] ?? null, $_POST['captcha_answer'] ?? null)) {
            Flash::set('error', 'La verificación matemática no es correcta. Resuelve el nuevo cálculo e inténtalo otra vez.');
            Http::redirect('/#register');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if (!preg_match('/^[A-Za-z0-9]{3,16}$/', $username) || strlen($password) < 6
            || strlen($password) > 16 || $password !== $confirm) {
            Flash::set('error', Translator::t('register_invalid'));
            Http::redirect('/#register');
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!LoginThrottle::hit('register|' . $ip, 5, 3600)) {
            Flash::set('error', 'Se alcanzó el límite de registros desde esta conexión. Inténtalo más tarde.');
            Http::redirect('/#register');
        }

        try {
            if (!$this->srp->available()) {
                throw new RuntimeException('GMP extension missing.');
            }
            if ($this->accounts->findByUsername($username)) {
                Flash::set('error', Translator::t('register_exists'));
                Http::redirect('/#register');
            }

            $pair = $this->srp->createVerifier($username, $password);
            $expansion = max(0, min(3, (int) \Yaniel\Core\Env::get('GAME_EXPANSION', '2')));
            $this->accounts->create($username, $pair['salt'], $pair['verifier'], $ip, $expansion);
            Flash::set('success', Translator::t('register_ok'));
            Http::redirect('/#login');
        } catch (Throwable $error) {
            if ((string) $error->getCode() === '23000') {
                Flash::set('error', Translator::t('register_exists'));
            } else {
                error_log('[auth:register] ' . $error->getMessage());
                Flash::set('error', Translator::t('error'));
            }
            Http::redirect('/#register');
        }
    }

    public function logout(): void
    {
        Guard::post();
        if (Auth::check()) {
            try {
                (new AccountSecurityLogRepository())->record((int) Auth::id(), 'logout', 'success', 'Cierre de sesión correcto.');
            } catch (Throwable $logError) {
                error_log('[auth:security-log] ' . $logError->getMessage());
            }
        }
        Auth::logout();
        Http::redirect('/');
    }
}

<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use RuntimeException;
use Throwable;
use Yaniel\Core\{Auth, Captcha, Flash, Guard, Http, Translator};
use Yaniel\Models\AccountRepository;
use Yaniel\Models\AccountActivationRepository;
use Yaniel\Models\AccountSecurityLogRepository;
use Yaniel\Services\{Srp6Service, AccountMailService, MailService};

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

        try {
            $account = $this->accounts->findByUsername($username);
            if (!$account || !$this->srp->verify(
                $username,
                $password,
                (string) $account['salt'],
                (string) $account['verifier']
            ) || (int) ($account['locked'] ?? 0) === 1) {
                if ($account) {
                    try {
                        (new AccountSecurityLogRepository())->record(
                            (int) $account['id'],
                            'login',
                            'failure',
                            'Intento de inicio de sesión rechazado.'
                        );
                    } catch (Throwable $logError) {
                        error_log('[auth:security-log] ' . $logError->getMessage());
                    }
                }

                Flash::set('error', Translator::t('login_invalid'));
                Http::redirect('/#login');
            }

            $activationStatus = (new AccountActivationRepository())->statusFor((int) $account['id']);
            if ($activationStatus !== 'active') {
                Flash::set(
                    'error',
                    $activationStatus === 'pending'
                        ? 'Debes confirmar el enlace enviado a tu buzón de Yaniel Mail.'
                        : 'Tu cuenta está desactivada. Contacta con la administración.'
                );
                Http::redirect('/#login');
                return;
            }

            $gmLevel = $this->accounts->gmLevel((int) $account['id']);
            Auth::login((int) $account['id'], (string) $account['username'], $gmLevel >= 4);

            try {
                (new AccountSecurityLogRepository())->record(
                    (int) $account['id'],
                    'login',
                    'success',
                    'Inicio de sesión correcto.'
                );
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
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if (!preg_match('/^[A-Za-z0-9]{3,16}$/', $username) || strlen($password) < 6
            || strlen($password) > 16 || $password !== $confirm) {
            Flash::set('error', Translator::t('register_invalid'));
            Http::redirect('/#register');
            return;
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !str_ends_with($email, '@yaniel.mail')) {
            Flash::set('error', 'Para registrar tu cuenta necesitas una dirección de Yaniel Mail, por ejemplo jugador@yaniel.mail.');
            Http::redirect('/#register');
            return;
        }

        try {
            if (!(new MailService())->verifyMailbox($email)) {
                Flash::set('error', 'No encontramos un buzón activo con esa dirección de Yaniel Mail. Crea primero tu correo e inténtalo de nuevo.');
                Http::redirect('/#register');
                return;
            }
            if (!$this->srp->available()) {
                throw new RuntimeException('GMP extension missing.');
            }
            if ($this->accounts->findByUsername($username)) {
                Flash::set('error', Translator::t('register_exists'));
                Http::redirect('/#register');
                return;
            }
            if ($this->accounts->emailExists($email, 0)) {
                Flash::set('error', 'Ese correo ya está asociado a otra cuenta.');
                Http::redirect('/#register');
                return;
            }

            $pair = $this->srp->createVerifier($username, $password);
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $expansion = max(0, min(3, (int) \Yaniel\Core\Env::get('GAME_EXPANSION', '2')));
            $accountId = $this->accounts->create($username, $pair['salt'], $pair['verifier'], $ip, $expansion, $email);
            $activation = new AccountActivationRepository();
            try {
                $token = $activation->registerPending($accountId, $email);
                (new AccountMailService())->sendActivationLink($email, $username, $token);
            } catch (Throwable $registrationError) {
                try { $activation->deleteRegistration($accountId); } catch (Throwable $cleanupError) {
                    error_log('[auth:register:activation-cleanup] ' . $cleanupError->getMessage());
                }
                try { $this->accounts->deleteCreatedAccount($accountId); } catch (Throwable $cleanupError) {
                    error_log('[auth:register:account-cleanup] ' . $cleanupError->getMessage());
                }
                throw $registrationError;
            }

            Flash::set('success', 'Cuenta creada. Revisa tu buzón de Yaniel Mail y confirma el enlace para activarla automáticamente. El enlace caduca en 24 horas.');
            Http::redirect('/#login');
        } catch (Throwable $error) {
            if ((string) $error->getCode() === '23000') {
                Flash::set('error', Translator::t('register_exists'));
            } else {
                error_log('[auth:register] ' . $error->getMessage());
                Flash::set('error', 'No se pudo comprobar Yaniel Mail o completar el registro. Revisa la conexión de integración e inténtalo de nuevo.');
            }
            Http::redirect('/#register');
        }
    }

    public function activateForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $valid = false;
        try {
            $valid = (new AccountActivationRepository())->isActivationTokenValid($token);
        } catch (Throwable $error) {
            error_log('[auth:activate-check] ' . $error->getMessage());
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Referrer-Policy: no-referrer');
        \Yaniel\Core\View::render('auth/activate', [
            'pageTitle' => 'Activar cuenta',
            'token' => $valid ? $token : '',
            'tokenValid' => $valid,
            'flash' => Flash::take(),
        ]);
    }

    public function activateAction(): void
    {
        Guard::post();
        $token = trim((string) ($_POST['token'] ?? ''));
        try {
            $activated = (new AccountActivationRepository())->activateByToken($token);
            if ($activated) {
                Flash::set('success', '¡Tu cuenta está activada! Ya puedes iniciar sesión.');
            } else {
                Flash::set('error', 'El enlace de activación no es válido, ha caducado o ya se utilizó.');
            }
        } catch (Throwable $error) {
            error_log('[auth:activate] ' . $error->getMessage());
            Flash::set('error', 'No se pudo activar la cuenta. Inténtalo más tarde.');
        }
        Http::redirect('/#login');
    }

    public function logout(): void
    {
        Guard::post();
        if (Auth::check()) {
            try {
                (new AccountSecurityLogRepository())->record(
                    (int) Auth::id(),
                    'logout',
                    'success',
                    'Cierre de sesión correcto.'
                );
            } catch (Throwable $logError) {
                error_log('[auth:security-log] ' . $logError->getMessage());
            }
        }

        Auth::logout();
        Http::redirect('/');
    }
}

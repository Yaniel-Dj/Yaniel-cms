<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Flash, Guard, Http, Translator, View};
use Yaniel\Models\{AccountProfileRepository, AccountRepository, AccountSecurityLogRepository, CharacterRepository, RaffleRepository, ShopRepository};
use Yaniel\Services\{AccountService, GiftCodeService, ProfileImageService, RaffleService};

/**
 * Account page controller.
 * Keeps the five account sections and supported actions while
 * delegating database and game-server work to the MVC services/repositories.
 */
final class AccountController
{
    private const VALID_TABS = ['inicio', 'perfil', 'seguridad', 'personajes', 'password', 'historial', 'canjear', 'rifa'];

    public function action(): void
    {
        Guard::login();
        Guard::post();

        $accountId = (int) Auth::id();
        $operationKey = (string) ($_POST['_operation'] ?? '');
        $type = (string) ($_POST['action'] ?? '');
        $tab = 'inicio';

        try {
            switch ($type) {
                case 'change_password':
                    $tab = 'password';
                    [$ok, $message] = (new AccountService())->changePassword(
                        $accountId,
                        (int) ($_POST['char_guid'] ?? 0),
                        (string) ($_POST['pass_actual'] ?? ''),
                        (string) ($_POST['pass_nueva'] ?? ''),
                        (string) ($_POST['pass_nueva2'] ?? ''),
                        $operationKey
                    );
                    break;

                case 'buy_raffle_ticket':
                    $tab = 'rifa';
                    [$ok, $message] = (new RaffleService())->buy(
                        $accountId,
                        (int) ($_POST['char_guid_rifa'] ?? 0),
                        (int) ($_POST['cantidad'] ?? 1),
                        $operationKey
                    );
                    break;

                case 'redeem_code':
                    $tab = 'canjear';
                    [$ok, $message] = (new GiftCodeService())->redeem(
                        $accountId,
                        (int) ($_POST['char_guid_canjear'] ?? 0),
                        (string) ($_POST['codigo'] ?? '')
                    );
                    break;

                default:
                    $ok = false;
                    $message = 'Acción no válida.';
                    $postedTab = (string) ($_POST['return_tab'] ?? 'personajes');
                    $tab = in_array($postedTab, self::VALID_TABS, true) ? $postedTab : 'inicio';
                    break;
            }
        } catch (Throwable $error) {
            error_log('[account:action] ' . $error->getMessage());
            $ok = false;
            $message = 'No se pudo completar la operación. Revisa los datos e inténtalo de nuevo.';
        }

        if ($ok && $type === 'change_password') {
            try {
                (new AccountSecurityLogRepository())->record($accountId, 'password_change', 'success', 'Contraseña de juego actualizada.');
            } catch (Throwable $logError) {
                error_log('[account:security-log] ' . $logError->getMessage());
            }
        }

        Flash::set($ok ? 'success' : 'error', (string) $message);
        Http::redirect('/cuenta?tab=' . rawurlencode($tab));
    }

    public function avatarAction(): void
    {
        Guard::login();
        Guard::post();
        $accountId = (int) Auth::id();
        $profiles = new AccountProfileRepository();
        $images = new ProfileImageService();
        try {
            $action = (string) ($_POST['avatar_action'] ?? 'upload');
            if ($action === 'delete') {
                $old = $profiles->removeAvatar($accountId);
                $images->delete($old);
                Flash::set('success', 'Foto de perfil eliminada.');
                $this->logSecurity($accountId, 'profile_update', 'success', 'Foto de perfil eliminada.');
            } elseif ($action === 'upload') {
                $new = $images->save($_FILES['avatar'] ?? []);
                $old = $profiles->avatarFor($accountId);
                $profiles->saveAvatar($accountId, $new);
                if ($old !== $new) $images->delete($old);
                Flash::set('success', 'Foto de perfil actualizada.');
                $this->logSecurity($accountId, 'profile_update', 'success', 'Foto de perfil actualizada.');
            } else { throw new \RuntimeException('Acción de foto no válida.'); }
        } catch (Throwable $error) {
            error_log('[account:avatar] ' . $error->getMessage());
            Flash::set('error', $error instanceof \RuntimeException ? $error->getMessage() : 'No se pudo actualizar la foto de perfil.');
        }
        Http::redirect('/cuenta?tab=perfil');
    }

    public function frameAction(): void
    {
        Guard::login();
        Guard::post();

        $allowedFrames = ['marco-bronce', 'marco-arcano', 'marco-legendario', 'marco-esmeralda', 'marco-escarcha', 'marco-sombra'];
        $frame = (string) ($_POST['avatar_frame'] ?? '');
        if (!in_array($frame, $allowedFrames, true)) {
            Flash::set('error', 'El marco seleccionado no es válido.');
            Http::redirect('/cuenta?tab=perfil');
        }

        try {
            (new AccountProfileRepository())->saveFrame((int) Auth::id(), $frame === 'ninguno' ? '' : $frame);
            Flash::set('success', 'Marco de perfil actualizado.');
            $this->logSecurity((int) Auth::id(), 'profile_update', 'success', 'Marco de perfil actualizado.');
        } catch (Throwable $error) {
            error_log('[account:frame] ' . $error->getMessage());
            Flash::set('error', 'No se pudo guardar el marco de perfil.');
        }
        Http::redirect('/cuenta?tab=perfil');
    }


    public function avatarImageAction(): void
    {
        Guard::login();
        $accountId = (int) Auth::id();
        $filename = (new AccountProfileRepository())->avatarFor($accountId);

        if (!is_string($filename) || !preg_match('/^avatar_[a-f0-9]{32}\\.jpg$/', $filename)) {
            http_response_code(404);
            exit;
        }

        $path = YANIEL_ROOT . '/uploads/perfiles/' . $filename;
        clearstatcache(true, $path);
        if (!is_file($path) || !is_readable($path)) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: image/jpeg');
        header('Content-Disposition: inline; filename="avatar.jpg"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    public function profileAction(): void
    {
        Guard::login();
        Guard::post();

        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        $language = (string) ($_POST['language'] ?? 'es');
        if (mb_strlen($displayName) < 3 || mb_strlen($displayName) > 24
            || !preg_match('/^[\\p{L}\\p{N} _.-]+$/u', $displayName)) {
            Flash::set('error', 'El nombre público debe tener entre 3 y 24 caracteres y solo puede contener letras, números, espacios, punto, guion o guion bajo.');
            Http::redirect('/cuenta?tab=perfil');
        }
        if (!in_array($language, ['es', 'en'], true)) {
            Flash::set('error', 'El idioma seleccionado no es válido.');
            Http::redirect('/cuenta?tab=perfil');
        }

        try {
            (new AccountProfileRepository())->saveProfile((int) Auth::id(), $displayName, $language);
            $_SESSION['lang'] = $language;
            $this->logSecurity((int) Auth::id(), 'profile_update', 'success', 'Nombre público o idioma del perfil actualizado.');
            Flash::set('success', 'Tu perfil se ha actualizado correctamente.');
        } catch (Throwable $error) {
            error_log('[account:profile-save] ' . $error->getMessage());
            Flash::set('error', 'No se pudo guardar el perfil. Comprueba que ejecutaste las migraciones 007 y 008.');
        }
        Http::redirect('/cuenta?tab=perfil');
    }

    public function emailAction(): void
    {
        Guard::login();
        Guard::post();

        try {
            [$ok, $message] = (new AccountService())->changeEmail(
                (int) Auth::id(),
                (string) ($_POST['new_email'] ?? ''),
                (string) ($_POST['current_password'] ?? '')
            );
        } catch (Throwable $error) {
            error_log('[account:email] ' . $error->getMessage());
            $ok = false;
            $message = 'No se pudo actualizar el correo. Comprueba la configuración de la base de datos.';
        }

        if ($ok) {
            try {
                (new AccountSecurityLogRepository())->record((int) Auth::id(), 'email_change', 'success', 'Correo electrónico actualizado.');
            } catch (Throwable $logError) {
                error_log('[account:security-log] ' . $logError->getMessage());
            }
        }
        Flash::set($ok ? 'success' : 'error', (string) $message);
        Http::redirect('/cuenta?tab=seguridad');
    }

    public function index(): void
    {
        Guard::login();

        $accountId = (int) Auth::id();
        $characters = [];
        $purchases = [];
        $raffle = null;
        $participants = [];
        $avatar = null;
        $avatarFrame = 'marco-legendario';
        $avatarUrl = null;
        $displayName = (string) Auth::username();
        $profileLanguage = 'es';
        $accountDetails = [];
        $securityLogs = [];
        try {
            $profileRepository = new AccountProfileRepository();
            $avatar = $profileRepository->avatarFor($accountId);
            $avatarFrame = $profileRepository->frameFor($accountId);
            $displayName = $profileRepository->displayNameFor($accountId) ?? $displayName;
            $profileLanguage = $profileRepository->languageFor($accountId);
        } catch (Throwable $error) {
            error_log('[account:profile] ' . $error->getMessage());
        }
        $allowedFrames = ['marco-bronce', 'marco-arcano', 'marco-legendario', 'marco-esmeralda', 'marco-escarcha', 'marco-sombra'];
        if (!in_array($avatarFrame, $allowedFrames, true)) $avatarFrame = 'marco-legendario';

        // No mostrar URLs rotas: validar nombre y existencia física del archivo antes de exponerlo.
        if (is_string($avatar) && preg_match('/^avatar_[a-f0-9]{32}\\.jpg$/', $avatar)) {
            $avatarPath = YANIEL_ROOT . '/uploads/perfiles/' . $avatar;
            if (is_file($avatarPath) && is_readable($avatarPath)) {
                $avatarUrl = '/cuenta/avatar?v=' . (string) filemtime($avatarPath);
            }
        }

        try {
            $accountDetails = (new AccountRepository())->findById($accountId) ?? [];
        } catch (Throwable $error) {
            error_log('[account:details] ' . $error->getMessage());
        }

        try {
            $characters = (new CharacterRepository())->forAccount($accountId);
        } catch (Throwable $error) {
            error_log('[account:characters] ' . $error->getMessage());
        }

        try {
            $securityLogs = (new AccountSecurityLogRepository())->recentFor($accountId, 20);
        } catch (Throwable $error) {
            error_log('[account:security-logs] ' . $error->getMessage());
        }

        try {
            // The original account page showed the ten most recent purchases.
            $purchases = array_slice((new ShopRepository())->purchaseHistory($accountId), 0, 10);
        } catch (Throwable $error) {
            error_log('[account:purchases] ' . $error->getMessage());
        }

        try {
            $raffleRepository = new RaffleRepository();
            $raffle = $raffleRepository->activeForAccountPage();
            if ($raffle !== null) {
                $participants = $raffleRepository->participants((int) $raffle['id']);
            }
        } catch (Throwable $error) {
            error_log('[account:raffles] ' . $error->getMessage());
        }

        $tab = (string) ($_GET['tab'] ?? 'inicio');
        if (!in_array($tab, self::VALID_TABS, true)) {
            $tab = 'inicio';
        }

        $language = Translator::lang();
        $raffleName = (string) ($raffle['item_nombre'] ?? '');
        if ($raffle !== null && $language === 'en' && !empty($raffle['item_nombre_en'])) {
            $raffleName = (string) $raffle['item_nombre_en'];
        }

        $deadline = $raffle !== null ? strtotime((string) ($raffle['fecha_fin'] ?? '')) : false;

        View::render('account/index', [
            'pageTitle' => Translator::t('my_account'),
            'pageStylesheets' => ['/assets/css/account.css'],
            'pageScripts' => ['/assets/js/account.js'],
            'characters' => $characters,
            'avatarUrl' => $avatarUrl,
            'displayName' => $displayName,
            'profileLanguage' => $profileLanguage,
            'accountDetails' => $accountDetails,
            'securityLogs' => $securityLogs,
            'accountId' => $accountId,
            'accountEmail' => (string) ($accountDetails['email'] ?? ''),
            'accountJoined' => (string) ($accountDetails['joindate'] ?? ''),
            'avatarFrame' => $avatarFrame,
            'avatarFrameUrl' => '/assets/images/avatar-frames/' . $avatarFrame . '.svg',
            'availableAvatarFrames' => [
                'marco-bronce' => 'Bronce',
                'marco-arcano' => 'Arcano',
                'marco-legendario' => 'Legendario',
                'marco-esmeralda' => 'Esmeralda',
                'marco-escarcha' => 'Escarcha',
                'marco-sombra' => 'Sombra',
            ],
            'purchases' => $purchases,
            'raffle' => $raffle,
            'raffleName' => $raffleName,
            'raffleDeadlineMs' => $deadline !== false ? $deadline * 1000 : 0,
            'participants' => $participants,
            'activeTab' => $tab,
            'passwordOperationKey' => bin2hex(random_bytes(24)),
            'raffleOperationKey' => bin2hex(random_bytes(24)),
            'flash' => Flash::take(),
        ]);
    }

    private function logSecurity(int $accountId, string $event, string $status, string $message): void
    {
        try {
            (new AccountSecurityLogRepository())->record($accountId, $event, $status, $message);
        } catch (Throwable $error) {
            error_log('[account:security-log] ' . $error->getMessage());
        }
    }

}

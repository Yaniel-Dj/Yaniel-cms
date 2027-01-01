<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth, Flash, Guard, Http, Translator, View};
use Yaniel\Models\{AccountProfileRepository, AccountRepository, AccountSecurityLogRepository, CharacterRepository, RaffleRepository, ShopRepository};
use Yaniel\Services\{AccountService, GiftCodeService, ProfileAvatarCatalog, ProfileImageService, RaffleService};
use Yaniel\Models\AccountActivationRepository;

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
        $isGm = Auth::isAdmin();
        $profiles = new AccountProfileRepository();
        $images = new ProfileImageService();

        try {
            $action = (string) ($_POST['avatar_action'] ?? 'select');

            if ($action === 'select') {
                $filename = trim((string) ($_POST['avatar_preset'] ?? ''));
                $new = ProfileAvatarCatalog::storageValue($filename);
                $old = $profiles->avatarFor($accountId);
                $profiles->saveAvatar($accountId, $new);
                unset($_SESSION['_yaniel_header_profile_cache']);
                if ($old !== $new) {
                    $images->delete($old);
                }

                Flash::set('success', 'Avatar de perfil actualizado.');
                $this->logSecurity($accountId, 'profile_update', 'success', 'Avatar predeterminado seleccionado: ' . $filename);
            } elseif ($action === 'delete') {
                $old = $profiles->removeAvatar($accountId);
                unset($_SESSION['_yaniel_header_profile_cache']);
                $images->delete($old);
                Flash::set('success', 'Se restauró el avatar predeterminado.');
                $this->logSecurity($accountId, 'profile_update', 'success', 'Avatar de perfil restaurado.');
            } elseif ($action === 'upload') {
                if (!$isGm) {
                    throw new \RuntimeException('Solo los GM pueden subir una imagen personalizada. Elige una de la galería.');
                }

                $new = $images->save($_FILES['avatar'] ?? []);
                $old = $profiles->avatarFor($accountId);
                $profiles->saveAvatar($accountId, $new);
                unset($_SESSION['_yaniel_header_profile_cache']);
                if ($old !== $new) {
                    $images->delete($old);
                }

                Flash::set('success', 'Foto personalizada actualizada.');
                $this->logSecurity($accountId, 'profile_update', 'success', 'Foto de perfil personalizada actualizada por GM.');
            } else {
                throw new \RuntimeException('Acción de foto no válida.');
            }
        } catch (Throwable $error) {
            error_log('[account:avatar] ' . $error->getMessage());
            Flash::set('error', $error instanceof \RuntimeException && !$error instanceof \PDOException ? $error->getMessage() : 'No se pudo actualizar la foto de perfil.');
        }

        Http::redirect('/cuenta?tab=perfil');
    }

    public function avatarImageAction(): void
    {
        Guard::login();
        if (!Auth::isAdmin()) {
            http_response_code(404);
            exit;
        }

        $accountId = (int) Auth::id();
        $headerProfileCache = $_SESSION['_yaniel_header_profile_cache'] ?? null;
        $filename = is_array($headerProfileCache)
            && (int) ($headerProfileCache['account_id'] ?? 0) === $accountId
            && (int) ($headerProfileCache['expires_at'] ?? 0) > time()
            && is_string($headerProfileCache['avatar'] ?? null)
                ? $headerProfileCache['avatar']
                : (new AccountProfileRepository())->avatarFor($accountId);

        if (!is_string($filename) || !preg_match('/^avatar_[a-f0-9]{32}\\.(?:jpg|gif|webp)$/', $filename)) {
            http_response_code(404);
            exit;
        }

        $path = YANIEL_ROOT . '/uploads/perfiles/' . $filename;
        clearstatcache(true, $path);
        if (!is_file($path) || !is_readable($path)) {
            http_response_code(404);
            exit;
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $contentType = match ($extension) {
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: inline; filename="avatar.' . $extension . '"');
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
        if (mb_strlen($displayName) < 3 || mb_strlen($displayName) > 24
            || !preg_match('/^[\\p{L}\\p{N} _.-]+$/u', $displayName)) {
            Flash::set('error', 'El nombre público debe tener entre 3 y 24 caracteres y solo puede contener letras, números, espacios, punto, guion o guion bajo.');
            Http::redirect('/cuenta?tab=perfil');
        }
        try {
            $profiles = new AccountProfileRepository();
            $profiles->saveProfile((int) Auth::id(), $displayName, $profiles->languageFor((int) Auth::id()));
            unset($_SESSION['_yaniel_header_profile_cache']);
            $_SESSION['lang'] = 'es';
            $this->logSecurity((int) Auth::id(), 'profile_update', 'success', 'Nombre público del perfil actualizado.');
            Flash::set('success', 'Tu perfil se ha actualizado correctamente.');
        } catch (Throwable $error) {
            error_log('[account:profile-save] ' . $error->getMessage());
            Flash::set('error', 'No se pudo guardar el perfil. Inténtalo de nuevo.');
        }
        Http::redirect('/cuenta?tab=perfil');
    }

    public function emailAction(): void
    {
        Guard::login();
        Guard::post();

        $accountId = (int) Auth::id();
        try {
            [$ok, $message] = (new AccountService())->changeEmail(
                $accountId,
                trim((string) ($_POST['email'] ?? '')),
                (string) ($_POST['current_password'] ?? '')
            );
            if ($ok) {
                $this->logSecurity($accountId, 'email_change', 'success', 'Correo de recuperación actualizado.');
            }
        } catch (Throwable $error) {
            error_log('[account:email-change] ' . $error->getMessage());
            $ok = false;
            $message = 'No se pudo actualizar el correo. Inténtalo de nuevo.';
        }

        Flash::set($ok ? 'success' : 'error', (string) $message);
        Http::redirect('/cuenta?tab=seguridad');
    }

    public function emailConfirmForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $valid = false;
        try {
            $valid = (new AccountService())->isEmailChangeTokenValid($token);
        } catch (Throwable $error) {
            error_log('[account:email-confirm-check] ' . $error->getMessage());
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Referrer-Policy: no-referrer');
        View::render('account/confirm-email', [
            'pageTitle' => 'Confirmar correo',
            'token' => $valid ? $token : '',
            'tokenValid' => $valid,
            'flash' => Flash::take(),
        ]);
    }

    public function emailConfirmAction(): void
    {
        Guard::post();
        $token = trim((string) ($_POST['token'] ?? ''));
        try {
            $ok = (new AccountService())->confirmEmailChange($token);
            if ($ok) {
                $confirmedAccountId = Auth::id();
                if ($confirmedAccountId !== null) {
                    $this->logSecurity((int) $confirmedAccountId, 'email_change', 'success', 'Correo de recuperación confirmado.');
                }
                Flash::set('success', 'Tu correo quedó vinculado correctamente a tu cuenta de juego.');
            } else {
                Flash::set('error', 'El enlace no es válido, caducó o el correo ya está asociado a otra cuenta.');
            }
        } catch (Throwable $error) {
            error_log('[account:email-confirm] ' . $error->getMessage());
            Flash::set('error', 'No se pudo confirmar el correo. Inténtalo de nuevo.');
        }
        Http::redirect('/cuenta?tab=seguridad');
    }

    public function index(): void
    {
        Guard::login();

        $accountId = (int) Auth::id();
        $characters = [];
        $purchases = [];
        $raffle = null;
        $raffleResult = null;
        $participants = [];
        $avatar = null;
        $avatarUrl = null;
        $isGm = Auth::isAdmin();
        $selectedAvatarPreset = null;
        $displayName = (string) Auth::username();
        $accountDetails = [];
        $securityLogs = [];
        $profileRepository = new AccountProfileRepository();
        try {
            $profile = $profileRepository->headerProfileFor($accountId);
            $avatar = $profile['avatar'];
            $displayName = $profile['display_name'] ?? $displayName;
            $_SESSION['_yaniel_header_profile_cache'] = [
                'account_id' => $accountId,
                'expires_at' => time() + 600,
                'avatar' => $avatar,
                'display_name' => $profile['display_name'],
            ];
        } catch (Throwable $error) {
            $_SESSION['_yaniel_header_profile_cache'] = [
                'account_id' => $accountId,
                'expires_at' => time() + 60,
                'avatar' => null,
                'display_name' => null,
            ];
            error_log('[account:profile] ' . $error->getMessage());
        }

        $selectedAvatarPreset = ProfileAvatarCatalog::filenameFromStored($avatar);
        $customAvatarFilename = ProfileAvatarCatalog::isUploadedFilename($avatar) ? $avatar : null;

        // Use the same public image URL in Mi cuenta, the forum and the friends list.
        $avatarUrl = $avatar !== null
            ? $profileRepository->avatarUrlFor($accountId, $avatar)
            : '/assets/images/profiles/' . ProfileAvatarCatalog::DEFAULT_FILENAME;
        try {
            $avatarFrame = $profileRepository->frameFor($accountId);
        } catch (Throwable $error) {
            $avatarFrame = 'marco-legendario';
            error_log('[account:avatar-frame] ' . $error->getMessage());
        }

        if ($selectedAvatarPreset === null && $customAvatarFilename === null) {
            $selectedAvatarPreset = ProfileAvatarCatalog::DEFAULT_FILENAME;
        }

        try {
            $accountDetails = (new AccountRepository())->findById($accountId) ?? [];
        } catch (Throwable $error) {
            error_log('[account:details] ' . $error->getMessage());
        }

        $accountActive = false;
        try {
            $accountActive = (int) ($accountDetails['locked'] ?? 0) === 0
                && (new AccountActivationRepository())->statusFor($accountId) === 'active';
        } catch (Throwable $error) {
            error_log('[account:activation-status] ' . $error->getMessage());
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
            // Page visits are a fallback trigger; the CLI scheduler also runs without visitors.
            (new RaffleService())->finalizeExpired();

            $raffleRepository = new RaffleRepository();
            $raffle = $raffleRepository->activeForAccountPage();
            if ($raffle !== null) {
                $participants = $raffleRepository->participants((int) $raffle['id']);
            } else {
                $raffleResult = $raffleRepository->latestFinalized();
            }
        } catch (Throwable $error) {
            error_log('[account:raffles] ' . $error->getMessage());
        }

        $tab = (string) ($_GET['tab'] ?? 'inicio');
        if (!in_array($tab, self::VALID_TABS, true)) {
            $tab = 'inicio';
        }

        $raffleName = (string) ($raffle['item_nombre'] ?? '');

        $deadline = $raffle !== null ? strtotime((string) ($raffle['fecha_fin'] ?? '')) : false;
        $accountCssPath = YANIEL_ROOT . '/assets/css/account.css';
        $accountCssVersion = is_file($accountCssPath) ? (string) filemtime($accountCssPath) : '1';
        $accountJsPath = YANIEL_ROOT . '/assets/js/account.js';
        $accountJsVersion = is_file($accountJsPath) ? (string) filemtime($accountJsPath) : '1';

        View::render('account/index', [
            'pageTitle' => Translator::t('my_account'),
            'pageStylesheets' => ['/assets/css/account.css?v=' . $accountCssVersion],
            'pageScripts' => ['/assets/js/account.js?v=' . $accountJsVersion],
            'characters' => $characters,
            'avatarUrl' => $avatarUrl,
            'avatarFrame' => $avatarFrame,
            'publicProfileUrl' => '/foro/usuario?id=' . $accountId,
            'isGm' => $isGm,
            'avatarPresets' => ProfileAvatarCatalog::all(),
            'selectedAvatarPreset' => $selectedAvatarPreset,
            'displayName' => $displayName,
            'accountDetails' => $accountDetails,
            'accountActive' => $accountActive,
            'securityLogs' => $securityLogs,
            'accountId' => $accountId,
            'accountJoined' => (string) ($accountDetails['joindate'] ?? ''),
            'purchases' => $purchases,
            'raffle' => $raffle,
            'raffleResult' => $raffleResult,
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

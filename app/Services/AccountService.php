<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Throwable;
use Yaniel\Core\Database;
use Yaniel\Core\Env;
use Yaniel\Models\{AccountRepository,CharacterRepository};
final class AccountService
{
    public function __construct(private readonly AccountRepository $accounts=new AccountRepository(),private readonly CharacterRepository $characters=new CharacterRepository(),private readonly Srp6Service $srp=new Srp6Service(),private readonly OperationLedger $ledger=new OperationLedger()){}

    public function changePassword(int $accountId,int $characterGuid,string $current,string $new,string $confirm,string $requestKey): array
    {
        if(strlen($new)<6||strlen($new)>16||$new!==$confirm)return [false,'La nueva contraseña debe tener entre 6 y 16 caracteres y ambas entradas deben coincidir.'];
        $character=$this->characters->owned($characterGuid,$accountId);
        if(!$character)return [false,'El personaje seleccionado no pertenece a tu cuenta.'];
        if((int)$character['online']!==0)return [false,'El personaje que paga debe estar desconectado.'];
        $account=$this->accounts->findById($accountId);
        if(!$account||!$this->srp->verify((string)$account['username'],$current,(string)$account['salt'],(string)$account['verifier']))return [false,'La contraseña actual es incorrecta.'];
        if(!$this->ledger->reserve($accountId,'password_change',$requestKey))return [false,'Esta solicitud ya fue procesada.'];
        $cost=500*10000;$debited=false;$passwordUpdated=false;
        try{
            $debited=$this->characters->debit($characterGuid,$accountId,$cost);
            if(!$debited){$this->ledger->finish($accountId,$requestKey,'rejected','Saldo insuficiente.');return [false,'Necesitas 500 de oro y el personaje debe estar desconectado.'];}
            $pair=$this->srp->createVerifier((string)$account['username'],$new);
            $this->accounts->updateVerifier($accountId,$pair['salt'],$pair['verifier']);
            $passwordUpdated=true;
            try{$this->ledger->finish($accountId,$requestKey,'completed','Contraseña actualizada; coste 500 oro.');}
            catch(Throwable $ledgerError){error_log('[account:password-ledger] '.$ledgerError->getMessage());}
            return [true,'Contraseña cambiada correctamente. Se descontaron 500 de oro.'];
        }catch(Throwable $error){
            if($passwordUpdated){error_log('[account:password-audit] '.$error->getMessage());return [true,'La contraseña se cambió, pero el historial necesita revisión administrativa.'];}
            $refundConfirmed=false;
            if($debited){try{$refundConfirmed=$this->characters->refund($characterGuid,$cost,$accountId);}catch(Throwable $refund){error_log('[account:password-refund] '.$refund->getMessage());}}
            try{$this->ledger->finish($accountId,$requestKey,$refundConfirmed?'refunded':'failed',$refundConfirmed?'No se actualizó la contraseña; reembolso confirmado.':'No se actualizó la contraseña; reembolso no confirmado.');}catch(Throwable $ignored){}
            error_log('[account:password] '.$error->getMessage());
            if($debited&&!$refundConfirmed)return [false,'No se pudo cambiar la contraseña y no se confirmó la devolución del oro. Contacta con un GM.'];
            return [false,'No se pudo cambiar la contraseña. No se descontó oro o el reembolso fue confirmado.'];
        }
    }

    private static bool $emailTokenSchemaReady = false;

    private function emailTokenDb(): \PDO
    {
        $pdo = Database::connection('shop');
        if (!self::$emailTokenSchemaReady) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS web_account_email_tokens (
                token_hash CHAR(64) NOT NULL,
                account_id INT UNSIGNED NOT NULL,
                email_address VARCHAR(254) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (token_hash),
                KEY idx_email_token_account (account_id),
                KEY idx_email_token_expiry (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            self::$emailTokenSchemaReady = true;
        }
        return $pdo;
    }

    public function changeEmail(int $accountId, string $email, string $currentPassword): array
    {
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !str_ends_with($email, '@yaniel.mail')) {
            return [false, 'Introduce una dirección válida de Yaniel Mail.'];
        }
        try {
            if (!(new MailService())->verifyMailbox($email)) {
                return [false, 'No existe un buzón activo con esa dirección de Yaniel Mail. Regístralo primero en Yaniel Mail.'];
            }
        } catch (Throwable $error) {
            error_log('[account:email-verify] ' . $error->getMessage());
            return [false, 'No se pudo comprobar la dirección de Yaniel Mail. Inténtalo más tarde.'];
        }
        $account = $this->accounts->findById($accountId);
        if (!$account) return [false, 'No se pudo encontrar tu cuenta de juego.'];
        if (!$this->srp->verify((string) $account['username'], $currentPassword, (string) $account['salt'], (string) $account['verifier'])) {
            return [false, 'La contraseña actual de juego es incorrecta.'];
        }
        $currentEmail = trim((string) ($account['email'] ?? ''));
        if (strcasecmp($currentEmail, $email) === 0) return [false, 'Ese correo ya está asociado a tu cuenta.'];
        if ($this->accounts->emailExists($email, $accountId)) return [false, 'Ese correo ya está utilizado por otra cuenta.'];

        $pdo = $this->emailTokenDb();
        $rate = $pdo->prepare('SELECT COUNT(*) FROM web_account_email_tokens WHERE account_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $rate->execute([$accountId]);
        if ((int) $rate->fetchColumn() >= 3) return [false, 'Has solicitado demasiados enlaces. Espera 15 minutos.'];

        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $pdo->prepare('UPDATE web_account_email_tokens SET used_at = NOW() WHERE account_id = ? AND used_at IS NULL')->execute([$accountId]);
        $pdo->prepare('INSERT INTO web_account_email_tokens (token_hash, account_id, email_address, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
            ->execute([$hash, $accountId, $email]);

        $base = trim((string) Env::get('APP_URL', ''));
        if ($base === '') {
            $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            if (!preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) $host = 'localhost';
            $scheme = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' ? 'https' : 'http';
            $base = $scheme . '://' . $host;
        }
        $url = rtrim($base, '/') . '/cuenta/correo/confirmar?token=' . rawurlencode($token);
        $plain = "Hola {$account['username']}.\n\nConfirma que controlas esta dirección de Yaniel Mail abriendo el enlace antes de 30 minutos:\n{$url}\n\nTu correo de AzerothCore no cambiará hasta que confirmes el enlace.";
        try {
            (new MailService())->send($email, 'Confirma tu correo · YanielCMS', '<p>Confirma tu nueva dirección desde el enlace seguro.</p>', $plain);
        } catch (Throwable $error) {
            $pdo->prepare('UPDATE web_account_email_tokens SET used_at = NOW() WHERE token_hash = ?')->execute([$hash]);
            throw $error;
        }
        return [true, 'Te enviamos un enlace de confirmación. Tu correo de juego no cambiará hasta que lo abras y confirmes.'];
    }

    public function isEmailChangeTokenValid(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) return false;
        $q = $this->emailTokenDb()->prepare('SELECT account_id FROM web_account_email_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
        $q->execute([hash('sha256', $token)]);
        return (int) $q->fetchColumn() > 0;
    }

    public function confirmEmailChange(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) return false;
        $pdo = $this->emailTokenDb();
        $hash = hash('sha256', $token);
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT account_id, email_address FROM web_account_email_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
            $q->execute([$hash]);
            $row = $q->fetch();
            if (!$row) { $pdo->rollBack(); return false; }
            $accountId = (int) $row['account_id'];
            $email = strtolower((string) $row['email_address']);
            if (!$this->accounts->findById($accountId) || $this->accounts->emailExists($email, $accountId)) { $pdo->rollBack(); return false; }
            if (!(new MailService())->verifyMailbox($email)) { $pdo->rollBack(); return false; }
            $this->accounts->updateEmail($accountId, $email);
            $pdo->prepare('UPDATE web_account_email_tokens SET used_at = NOW() WHERE account_id = ? AND used_at IS NULL')->execute([$accountId]);
            $pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}

<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Throwable;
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

    public function changeEmail(int $accountId, string $email, string $currentPassword): array
    {
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !str_ends_with($email, '@yaniel.mail')) {
            return [false, 'Introduce una dirección válida de Yaniel Mail.'];
        }

        try {
            if (!(new MailService())->verifyMailbox($email)) {
                return [false, 'No existe un buzón activo con esa dirección de Yaniel Mail.'];
            }
        } catch (Throwable $error) {
            error_log('[account:email-verify] ' . $error->getMessage());
            return [false, 'No se pudo comprobar la dirección de Yaniel Mail. Inténtalo más tarde.'];
        }

        $account = $this->accounts->findById($accountId);
        if (!$account) {
            return [false, 'No se pudo encontrar tu cuenta de juego.'];
        }
        if (!$this->srp->verify(
            (string) $account['username'],
            $currentPassword,
            (string) $account['salt'],
            (string) $account['verifier']
        )) {
            return [false, 'La contraseña actual es incorrecta.'];
        }

        $currentEmail = trim((string) ($account['email'] ?? ''));
        if (strcasecmp($currentEmail, $email) === 0) {
            return [false, 'Ese correo ya está asociado a tu cuenta.'];
        }
        if ($this->accounts->emailExists($email, $accountId)) {
            return [false, 'Ese correo ya está utilizado por otra cuenta.'];
        }

        $this->accounts->updateEmail($accountId, $email);
        return [true, 'La dirección de Yaniel Mail se ha actualizado correctamente.'];
    }
}

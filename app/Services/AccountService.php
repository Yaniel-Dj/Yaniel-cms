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
        $cost=500*10000;$debited=false;
        try{
            $debited=$this->characters->debit($characterGuid,$accountId,$cost);
            if(!$debited){$this->ledger->finish($accountId,$requestKey,'rejected','Saldo insuficiente.');return [false,'Necesitas 500 de oro y el personaje debe estar desconectado.'];}
            $pair=$this->srp->createVerifier((string)$account['username'],$new);
            $this->accounts->updateVerifier($accountId,$pair['salt'],$pair['verifier']);
            $this->ledger->finish($accountId,$requestKey,'completed','Contraseña actualizada; coste 500 oro.');
            return [true,'Contraseña cambiada correctamente. Se descontaron 500 de oro.'];
        }catch(Throwable $error){
            if($debited){try{$this->characters->refund($characterGuid,$cost);}catch(Throwable $refund){error_log('[account:password-refund] '.$refund->getMessage());}}
            try{$this->ledger->finish($accountId,$requestKey,'refunded','No se actualizó la contraseña; oro devuelto.');}catch(Throwable $ignored){}
            error_log('[account:password] '.$error->getMessage());return [false,'No se pudo cambiar la contraseña. Si se descontó oro, se ha solicitado su devolución.'];
        }
    }



    public function changeEmail(int $accountId, string $email, string $currentPassword): array
    {
        $email = trim($email);
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Introduce una dirección de correo electrónico válida.'];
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
        return [true, 'La dirección de correo se ha actualizado correctamente.'];
    }

}

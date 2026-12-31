<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Throwable;
use Yaniel\Core\Database;
use Yaniel\Models\CharacterRepository;
final class GiftCodeService
{
    public function __construct(private readonly CharacterRepository $characters = new CharacterRepository(), private readonly SoapService $soap = new SoapService()) {}
    public function redeem(int $accountId,int $characterGuid,string $code): array
    {
        $code=strtoupper(trim($code));
        if ($accountId <= 0 || $characterGuid <= 0) return [false,'Selecciona un personaje válido.'];
        if (!preg_match('/^[A-Z0-9-]{4,50}$/',$code)) return [false,'Código no válido.'];
        $character=$this->characters->owned($characterGuid,$accountId);
        if (!$character) return [false,'El personaje seleccionado no pertenece a tu cuenta.'];
        try { $pdo=Database::connection('shop'); } catch (Throwable $error) { error_log('[gift:database] '.$error->getMessage()); return [false,'La tabla de códigos no está disponible. Ejecuta la actualización del CMS desde install.php.']; }
        $reserved=null;
        try {
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('SELECT * FROM web_gift_codes WHERE codigo=? FOR UPDATE');
            $stmt->execute([$code]); $gift=$stmt->fetch();
            if (!$gift || (int)$gift['activo']!==1 || (!empty($gift['fecha_expiracion']) && strtotime((string)$gift['fecha_expiracion'])<time()) || (int)$gift['usos_actuales'] >= (int)$gift['usos_maximos']) {
                $pdo->rollBack(); return [false,'El código no existe, está inactivo, caducó o alcanzó su límite de usos.'];
            }
            $check=$pdo->prepare('SELECT id FROM web_gift_redemptions WHERE codigo_id=? AND account_id=? LIMIT 1');
            $check->execute([(int)$gift['id'],$accountId]);
            if ($check->fetch()) { $pdo->rollBack(); return [false,'Tu cuenta ya utilizó este código.']; }
            $ins=$pdo->prepare("INSERT INTO web_gift_redemptions (codigo_id,account_id,character_guid,delivery_state) VALUES (?,?,?,'processing')");
            $ins->execute([(int)$gift['id'],$accountId,$characterGuid]);
            $rewardType=(string)$gift['tipo'];
            $rewardValue=(int)$gift['valor'];
            if (!in_array($rewardType,['oro','item'],true) || $rewardValue<=0 || ($rewardType==='oro' && $rewardValue>429496)) {
                $pdo->rollBack();
                return [false,'La recompensa de este código no es válida. Contacta con un GM.'];
            }
            if ($rewardType==='oro' && (int)($character['online']??0) !== 0) {
                $pdo->rollBack();
                return [false,'Desconecta el personaje antes de canjear un código de oro.'];
            }
            $upd=$pdo->prepare('UPDATE web_gift_codes SET activo=IF(usos_actuales+1>=usos_maximos,0,activo), usos_actuales=usos_actuales+1 WHERE id=?');
            $upd->execute([(int)$gift['id']]);
            $reserved=['id'=>(int)$gift['id'],'type'=>$rewardType,'value'=>$rewardValue];
            $pdo->commit();
        } catch(Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('[gift:reserve] '.$error->getMessage()); return [false,'No se pudo procesar el código.'];
        }

        $rewardApplied = false;
        try {
            if ($reserved['type']==='oro') {
                $amount=$reserved['value']*10000;
                if ($amount<=0 || !$this->characters->credit($characterGuid,$accountId,$amount)) throw new \RuntimeException('No se pudo abonar la recompensa de oro.');
                $rewardApplied = true;
            } elseif ($reserved['type']==='item') {
                $this->soap->sendItem((string)$character['name'],$reserved['value'],1,'CodigoRegalo');
                $rewardApplied = true;
            } else {
                throw new \RuntimeException('Tipo de recompensa desconocido.');
            }
            $done=$pdo->prepare("UPDATE web_gift_redemptions SET delivery_state='completed' WHERE codigo_id=? AND account_id=? AND delivery_state='processing'");
            $done->execute([$reserved['id'],$accountId]);
            if ($done->rowCount() !== 1) throw new \RuntimeException('No se pudo confirmar el estado del canje.');
            return [true,'Código canjeado correctamente.'];
        } catch(Throwable $error) {
            error_log('[gift:delivery] '.$error->getMessage());
            // Once the reward was applied, never release the code: doing so could duplicate gold/items.
            if ($rewardApplied || !SoapService::wasNotDelivered($error)) {
                try {
                    $pending=$pdo->prepare("UPDATE web_gift_redemptions SET delivery_state='pending' WHERE codigo_id=? AND account_id=? AND delivery_state='processing'");
                    $pending->execute([$reserved['id'],$accountId]);
                } catch (Throwable $stateError) {
                    error_log('[gift:pending-state] '.$stateError->getMessage());
                }
                error_log('[gift:pending] Revisar código '.$reserved['id'].' de la cuenta '.$accountId);
                return [false,'No se pudo confirmar la entrega. Revisa tu correo en el juego; si no llegó, contacta con un GM.'];
            }
            // Revert only when delivery is definitely known not to have happened.
            try {
                $pdo->beginTransaction();
                $del=$pdo->prepare('DELETE FROM web_gift_redemptions WHERE codigo_id=? AND account_id=?'); $del->execute([$reserved['id'],$accountId]);
                $back=$pdo->prepare('UPDATE web_gift_codes SET usos_actuales=GREATEST(0,usos_actuales-1), activo=1 WHERE id=?'); $back->execute([$reserved['id']]);
                $pdo->commit();
            } catch(Throwable $rollbackError) { if($pdo->inTransaction())$pdo->rollBack(); error_log('[gift:rollback] '.$rollbackError->getMessage()); }
            error_log('[gift:delivery] '.$error->getMessage());
            return [false,'No se pudo entregar la recompensa. El uso del código fue restaurado cuando fue posible.'];
        }
    }
}

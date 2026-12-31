<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Throwable;
use Yaniel\Core\Database;
use Yaniel\Models\CharacterRepository;
use Yaniel\Models\RaffleRepository;
final class RaffleService
{
    public function __construct(private readonly CharacterRepository $characters = new CharacterRepository(), private readonly RaffleRepository $raffles = new RaffleRepository(), private readonly OperationLedger $ledger = new OperationLedger()) {}
    public function buy(int $accountId,int $characterGuid,int $quantity,string $key): array
    {
        $raffle=$this->raffles->active();
        if (!$raffle) return [false,'No hay ninguna rifa activa.'];
        $quantity=max(1,min(100,(int)$quantity));
        $price=(int)$raffle['precio_boleto'];
        if ($price<=0 || $price>1000000) return [false,'El precio de los boletos no es válido.'];
        $character=$this->characters->owned($characterGuid,$accountId);
        if (!$character) return [false,'El personaje seleccionado no pertenece a tu cuenta.'];
        $cost=$price*$quantity*10000;
        if ($cost>2147483647) return [false,'La cantidad solicitada supera el límite permitido.'];
        if (!$this->ledger->reserve($accountId,'raffle_tickets',$key,'Rifa '.$raffle['id'].'; personaje '.$characterGuid.'; cantidad '.$quantity.'; importe '.$cost.' cobre.')) return [false,'Esta solicitud ya fue procesada.'];
        $debited=false;
        $shop=null;
        $ticketId=0;
        $commitAttempted=false;
        try {
            $debited=$this->characters->debit($characterGuid,$accountId,$cost);
            if (!$debited) { $this->ledger->finish($accountId,$key,'rejected','Saldo insuficiente o personaje conectado.'); return [false,'No tienes suficiente oro o el personaje está conectado.']; }
            $shop=Database::connection('shop');
            $shop->beginTransaction();
            $lock=$shop->prepare("SELECT id FROM web_rifas WHERE id=? AND estado='activa' AND fecha_fin > NOW() FOR UPDATE");
            $lock->execute([(int)$raffle['id']]);
            if (!$lock->fetchColumn()) throw new \RuntimeException('La rifa se cerró durante la compra.');
            $stmt=$shop->prepare('INSERT INTO web_rifas_boletos (rifa_id,account_id,character_guid,character_name,cantidad) VALUES (?,?,?,?,?)');
            $stmt->execute([(int)$raffle['id'],$accountId,$characterGuid,$character['name'],$quantity]);
            $ticketId=(int)$shop->lastInsertId();
            $commitAttempted=true;
            if (!$shop->commit()) throw new \\RuntimeException('No se pudo confirmar el COMMIT de la compra de boletos.');
        } catch (Throwable $error) {
            if ($shop && $shop->inTransaction()) {
                try { $shop->rollBack(); }
                catch (Throwable $rollbackError) { error_log('[raffle:rollback] '.$rollbackError->getMessage()); }
            }

            // A failed COMMIT response is ambiguous: the database may already have saved the ticket.
            // Verify the exact inserted row before considering any refund.
            if ($debited && $commitAttempted) {
                try {
                    if ($ticketId<=0) throw new \RuntimeException('No se pudo identificar el boleto insertado.');
                    $verify=$shop->prepare('SELECT id FROM web_rifas_boletos WHERE id=? AND rifa_id=? AND account_id=? AND character_guid=?');
                    $verify->execute([$ticketId,(int)$raffle['id'],$accountId,$characterGuid]);
                    if ($verify->fetchColumn()) {
                        $this->ledger->finish($accountId,$key,'completed','Compra de rifa confirmada tras verificar el COMMIT; boleto '.$ticketId.'.');
                        return [true,'Has comprado '.$quantity.' boleto(s).'];
                    }
                } catch (Throwable $verifyError) {
                    try { $this->ledger->finish($accountId,$key,'pending','Resultado del COMMIT incierto; verificar boleto antes de reembolsar.'); }
                    catch (Throwable $ledgerError) { error_log('[raffle:pending-ledger] '.$ledgerError->getMessage()); }
                    error_log('[raffle:commit-uncertain] '.$verifyError->getMessage());
                    return [false,'La compra quedó pendiente de verificación. No repitas la operación ni gastes más oro; contacta con un GM.'];
                }
            }

            $refundConfirmed = !$debited;
            if ($debited) {
                try { $refundConfirmed = $this->characters->refund($characterGuid,$cost,$accountId); }
                catch(Throwable $refundError){ $refundConfirmed=false; error_log('[raffle:refund] '.$refundError->getMessage()); }
            }
            try { $this->ledger->finish($accountId,$key,$refundConfirmed?'refunded':($debited?'pending':'failed'),$refundConfirmed?'No se guardaron los boletos; oro devuelto.':'REVISIÓN GM: no se pudo confirmar el reembolso. Personaje '.$characterGuid.'; oro descontado '.$cost.' cobre; rifa '.$raffle['id'].'.'); } catch(Throwable $ignored){}
            error_log('[raffle:purchase] '.$error->getMessage());
            return $refundConfirmed
                ? [false,'No se pudo registrar la compra. El oro fue devuelto a tu personaje.']
                : [false,'No se pudo registrar la compra y no se confirmó el reembolso. No repitas la operación; contacta con un GM.'];
        }
        try { $this->ledger->finish($accountId,$key,'completed','Boletos de rifa '.$raffle['id'].': '.$quantity); }
        catch (Throwable $auditError) { error_log('[raffle:audit] '.$auditError->getMessage()); }
        return [true,'Has comprado '.$quantity.' boleto(s).'];
    }
}

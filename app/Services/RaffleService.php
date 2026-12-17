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
        if (!$this->ledger->reserve($accountId,'raffle_tickets',$key)) return [false,'Esta solicitud ya fue procesada.'];
        $debited=false;
        try {
            $debited=$this->characters->debit($characterGuid,$accountId,$cost);
            if (!$debited) { $this->ledger->finish($accountId,$key,'rejected','Saldo insuficiente o personaje conectado.'); return [false,'No tienes suficiente oro o el personaje está conectado.']; }
            $stmt=Database::connection('shop')->prepare('INSERT INTO web_rifas_boletos (rifa_id,account_id,character_guid,character_name,cantidad) VALUES (?,?,?,?,?)');
            $stmt->execute([(int)$raffle['id'],$accountId,$characterGuid,$character['name'],$quantity]);
            $this->ledger->finish($accountId,$key,'completed','Boletos de rifa '.$raffle['id'].': '.$quantity);
            return [true,'Has comprado '.$quantity.' boleto(s).'];
        } catch (Throwable $error) {
            $refundConfirmed = !$debited;
            if ($debited) {
                try { $refundConfirmed = $this->characters->refund($characterGuid,$cost,$accountId); }
                catch(Throwable $refundError){ $refundConfirmed=false; error_log('[raffle:refund] '.$refundError->getMessage()); }
            }
            try { $this->ledger->finish($accountId,$key,$refundConfirmed?'refunded':'failed',$refundConfirmed?'No se guardaron los boletos; oro devuelto.':'Falló el registro y no se pudo confirmar la devolución.'); } catch(Throwable $ignored){}
            error_log('[raffle:purchase] '.$error->getMessage());
            return $refundConfirmed
                ? [false,'No se pudo registrar la compra. El oro fue devuelto a tu personaje.']
                : [false,'No se pudo registrar la compra y no se confirmó el reembolso. No repitas la operación; contacta con un GM.'];
        }
    }
}

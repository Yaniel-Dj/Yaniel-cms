<?php
declare(strict_types=1);
namespace Yaniel\Services;

use Throwable;
use Yaniel\Core\Database;
use Yaniel\Models\TeleportRepository;

final class TeleportService
{
    public function __construct(
        private readonly TeleportRepository $destinations = new TeleportRepository(),
        private readonly OperationLedger $ledger = new OperationLedger()
    ) {}

    public function buy(int $accountId,int $guid,int $destinationId,string $requestKey): array
    {
        if($accountId<=0 || $guid<=0 || $destinationId<=0) return [false,'Selecciona un personaje y un destino válidos.'];
        try {
            $destination=$this->destinations->destination($destinationId);
            if(!$destination) return [false,'El destino no existe o está desactivado.'];
            if(!in_array((int)$destination['faction'],[0,1,2],true)) return [false,'El destino tiene una facción no válida.'];
            if(!$this->ledger->reserve($accountId,'teleport',$requestKey)) return [false,'Esta solicitud ya fue procesada. Recarga la página antes de intentarlo de nuevo.'];
        } catch(Throwable $error) {
            error_log('[teleport:preflight] '.$error->getMessage());
            return [false,'El sistema de teletransporte no está preparado. Comprueba que hayas actualizado el esquema de acore_shop.'];
        }

        try {
            $db=Database::connection('characters');
        } catch(Throwable $error) {
            try{$this->ledger->finish($accountId,$requestKey,'failed','No se pudo conectar con la base de personajes.');}catch(Throwable $ignored){}
            error_log('[teleport:characters-db] '.$error->getMessage());
            return [false,'No se pudo conectar con la base de personajes. No se descontó oro.'];
        }
        $committed=false;
        $price=(int)$destination['price_copper'];
        try {
            $db->beginTransaction();
            $stmt=$db->prepare('SELECT guid,name,race,money,online FROM characters WHERE guid=? AND account=? LIMIT 1 FOR UPDATE');
            $stmt->execute([$guid,$accountId]);
            $character=$stmt->fetch();
            if(!$character) throw new \RuntimeException('El personaje seleccionado no pertenece a tu cuenta.');
            if((int)$character['online']!==0) throw new \RuntimeException('El personaje debe estar desconectado para programar el viaje.');
            $race=(int)$character['race'];
            $faction=in_array($race,[1,3,4,7,11],true)?1:(in_array($race,[2,5,6,8,10],true)?2:0);
            if((int)$destination['faction']!==0 && (int)$destination['faction']!==$faction) {
                throw new \RuntimeException('Ese destino está reservado para la facción contraria.');
            }
            if($price<=0 || (int)$character['money']<$price) throw new \RuntimeException('El personaje no tiene suficiente oro para este viaje.');
            $update=$db->prepare(
                'UPDATE characters SET money=money-?, map=?, position_x=?, position_y=?, position_z=?, orientation=?
                 WHERE guid=? AND account=? AND online=0 AND money>=?'
            );
            $update->execute([
                $price,(int)$destination['map_id'],(float)$destination['position_x'],(float)$destination['position_y'],
                (float)$destination['position_z'],(float)$destination['orientation'],$guid,$accountId,$price
            ]);
            if($update->rowCount()!==1) throw new \RuntimeException('No se pudo asegurar el personaje desconectado. Recarga e inténtalo de nuevo.');
            $db->commit();
            $committed=true;
        } catch(Throwable $error) {
            if($db->inTransaction()) $db->rollBack();
            try{$this->ledger->finish($accountId,$requestKey,'rejected',$error->getMessage());}catch(Throwable $ignored){}
            if($error instanceof \RuntimeException) return [false,$error->getMessage()];
            error_log('[teleport:purchase] '.$error->getMessage());
            return [false,'No se pudo completar el viaje. No se descontó oro.'];
        }

        if($committed) {
            try {
                $this->destinations->record($accountId,$guid,(string)$character['name'],$destination,$price);
                $this->ledger->finish($accountId,$requestKey,'completed','Viaje programado a '.$destination['name_es'].'.');
            } catch(Throwable $auditError) {
                // The character update and debit are already committed. Never retry or refund automatically here.
                error_log('[teleport:audit] '.$auditError->getMessage());
                return [true,'¡Viaje comprado! El personaje aparecerá en el destino al volver a conectarse. El historial necesita revisión administrativa.'];
            }
        }
        return [true,'¡Viaje comprado! Se descontó el oro y '.$character['name'].' aparecerá en '.$destination['name_es'].' cuando vuelva a conectarse.'];
    }
}

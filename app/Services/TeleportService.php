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
            $price=(int)$destination['price_copper'];
            if($price<=0 || $price>4294967295) return [false,'El precio del destino no es válido.'];
            if(!$this->ledger->reserve($accountId,'teleport',$requestKey,'Teletransporte; personaje '.$guid.'; destino '.$destinationId.'; importe '.$price.' cobre.')) return [false,'Esta solicitud ya fue procesada. Recarga la página antes de intentarlo de nuevo.'];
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
        $commitAttempted=false;
        $expectedMoney=0;
        try {
            $db->beginTransaction();
            $stmt=$db->prepare('SELECT guid,name,race,money,online FROM characters WHERE guid=? AND account=? LIMIT 1 FOR UPDATE');
            $stmt->execute([$guid,$accountId]);
            $character=$stmt->fetch();
            if(!$character) throw new \\RuntimeException('El personaje seleccionado no pertenece a tu cuenta.');
            if((int)$character['online']!==0) throw new \\RuntimeException('El personaje debe estar desconectado para programar el viaje.');
            $race=(int)$character['race'];
            $faction=in_array($race,[1,3,4,7,11],true)?1:(in_array($race,[2,5,6,8,10],true)?2:0);
            if((int)$destination['faction']!==0 && (int)$destination['faction']!==$faction) {
                throw new \\RuntimeException('Ese destino está reservado para la facción contraria.');
            }
            if($price<=0 || (int)$character['money']<$price) throw new \\RuntimeException('El personaje no tiene suficiente oro para este viaje.');
            $expectedMoney=(int)$character['money']-$price;
            $update=$db->prepare(
                'UPDATE characters SET money=money-?, map=?, position_x=?, position_y=?, position_z=?, orientation=?
                 WHERE guid=? AND account=? AND online=0 AND money>=?'
            );
            $update->execute([
                $price,(int)$destination['map_id'],(float)$destination['position_x'],(float)$destination['position_y'],
                (float)$destination['position_z'],(float)$destination['orientation'],$guid,$accountId,$price
            ]);
            if($update->rowCount()!==1) throw new \\RuntimeException('No se pudo asegurar el personaje desconectado. Recarga e inténtalo de nuevo.');
            $commitAttempted=true;
            if(!$db->commit()) throw new \\RuntimeException('No se pudo confirmar el COMMIT del viaje.');
            $committed=true;
        } catch(Throwable $error) {
            try {
                if($db->inTransaction()) $db->rollBack();
            } catch(Throwable $rollbackError) {
                error_log('[teleport:rollback] '.$rollbackError->getMessage());
            }
            if($commitAttempted) {
                try {
                    $verify=$db->prepare('SELECT map,position_x,position_y,position_z,money FROM characters WHERE guid=? AND account=? LIMIT 1');
                    $verify->execute([$guid,$accountId]);
                    $state=$verify->fetch();
                    $matches=$state
                        && (int)$state['map']===(int)$destination['map_id']
                        && (int)$state['money']===$expectedMoney
                        && abs((float)$state['position_x']-(float)$destination['position_x'])<=0.01
                        && abs((float)$state['position_y']-(float)$destination['position_y'])<=0.01
                        && abs((float)$state['position_z']-(float)$destination['position_z'])<=0.01;
                    if(!$matches) {
                        try{$this->ledger->finish($accountId,$requestKey,'pending','REVISIÓN GM: resultado del COMMIT incierto. Personaje '.$guid.'; destino '.$destinationId.'; importe '.$price.' cobre.');}catch(Throwable $ledgerError){error_log('[teleport:pending-ledger] '.$ledgerError->getMessage());}
                        error_log('[teleport:commit-uncertain] '.$error->getMessage());
                        return [false,'No se pudo confirmar el resultado del viaje. No repitas la compra ni gastes más oro; contacta con un GM.'];
                    }
                    $committed=true;
                } catch(Throwable $verifyError) {
                    try{$this->ledger->finish($accountId,$requestKey,'pending','REVISIÓN GM: no se pudo verificar el COMMIT. Personaje '.$guid.'; destino '.$destinationId.'; importe '.$price.' cobre.');}catch(Throwable $ledgerError){error_log('[teleport:pending-ledger] '.$ledgerError->getMessage());}
                    error_log('[teleport:verify] '.$verifyError->getMessage());
                    return [false,'El viaje quedó pendiente de verificación. No repitas la compra; contacta con un GM.'];
                }
            } else {
                try{$this->ledger->finish($accountId,$requestKey,'rejected',$error->getMessage());}catch(Throwable $ignored){}
                if($error instanceof \\RuntimeException) return [false,$error->getMessage()];
                error_log('[teleport:purchase] '.$error->getMessage());
                return [false,'No se pudo completar el viaje. No se descontó oro.'];
            }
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

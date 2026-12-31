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
            $raffleNow = date('Y-m-d H:i:s');
            $lock=$shop->prepare("SELECT id FROM web_rifas WHERE id=? AND estado='activa' AND fecha_fin > ? FOR UPDATE");
            $lock->execute([(int)$raffle['id'], $raffleNow]);
            if (!$lock->fetchColumn()) throw new \RuntimeException('La rifa se cerró durante la compra.');
            $stmt=$shop->prepare('INSERT INTO web_rifas_boletos (rifa_id,account_id,character_guid,character_name,cantidad) VALUES (?,?,?,?,?)');
            $stmt->execute([(int)$raffle['id'],$accountId,$characterGuid,$character['name'],$quantity]);
            $ticketId=(int)$shop->lastInsertId();
            $commitAttempted=true;
            if (!$shop->commit()) throw new \RuntimeException('No se pudo confirmar el COMMIT de la compra de boletos.');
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

    /**
     * Finalize active raffles whose deadline has passed.
     * fecha_fin is created with PHP date(), so use the same PHP clock here.
     * Row locks prevent overlapping browser requests and cron runs from drawing twice.
     */
    public function finalizeExpired(int $limit = 20): int
    {
        $limit = max(1, min(100, $limit));
        $now = date('Y-m-d H:i:s');
        $pdo = Database::connection('shop');
        $statement = $pdo->prepare(
            "SELECT id FROM web_rifas
             WHERE estado = 'activa' AND fecha_fin <= ?
             ORDER BY fecha_fin ASC, id ASC
             LIMIT {$limit}"
        );
        $statement->execute([$now]);
        $raffleIds = array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
        $processed = 0;

        foreach ($raffleIds as $raffleId) {
            try {
                $result = $this->finalize($raffleId, true);
                if ($result !== null) {
                    $processed++;
                }
            } catch (Throwable $error) {
                // Failed database checks can retry on the next request / cron run.
                // SOAP failures leave the raffle finalized with a pending prize, never re-draw.
                error_log('[raffle:auto-finish:' . $raffleId . '] ' . $error->getMessage());
            }
        }

        return $processed;
    }

    /**
     * Manual GM mode also permits paused raffles; automatic mode requires an expired active one.
     *
     * @return array<string,mixed>|null Null means another request already finalized the raffle.
     */
    public function finalize(int $raffleId, bool $automatic = false): ?array
    {
        if ($raffleId <= 0) {
            throw new \InvalidArgumentException('ID no válido.');
        }

        $pdo = Database::connection('shop');
        $now = date('Y-m-d H:i:s');
        $pdo->beginTransaction();

        try {
            if ($automatic) {
                $lock = $pdo->prepare(
                    "SELECT * FROM web_rifas
                     WHERE id = ? AND estado = 'activa' AND fecha_fin <= ?
                     FOR UPDATE"
                );
                $lock->execute([$raffleId, $now]);
            } else {
                $lock = $pdo->prepare(
                    "SELECT * FROM web_rifas
                     WHERE id = ? AND estado IN ('activa', 'pausada')
                     FOR UPDATE"
                );
                $lock->execute([$raffleId]);
            }

            $raffle = $lock->fetch();
            if (!$raffle) {
                if ($automatic) {
                    $pdo->commit();
                    return null;
                }
                throw new \RuntimeException('La rifa ya está finalizada o no existe.');
            }

            $entriesQuery = $pdo->prepare(
                'SELECT character_guid, character_name, SUM(cantidad) AS cantidad
                 FROM web_rifas_boletos
                 WHERE rifa_id = ?
                 GROUP BY character_guid, character_name'
            );
            $entriesQuery->execute([$raffleId]);
            $entries = $entriesQuery->fetchAll();
            $totalTickets = array_sum(array_map(
                static fn(array $entry): int => (int) $entry['cantidad'],
                $entries
            ));

            if ($totalTickets <= 0) {
                if (!$automatic) {
                    throw new \RuntimeException('La rifa no tiene participantes.');
                }

                // Close an empty expired raffle without inventing a winner.
                $closeEmpty = $pdo->prepare(
                    "UPDATE web_rifas
                     SET estado = 'finalizada', ganador_guid = NULL, ganador_nombre = NULL,
                         premio_estado = 'completado', premio_actualizado_en = NOW()
                     WHERE id = ? AND estado = 'activa'"
                );
                $closeEmpty->execute([$raffleId]);
                $pdo->commit();

                return [
                    'raffle_id' => $raffleId,
                    'winner_name' => null,
                    'no_participants' => true,
                    'prize_delivered' => false,
                ];
            }

            // Each ticket is one chance; a larger ticket count increases the draw weight.
            $pick = random_int(1, $totalTickets);
            $winner = null;
            foreach ($entries as $entry) {
                $pick -= (int) $entry['cantidad'];
                if ($pick <= 0) {
                    $winner = $entry;
                    break;
                }
            }
            if (!$winner) {
                throw new \RuntimeException('No se pudo seleccionar ganador.');
            }

            // Ticket rows preserve the name at purchase time; use the character's current name.
            $characterLookup = Database::connection('characters')->prepare(
                'SELECT name FROM characters WHERE guid = ? LIMIT 1'
            );
            $characterLookup->execute([(int) $winner['character_guid']]);
            $currentCharacterName = $characterLookup->fetchColumn();
            if (!is_string($currentCharacterName) || trim($currentCharacterName) === '') {
                throw new \RuntimeException('El personaje ganador ya no existe. La rifa sigue pendiente y no se envió ningún premio.');
            }
            $winner['character_name'] = trim($currentCharacterName);

            $update = $pdo->prepare(
                "UPDATE web_rifas
                 SET estado = 'finalizada', ganador_guid = ?, ganador_nombre = ?,
                     premio_estado = 'pendiente', premio_actualizado_en = NOW()
                 WHERE id = ? AND estado IN ('activa', 'pausada')"
            );
            $update->execute([
                (int) $winner['character_guid'],
                (string) $winner['character_name'],
                $raffleId,
            ]);
            if ($update->rowCount() !== 1) {
                throw new \RuntimeException('La rifa cambió de estado durante el sorteo.');
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        try {
            (new \Yaniel\Services\SoapService())->sendItem(
                (string) $winner['character_name'],
                (int) $raffle['item_entry'],
                1,
                'Rifa'
            );
            $delivered = $pdo->prepare(
                "UPDATE web_rifas
                 SET premio_estado = 'completado', premio_actualizado_en = NOW()
                 WHERE id = ? AND estado = 'finalizada' AND premio_estado = 'pendiente'"
            );
            $delivered->execute([$raffleId]);
        } catch (Throwable $error) {
            // SOAP may deliver the item even if its response is lost. Never auto-resend:
            // keep premio_estado='pendiente' for GM verification instead of risking duplicates.
            error_log('[raffle:prize:' . $raffleId . '] ' . $error->getMessage());
            throw new \RuntimeException(
                'La rifa fue finalizada y el ganador seleccionado, pero SOAP no confirmó la entrega. El premio quedó pendiente de revisión GM; no se reenviará automáticamente.'
            );
        }

        return [
            'raffle_id' => $raffleId,
            'winner_guid' => (int) $winner['character_guid'],
            'winner_name' => (string) $winner['character_name'],
            'no_participants' => false,
            'prize_delivered' => true,
        ];
    }

}

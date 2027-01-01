<?php
declare(strict_types=1);
namespace Yaniel\Services;
use Throwable;
use Yaniel\Core\Database;
use Yaniel\Models\CharacterRepository;
use Yaniel\Models\ShopRepository;
final class ShopPurchaseService
{
    public function __construct(
        private readonly CharacterRepository $characters = new CharacterRepository(),
        private readonly ShopRepository $shop = new ShopRepository(),
        private readonly SoapService $soap = new SoapService(),
        private readonly OperationLedger $ledger = new OperationLedger()
    ) {}

    public function buy(int $accountId, int $characterGuid, int $itemId, string $requestKey): array
    {
        if ($accountId <= 0 || $characterGuid <= 0 || $itemId <= 0) {
            return [false, 'Selecciona un personaje y un artículo válidos.'];
        }

        try {
            $item = $this->shop->item($itemId);
            if (!$item) return [false, 'El artículo no existe o está desactivado.'];

            $character = $this->characters->owned($characterGuid, $accountId);
            if (!$character) return [false, 'El personaje seleccionado no pertenece a tu cuenta.'];
            if ((int)$character['online'] !== 0) return [false, 'El personaje debe estar desconectado para comprar.'];

            $price = (int)$item['precio'];
            $entry = (int)$item['item_entry'];
            if ($entry <= 0 || $price <= 0 || $price > 4294967295) {
                return [false, 'El precio o el ID del artículo no son válidos. Contacta con un GM.'];
            }

            // Reserve the browser request before charging. The unique key prevents double clicks/retries.
            if (!$this->ledger->reserve($accountId, 'shop_purchase', $requestKey, 'Compra 0; personaje ' . $characterGuid . '; objeto ' . $entry . '; importe ' . $price . ' cobre.')) {
                return [false, 'Ya recibimos esta compra. No vuelvas a pulsar el botón; espera y revisa el historial de compras antes de intentarlo de nuevo.'];
            }
        } catch (Throwable $error) {
            error_log('[shop:preflight] ' . $error->getMessage());
            return [false, 'La tienda no está preparada para registrar compras. Aplica la actualización de base de datos del CMS y vuelve a intentarlo.'];
        }

        $debited = false;
        $purchaseId = 0;
        $delivered = false;
        $deliveryAttempted = false;
        try {
            $debited = $this->characters->debit($characterGuid, $accountId, $price);
            if (!$debited) {
                $this->ledger->finish($accountId, $requestKey, 'rejected', 'Saldo insuficiente o personaje conectado.');
                return [false, 'No tienes suficiente oro o el personaje está conectado.'];
            }

            $shopDb = Database::connection('shop');
            $stmt = $shopDb->prepare("INSERT INTO web_shop_purchases (account_id, character_guid, item_entry, cantidad, precio_pagado, estado) VALUES (?, ?, ?, 1, ?, 'pendiente')");
            $stmt->execute([$accountId, $characterGuid, $entry, $price]);
            $purchaseId = (int)$shopDb->lastInsertId();
            try {
                $this->ledger->finish($accountId, $requestKey, 'processing', 'Compra ' . $purchaseId . '; personaje ' . $characterGuid . '; objeto ' . $entry . '; importe ' . $price . ' cobre.');
            } catch (Throwable $ledgerError) {
                error_log('[shop:ledger-context] ' . $ledgerError->getMessage());
            }

            try {
                $deliveryAttempted = true;
                $this->soap->sendItem((string)$character['name'], $entry, 1, 'Tienda');
                $delivered = true;
            } catch (Throwable $soapError) {
                if (!SoapService::wasNotDelivered($soapError)) {
                    $upd = $shopDb->prepare("UPDATE web_shop_purchases SET estado='pendiente' WHERE id=?");
                    $upd->execute([$purchaseId]);
                    $this->ledger->finish($accountId, $requestKey, 'pending', 'Respuesta SOAP ambigua; requiere revisión manual.');
                    error_log('[shop:soap-uncertain] ' . $soapError->getMessage());
                    return [false, 'No se pudo confirmar la entrega. No repitas la compra; revisa el correo o contacta con un GM.'];
                }
                $refunded = $this->characters->refund($characterGuid, $price, $accountId);
                if ($refunded) $debited = false; // prevent a second credit if audit persistence fails
                $status = $refunded ? 'fallido' : 'pendiente';
                $upd = $shopDb->prepare('UPDATE web_shop_purchases SET estado=? WHERE id=?');
                $upd->execute([$status, $purchaseId]);
                $this->ledger->finish($accountId, $requestKey, $refunded ? 'refunded' : 'pending', $refunded ? 'SOAP no entregó; oro devuelto.' : 'REVISIÓN GM: SOAP no entregó y no se pudo confirmar el reembolso. Compra ' . $purchaseId . '; personaje ' . $characterGuid . '; importe ' . $price . ' cobre.');
                error_log('[shop:soap] ' . $soapError->getMessage());
                return $refunded
                    ? [false, 'No se pudo entregar el artículo. El oro fue devuelto a tu personaje.']
                    : [false, 'Falló la entrega y no se pudo confirmar la devolución del oro. No repitas la compra; contacta con un GM.'];
            }

            // The item has been sent. Never refund after this point due to a history/audit write failure.
            try {
                $upd = $shopDb->prepare("UPDATE web_shop_purchases SET estado='enviado' WHERE id=?");
                $upd->execute([$purchaseId]);
                $this->ledger->finish($accountId, $requestKey, 'completed', 'Compra ' . $purchaseId . ' entregada.');
                return [true, '¡Compra realizada! El artículo fue enviado por correo a ' . (string)$character['name'] . '.'];
            } catch (Throwable $auditError) {
                error_log('[shop:delivered-audit] ' . $auditError->getMessage());
                return [true, 'El artículo fue enviado, pero el historial no pudo actualizarse automáticamente. No repitas la compra; contacta con un GM si no aparece en el correo.'];
            }
        } catch (Throwable $error) {
            error_log('[shop:purchase] ' . $error->getMessage());
            if ($delivered) {
                return [true, 'El artículo fue enviado. El registro de la compra necesita revisión administrativa.'];
            }
            if ($deliveryAttempted) {
                try {
                    if ($purchaseId > 0) {
                        $upd = Database::connection('shop')->prepare("UPDATE web_shop_purchases SET estado='pendiente' WHERE id=?");
                        $upd->execute([$purchaseId]);
                    }
                    $this->ledger->finish($accountId, $requestKey, 'pending', 'SOAP incierto; revisión manual requerida.');
                } catch (Throwable $auditError) {
                    error_log('[shop:pending-audit] ' . $auditError->getMessage());
                }
                return [false, 'La entrega quedó pendiente de verificación. No repitas la compra; contacta con un GM.'];
            }

            $refundConfirmed = true;
            if ($debited) {
                try {
                    $refundConfirmed = $this->characters->refund($characterGuid, $price, $accountId);
                    if (!$refundConfirmed) error_log('[shop:refund] No se confirmó el reembolso para la compra ' . $purchaseId);
                } catch (Throwable $refundError) {
                    $refundConfirmed = false;
                    error_log('[shop:refund] ' . $refundError->getMessage());
                }
            }
            if ($purchaseId > 0) {
                try {
                    $purchaseState = $debited && !$refundConfirmed ? 'pendiente' : 'fallido';
                    $upd = Database::connection('shop')->prepare('UPDATE web_shop_purchases SET estado=? WHERE id=? AND estado=\'pendiente\'');
                    $upd->execute([$purchaseState, $purchaseId]);
                } catch (Throwable $ignored) {}
            }
            try {
                $ledgerState = $debited ? ($refundConfirmed ? 'refunded' : 'pending') : 'failed';
                $ledgerDetail = $debited && !$refundConfirmed
                    ? 'REVISIÓN GM: error antes de confirmar la entrega y reembolso no confirmado. Compra ' . $purchaseId . '; personaje ' . $characterGuid . '; importe ' . $price . ' cobre.'
                    : 'Error interno antes de confirmar la entrega.';
                $this->ledger->finish($accountId, $requestKey, $ledgerState, $ledgerDetail);
            } catch (Throwable $ignored) {}

            if ($debited && !$refundConfirmed) {
                return [false, 'La compra no se pudo completar y no se pudo confirmar el reembolso. No vuelvas a intentarlo; contacta con un GM.'];
            }
            return [false, $debited ? 'La compra no pudo completarse. El oro fue devuelto a tu personaje.' : 'No se pudo completar la compra. No se descontó oro.'];
        }
    }
}

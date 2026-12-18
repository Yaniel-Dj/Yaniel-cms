<?php
declare(strict_types=1);
namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth,Flash,Guard,Http,View};
use Yaniel\Models\{CharacterRepository,TeleportRepository};
use Yaniel\Services\TeleportService;

final class TeleportController
{
    public function index(): void
    {
        Guard::login();
        $characters=[];$destinations=[];
        try {
            $characters=(new CharacterRepository())->forAccount((int)Auth::id());
            $destinations=(new TeleportRepository())->activeDestinations();
        } catch(Throwable $error) {
            error_log('[teleport:index] '.$error->getMessage());
            Flash::set('error','No se pudo cargar el servicio. Comprueba la conexión con acore_shop y actualiza el esquema desde install.php.');
        }
        View::render('teleport/index',[
            'pageTitle'=>'Teletransporte por oro',
            'pageStylesheets'=>['/assets/css/teleport.css'],
            'characters'=>$characters,
            'destinations'=>$destinations,
            'operationKey'=>bin2hex(random_bytes(24)),
            'flash'=>Flash::take(),
        ]);
    }

    public function purchase(): void
    {
        Guard::login();
        Guard::post();
        try {
            [$ok,$message]=(new TeleportService())->buy(
                (int)Auth::id(),
                (int)($_POST['character_guid']??0),
                (int)($_POST['destination_id']??0),
                (string)($_POST['_operation']??'')
            );
        } catch(Throwable $error) {
            error_log('[teleport:controller] '.$error->getMessage());
            $ok=false;$message='No se pudo procesar el viaje. Inténtalo de nuevo.';
        }
        Flash::set($ok?'success':'error',$message);
        Http::redirect('/teletransporte');
    }
}

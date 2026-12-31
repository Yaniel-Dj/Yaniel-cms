<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Throwable;
use Yaniel\Core\{Auth,Flash,Guard,Http,Translator,View};
use Yaniel\Models\{CharacterRepository,RaffleRepository};
use Yaniel\Services\RaffleService;
final class RaffleController
{
    public function index(): void
    {
        Guard::login(); $raffles=new RaffleRepository(); $active=null; $result=null; $participants=[]; $characters=[];
        try { (new RaffleService())->finalizeExpired(); $active=$raffles->active(); if($active)$participants=$raffles->participants((int)$active['id']); else $result=$raffles->latestFinalized(); $characters=(new CharacterRepository())->forAccount((int)Auth::id()); }
        catch(Throwable $error){error_log('[raffle:index] '.$error->getMessage());}
        View::render('raffle/index',['pageTitle'=>'Rifa','raffle'=>$active,'raffleResult'=>$result,'participants'=>$participants,'characters'=>$characters,'flash'=>Flash::take(),'operationKey'=>bin2hex(random_bytes(24))]);
    }
    public function buy(): void
    {
        Guard::login(); Guard::post();
        [$ok,$message]=(new RaffleService())->buy((int)Auth::id(),(int)($_POST['character_guid']??0),(int)($_POST['quantity']??1),(string)($_POST['_operation']??''));
        Flash::set($ok?'success':'error',$message); Http::redirect('/rifa');
    }
}

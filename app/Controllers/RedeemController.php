<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Yaniel\Core\{Auth,Flash,Guard,Http,View};
use Yaniel\Models\CharacterRepository;
use Yaniel\Services\GiftCodeService;
final class RedeemController
{
    public function index(): void
    {
        Guard::login(); $characters=(new CharacterRepository())->forAccount((int)Auth::id());
        View::render('redeem/index',['pageTitle'=>'Canjear código','characters'=>$characters,'flash'=>Flash::take()]);
    }
    public function redeem(): void
    {
        Guard::login(); Guard::post();
        [$ok,$message]=(new GiftCodeService())->redeem((int)Auth::id(),(int)($_POST['character_guid']??0),(string)($_POST['code']??''));
        Flash::set($ok?'success':'error',$message); Http::redirect('/canjear');
    }
}

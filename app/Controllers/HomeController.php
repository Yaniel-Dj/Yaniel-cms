<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Throwable;
use Yaniel\Core\{Auth,Flash,Translator,View};
use Yaniel\Models\{CharacterRepository,ContentRepository};
use Yaniel\Services\GameStatusService;
final class HomeController
{
    public function index(): void
    {
        $lang=Translator::lang(); $characters=[]; $factions=['alliance_total'=>0,'horde_total'=>0,'alliance_online'=>0,'horde_online'=>0]; $newest=[]; $news=[]; $rankings=[]; $guilds=[]; $arena=[]; $classStats=[]; $uptime=0; $wintergrasp=null;
        try {
            $charactersRepo=new CharacterRepository();
            $factions=$charactersRepo->factionCounts(); $newest=$charactersRepo->newest(5); $rankings=$charactersRepo->rankings('level',5); $guilds=$charactersRepo->guildTop(2); $arena=$charactersRepo->topArena(2); $classStats=$charactersRepo->classStats();
            if (Auth::check()) $characters=$charactersRepo->forAccount((int)Auth::id());
        } catch(Throwable $error) { error_log('[home:database] '.$error->getMessage()); }
        try { $news=(new ContentRepository())->all('noticias',$lang); } catch(Throwable $error) { error_log('[home:news] '.$error->getMessage()); }
        $gameStatus = new GameStatusService();
        $uptime = $gameStatus->uptimeSeconds();
        $wintergrasp = $gameStatus->wintergraspStatus();
        $online = $gameStatus->online();
        View::render('home/index',['pageTitle'=>'Inicio','characters'=>$characters,'factions'=>$factions,'newest'=>$newest,'news'=>array_slice($news,0,3),'topCharacters'=>$rankings,'guilds'=>$guilds,'arena'=>$arena,'classStats'=>$classStats,'serverOnline'=>$online,'uptime'=>$uptime,'wintergrasp'=>$wintergrasp,'flash'=>Flash::take(),'lang'=>$lang]);
    }
}

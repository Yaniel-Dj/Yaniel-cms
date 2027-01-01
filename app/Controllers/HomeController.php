<?php
declare(strict_types=1);
namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Flash,View};
use Yaniel\Models\{CharacterRepository,ContentRepository};
use Yaniel\Services\GameStatusService;

final class HomeController
{
    public function index(): void
    {
        $factions=['alliance_total'=>0,'horde_total'=>0,'alliance_online'=>0,'horde_online'=>0];
        $newest=[];
        $news=[];

        // Load only the information the landing page actually displays.
        // PvP, arena, guild and class-population rankings are loaded on their own pages.
        $load=static function(string $context,callable $callback,mixed $fallback): mixed {
            try{return $callback();}
            catch(Throwable $error){error_log('[home:'.$context.'] '.$error->getMessage());return $fallback;}
        };

        $repo=new CharacterRepository();
        $botAccountIds=array_values(array_filter(
            array_map('intval',preg_split('/\\s*,\\s*/',(string)\Yaniel\Core\Env::get('GAME_BOT_ACCOUNT_IDS',''))?:[]),
            static fn(int $id):bool=>$id>0
        ));
        $factions=$load('factions',static fn()=>$repo->factionCounts($botAccountIds),$factions);
        $newest=$load('newest',static fn()=>$repo->newest(8),[]);
        $news=$load('news',static fn()=>(new ContentRepository())->all('noticias','es'),[]);

        $gameStatus=new GameStatusService();
        $uptime=$gameStatus->uptimeSeconds();
        $wintergrasp=$gameStatus->wintergraspStatus();
        $online=$gameStatus->online();
        $realmStatus=(new \Yaniel\Services\RealmStatusService())->record(
            $factions,
            $online,
            (string)\Yaniel\Core\Env::get('REALM_NAME','EverDawn')
        );

        View::render('home/index',[
            'pageTitle'=>'Inicio',
            'pageStylesheets'=>['/assets/css/home-dashboard.css?v='.(is_file(YANIEL_ROOT.'/assets/css/home-dashboard.css')?(string)filemtime(YANIEL_ROOT.'/assets/css/home-dashboard.css'):'1')],
            'factions'=>$factions,
            'newest'=>$newest,
            'news'=>array_slice($news,0,3),
            'serverOnline'=>$online,
            'realmStatus'=>$realmStatus,
            'uptime'=>$uptime,
            'wintergrasp'=>$wintergrasp,
            'flash'=>Flash::take(),
            'lang'=>'es',
        ]);
    }
}

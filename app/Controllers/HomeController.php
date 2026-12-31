<?php
declare(strict_types=1);
namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Auth,Flash,View};
use Yaniel\Models\{CharacterRepository,ContentRepository};
use Yaniel\Services\GameStatusService;

final class HomeController
{
    public function index(): void
    {
        $characters=[];
        $factions=['alliance_total'=>0,'horde_total'=>0,'alliance_online'=>0,'horde_online'=>0];
        $newest=[];$news=[];$topCharacters=[];$guilds=[];$classStats=[];$topKills=[];
        $arenaByBracket=[2=>[],3=>[],5=>[]];
        $arenaTeamsByBracket=[2=>[],3=>[],5=>[]];
        $pvpSummary=['fighters'=>0,'totalKills'=>0,'bestKills'=>0,'arenaTeams'=>0,'seasonGames'=>0,'seasonWins'=>0];

        $load=static function(string $context,callable $callback,mixed $fallback): mixed {
            try{return $callback();}
            catch(Throwable $error){error_log('[home:'.$context.'] '.$error->getMessage());return $fallback;}
        };

        $repo=new CharacterRepository();
        $botAccountIds = array_values(array_filter(array_map('intval', preg_split('/\s*,\s*/', (string)\Yaniel\Core\Env::get('GAME_BOT_ACCOUNT_IDS', '')) ?: []), static fn(int $id): bool => $id > 0));
        $factions=$load('factions',static fn()=>$repo->factionCounts($botAccountIds),$factions);
        $newest=$load('newest',static fn()=>$repo->newest(8),[]);
        $topCharacters=$load('level-ranking',static fn()=>$repo->rankings('level',5),[]);
        $guilds=$load('guilds',static fn()=>$repo->guildTop(5),[]);
        $classStats=$load('class-stats',static fn()=>$repo->classStats(),[]);
        $topKills=$load('pvp-kills',static fn()=>$repo->rankings('pvp',5),[]);
        $pvpSummary=$load('pvp-summary',static fn()=>$repo->pvpSummary(),$pvpSummary);

        foreach([2=>0,3=>1,5=>2] as $bracket=>$slot){
            $arenaByBracket[$bracket]=$load('arena-'.$bracket,static fn()=>$repo->topArenaBracket($slot,5),[]);
            $arenaTeamsByBracket[$bracket]=$load('arena-teams-'.$bracket,static fn()=>$repo->topArenaTeams($bracket,3),[]);
        }
        if(Auth::check()){
            $characters=$load('account-characters',static fn()=>$repo->forAccount((int)Auth::id()),[]);
        }

        $news=$load('news',static fn()=>(new ContentRepository())->all('noticias','es'),[]);
        $gameStatus=new GameStatusService();
        $uptime=$gameStatus->uptimeSeconds();
        $wintergrasp=$gameStatus->wintergraspStatus();
        $online=$gameStatus->online();
        $realmStatus=(new \Yaniel\Services\RealmStatusService())->record($factions,$online,(string)\Yaniel\Core\Env::get('REALM_NAME','EverDawn'));

        View::render('home/index',[
            'pageTitle'=>'Inicio',
            'pageStylesheets'=>['/assets/css/home-dashboard.css?v='.(is_file(YANIEL_ROOT.'/assets/css/home-dashboard.css') ? (string)filemtime(YANIEL_ROOT.'/assets/css/home-dashboard.css') : '1')],
            'characters'=>$characters,'factions'=>$factions,'newest'=>$newest,
            'news'=>array_slice($news,0,3),'topCharacters'=>$topCharacters,
            'guilds'=>$guilds,'classStats'=>$classStats,'topKills'=>$topKills,
            'arenaByBracket'=>$arenaByBracket,'arenaTeamsByBracket'=>$arenaTeamsByBracket,
            'pvpSummary'=>$pvpSummary,'serverOnline'=>$online,'realmStatus'=>$realmStatus,'uptime'=>$uptime,
            'wintergrasp'=>$wintergrasp,'flash'=>Flash::take(),'lang'=>'es',
        ]);
    }
}
<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Throwable;
use Yaniel\Core\GameCoreSchema;
use Yaniel\Core\{Auth,Flash,Guard,Translator,View,Database};
use Yaniel\Models\{CharacterRepository,ContentRepository,GuideRepository,MacroRepository,BattlegroundRepository};
use Yaniel\Core\Env;
use Yaniel\Services\WorldMapDataService;

final class PublicPageController
{
    public function news(): void { $this->contentPage('noticias','Noticias'); }
    public function rules(): void { $this->contentPage('reglas','Reglas'); }

    private function contentPage(string $type,string $title): void
    {
        $rows=[];
        try { $rows=(new ContentRepository())->all($type,Translator::lang()); }
        catch(Throwable $e) { error_log('[content:'.$type.'] '.$e->getMessage()); }
        View::render('content/list',['pageTitle'=>$title,'contentTitle'=>$title,'rows'=>$rows,'flash'=>Flash::take()]);
    }

    public function guides(): void
    {
        View::render('guides/index', [
            'pageTitle' => 'Guías de Azeroth',
            'pageStylesheets' => ['/assets/css/guides-macros.css'],
        ]);
    }

    public function macroGuides(): void
    {
        $macros = [];
        try {
            $macros = (new MacroRepository())->all();
        } catch (Throwable $error) {
            error_log('[guide-macros] ' . $error->getMessage());
        }

        View::render('guides/macros', [
            'pageTitle' => 'Macros WotLK 3.3.5a',
            'pageStylesheets' => ['/assets/css/guides-macros.css'],
            'pageScripts' => ['/assets/js/guides-macros.js'],
            'macros' => $macros,
        ]);
    }

    public function professionGuides(): void
    {
        $guides = [];
        try {
            $guides = (new GuideRepository())->all();
        } catch (Throwable $error) {
            error_log('[guide-professions] ' . $error->getMessage());
        }

        View::render('guides/professions', [
            'pageTitle' => 'Guías de profesiones',
            'guides' => $guides,
        ]);
    }

    public function battlegroundGuides(): void
    {
        $battlegrounds = [];
        try {
            $battlegrounds = (new BattlegroundRepository())->all();
        } catch (Throwable $error) {
            error_log('[guide-battlegrounds] ' . $error->getMessage());
        }

        View::render('guides/battlegrounds', [
            'pageTitle' => 'Campos de batalla',
            'pageStylesheets' => ['/assets/css/guides-battlegrounds.css'],
            'pageScripts' => ['/assets/js/guides-battlegrounds.js'],
            'battlegrounds' => $battlegrounds,
        ]);
    }

    public function chooseClass(): void
    {
        View::render('guides/choose-class', [
            'pageTitle' => 'Elegir una clase · WotLK 3.3.5a',
            'pageStylesheets' => ['/assets/css/guides-choose-class.css'],
            'pageScripts' => ['/assets/js/guides-choose-class.js'],
        ]);
    }

    public function factions(): void
    {
        $stats=['alliance_total'=>0,'horde_total'=>0,'alliance_online'=>0,'horde_online'=>0];
        try { $stats=(new CharacterRepository())->factionCounts(); }
        catch(Throwable $e) { error_log('[factions] '.$e->getMessage()); }
        View::render('ranking/factions',['pageTitle'=>'Facciones','stats'=>$stats]);
    }

    /** PvP/JcJ overview. Combat queries run only when this dedicated page is requested. */
    public function pvp(): void
    {
        $repo=new CharacterRepository();
        $summary=['fighters'=>0,'totalKills'=>0,'bestKills'=>0,'arenaTeams'=>0,'seasonGames'=>0,'seasonWins'=>0];
        $topKills=[];
        $arenaByBracket=[2=>[],3=>[],5=>[]];
        $arenaTeamsByBracket=[2=>[],3=>[],5=>[]];

        $load=static function(string $context,callable $callback,mixed $fallback): mixed {
            try{return $callback();}
            catch(Throwable $error){error_log('[pvp:'.$context.'] '.$error->getMessage());return $fallback;}
        };

        $summary=$load('summary',static fn()=>$repo->pvpSummary(),$summary);
        $topKills=$load('kills',static fn()=>$repo->rankings('pvp',10),[]);
        foreach([2=>0,3=>1,5=>2] as $bracket=>$slot){
            $arenaByBracket[$bracket]=$load('arena-'.$bracket,static fn()=>$repo->topArenaBracket($slot,10),[]);
            $arenaTeamsByBracket[$bracket]=$load('teams-'.$bracket,static fn()=>$repo->topArenaTeams($bracket,5),[]);
        }

        View::render('pvp/index',[
            'pageTitle'=>'PvP y JcJ',
            'pageStylesheets'=>['/assets/css/home-dashboard.css'],
            'pvpSummary'=>$summary,
            'topKills'=>$topKills,
            'arenaByBracket'=>$arenaByBracket,
            'arenaTeamsByBracket'=>$arenaTeamsByBracket,
        ]);
    }

    public function ranking(): void
    {
        // Migración completa de la página ranking.php original a MVC.
        // La definición de pestañas conserva los cuatro rankings, sus iconos,
        // columnas de orden y formatos; la consulta SQL vive en el repositorio.
        $rankings = [
            'nivel' => ['title'=>'Nivel','icon'=>'★','metric'=>'level','valueField'=>'level','format'=>fn($value): string => (string)(int)$value],
            'oro' => ['title'=>'Oro','icon'=>'◈','metric'=>'gold','valueField'=>'money','format'=>fn($value): string => number_format(intdiv(max(0,(int)$value),10000)).' oro'],
            'tiempo' => ['title'=>'Tiempo jugado','icon'=>'◷','metric'=>'time','valueField'=>'totaltime','format'=>fn($value): string => (string)intdiv(max(0,(int)$value),3600).' h'],
        ];

        $requestedMetric = (string) ($_GET['tipo'] ?? 'nivel');
        if (in_array($requestedMetric, ['pvp','arena2','arena3','arena5'], true)) {
            \Yaniel\Core\Http::redirect('/pvp', 302);
            return;
        }
        $metric = $requestedMetric;
        if (!isset($rankings[$metric])) {
            $metric = 'nivel';
        }
        $rankingConfig = $rankings[$metric];

        $labels = [
            'eyebrow' => 'HÉROES DE AZEROTH',
            'title' => 'Ranking',
            'subtitle' => 'Los 50 mejores personajes del reino.',
            'position' => '#', 'character' => 'Personaje', 'level' => 'Nivel',
            'race' => 'Raza', 'class' => 'Clase',
            'empty' => 'No hay personajes en este ranking todavía.',
            'db_error' => 'No se pudo cargar el ranking. Inténtalo de nuevo más tarde.',
            'online' => 'En línea', 'offline' => 'Desconectado',
            'race_names' => [1=>'Humano',2=>'Orco',3=>'Enano',4=>'Elfo de la Noche',5=>'No-Muerto',6=>'Tauren',7=>'Gnomo',8=>'Trol',10=>'Elfo de Sangre',11=>'Draenei'],
            'class_names' => [1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida'],
        ];

        $labels['subtitle'] = match ($metric) {
            'pvp' => 'Los personajes con más bajas JcJ acumuladas en el reino.',
            'arena2' => 'Clasificación individual de rating en arenas 2v2.',
            'arena3' => 'Clasificación individual de rating en arenas 3v3.',
            'arena5' => 'Clasificación individual de rating en arenas 5v5.',
            default => 'Los 50 mejores personajes del reino.',
        };

        $rows = [];
        $databaseError = false;
        try {
            // Reutiliza la conexión compartida y la lista blanca del repositorio.
            $rows = (new CharacterRepository())->rankings($rankingConfig['metric'], 50);
            foreach ($rows as &$row) {
                $row['ranking_value'] = $rankingConfig['format']($row[$rankingConfig['valueField']] ?? 0);
            }
            unset($row);
        } catch (Throwable $e) {
            $databaseError = true;
            error_log('[ranking] ' . $e->getMessage());
        }

        View::render('ranking/index', [
            'pageTitle' => 'Ranking',
            'rows' => $rows,
            'metric' => $metric,
            'rankings' => $rankings,
            'rankingConfig' => $rankingConfig,
            'labels' => $labels,
            'databaseError' => $databaseError,
        ]);
    }

    /** Public directory of all guilds with pagination and name search. */
    public function guilds(): void
    {
        $repo = new CharacterRepository();
        $search = trim((string) ($_GET['buscar'] ?? ''));
        if (function_exists('mb_substr')) $search = mb_substr($search, 0, 80);
        else $search = substr($search, 0, 80);

        $perPage = 24;
        $page = max(1, (int) ($_GET['pagina'] ?? 1));
        $guilds = [];
        $total = 0;
        $totalPages = 1;
        $databaseError = false;

        try {
            $total = $repo->guildDirectoryCount($search);
            $totalPages = max(1, (int) ceil($total / $perPage));
            $page = min($page, $totalPages);
            $guilds = $repo->guildDirectory($search, ($page - 1) * $perPage, $perPage);
        } catch (Throwable $error) {
            $databaseError = true;
            error_log('[guild-directory] ' . $error->getMessage());
        }

        View::render('guilds/index', [
            'pageTitle' => 'Hermandades',
            'pageStylesheets' => ['/assets/css/guilds.css'],
            'guilds' => $guilds,
            'search' => $search,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
            'databaseError' => $databaseError,
        ]);
    }

    /** Public detail page with every participant in the selected guild. */
    public function guild(): void
    {
        $guildId = (int) ($_GET['id'] ?? 0);
        if ($guildId <= 0) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Hermandad no encontrada']);
            return;
        }

        $repo = new CharacterRepository();
        $guild = null;
        $members = [];
        $memberTotal = 0;
        $perPage = 50;
        $page = max(1, (int) ($_GET['pagina'] ?? 1));
        $totalPages = 1;
        $databaseError = false;

        try {
            $guild = $repo->guildById($guildId);
            if ($guild !== null) {
                $memberTotal = $repo->guildMemberCount($guildId);
                $totalPages = max(1, (int) ceil($memberTotal / $perPage));
                $page = min($page, $totalPages);
                $members = $repo->guildMembers($guildId, ($page - 1) * $perPage, $perPage);
            }
        } catch (Throwable $error) {
            $databaseError = true;
            error_log('[guild-detail] ' . $error->getMessage());
        }

        if ($guild === null && !$databaseError) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Hermandad no encontrada']);
            return;
        }

        View::render('guilds/show', [
            'pageTitle' => $guild !== null ? (string) $guild['guild_name'] : 'Hermandad',
            'pageStylesheets' => ['/assets/css/guilds.css'],
            'guild' => $guild,
            'members' => $members,
            'memberTotal' => $memberTotal,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'databaseError' => $databaseError,
        ]);
    }

    public function sanctions(): void
    {
        $rows=[];
        $page=max(1,(int)($_GET['pagina']??1));
        $perPage=20;
        try {
            $auth=Database::connection('auth');
            if ($auth->query("SHOW TABLES LIKE 'account_banned'")->fetchColumn()) {
                // Never expose the private account login on the public sanctions page.
                $s=$auth->query("SELECT 'Cuenta' AS tipo,'Cuenta (nombre privado)' AS display_name,ab.bandate,ab.unbandate,ab.bannedby,ab.banreason FROM account_banned ab WHERE ab.active=1 AND (ab.unbandate=0 OR ab.unbandate=ab.bandate OR ab.unbandate>UNIX_TIMESTAMP()) ORDER BY ab.bandate DESC LIMIT 500");
                foreach($s->fetchAll() as $row) $rows[]=$row;
            }
        } catch(Throwable $e) { error_log('[sanctions:accounts] '.$e->getMessage()); }
        try {
            $chars=Database::connection('characters');
            if ($chars->query("SHOW TABLES LIKE 'character_banned'")->fetchColumn()) {
                // Keep the character name visible; use its GUID only if the character row is missing.
                $s=$chars->query("SELECT 'Personaje' AS tipo,COALESCE(NULLIF(c.name,''),CONCAT('Personaje #',cb.guid)) AS display_name,cb.bandate,cb.unbandate,cb.bannedby,cb.banreason FROM character_banned cb LEFT JOIN characters c ON c.guid=cb.guid WHERE cb.active=1 AND (cb.unbandate=0 OR cb.unbandate=cb.bandate OR cb.unbandate>UNIX_TIMESTAMP()) ORDER BY cb.bandate DESC LIMIT 500");
                foreach($s->fetchAll() as $row) $rows[]=$row;
            }
        } catch(Throwable $e) { error_log('[sanctions:characters] '.$e->getMessage()); }
        usort($rows,static fn(array $a,array $b): int => (int)($b['bandate']??0) <=> (int)($a['bandate']??0));
        $totalRows=count($rows);
        $totalPages=max(1,(int)ceil($totalRows/$perPage));
        $page=min($page,$totalPages);
        $rows=array_slice($rows,($page-1)*$perPage,$perPage);
        View::render('content/sanctions',['pageTitle'=>'Sanciones','rows'=>$rows,'page'=>$page,'totalPages'=>$totalPages,'totalRows'=>$totalRows]);
    }


    /** Interactive realm atlas: groups connected characters by their current WotLK zone. */
    /**
     * Interactive realm map, using Dustin Hendrickson's AzerothCore Playermap
     * coordinate projection and the CMS' shared PDO/location services.
     */
    /**
     * Builds the current public map snapshot from the live characters database.
     * The same snapshot feeds the initial HTML page and the lightweight polling endpoint.
     */
    private function loadWorldMapSnapshot(): array
    {
    
            $characters = [];
            $databaseError = false;
            try {
                // Load GM accounts first. If auth cannot be checked, fail closed:
                // never risk exposing a GM character on the public map.
                $auth = Database::connection('auth');
                $access = GameCoreSchema::accountAccessColumns($auth);
                $quote = static fn(string $column): string => chr(96) . $column . chr(96);
                $accountColumn = $quote($access['account']);
                $levelColumn = $quote($access['level']);
                $realmFilter = $access['realm'] !== null
                    ? ' AND ' . $quote($access['realm']) . ' IN (-1, 1)'
                    : '';
                $gmRows = $auth->query(
                    "SELECT DISTINCT {$accountColumn} FROM account_access WHERE {$levelColumn} > 0{$realmFilter}"
                )->fetchAll(\PDO::FETCH_COLUMN);
                $gmAccountIds = array_fill_keys(array_map('intval', $gmRows), true);
    
                $db = Database::connection('characters');
                $characters = $db->query(
                    "SELECT c.guid, c.account AS account_id,
                            c.name, c.race, c.class, c.gender, c.level,
                            c.zone AS zone_id, c.map AS map_id,
                            c.position_x, c.position_y,
                            COALESCE(g.name, '') AS guild_name
                     FROM characters c
                     LEFT JOIN guild_member gm ON gm.guid = c.guid
                     LEFT JOIN guild g ON g.guildid = gm.guildid
                     WHERE c.online = 1
                     ORDER BY c.name ASC
                     LIMIT 1000"
                )->fetchAll();
                $characters = \Yaniel\Support\CharacterLocation::enrich($characters);
    
                // All GM accounts are excluded, regardless of GM mode or visibility flags.
                $characters = array_values(array_filter(
                    $characters,
                    static fn(array $character): bool =>
                        !isset($gmAccountIds[(int) ($character['account_id'] ?? 0)])
                ));
            } catch (Throwable $error) {
                $databaseError = true;
                error_log('[world-map] ' . $error->getMessage());
            }
    
            $continentNames = [
                0 => 'Reinos del Este',
                1 => 'Kalimdor',
                530 => 'Terrallende',
                571 => 'Rasganorte',
                609 => 'Reinos del Este',
            ];
            // Instance IDs share the same continent layers as the local Wowcalc-style map.
            $outlandInstances = [540, 542, 543, 544, 545, 546, 547, 548, 550, 552, 553, 554, 555, 556, 557, 558, 559, 562, 564, 565];
            $northrendInstances = [533, 574, 575, 576, 578, 599, 600, 601, 602, 603, 604, 608, 615, 616, 617, 619, 624, 631, 632, 649, 650, 658, 668, 724];
            // These map IDs have fixed Azeroth marker coordinates in the adapted original map.
            // Keep this list in sync with instanceX[0]/instanceY[0] in assets/js/world-map.js.
            $azerothInstances = [2, 13, 17, 30, 33, 34, 35, 36, 37, 43, 44, 47, 48, 70, 90, 109, 129, 150, 169, 189, 209, 229, 230, 249, 269, 289, 309, 329, 349, 369, 389, 409, 429, 449, 450, 451, 469, 489, 509, 529, 531, 532, 534, 560, 568, 572, 580, 585, 595, 618];
            $layers = [
                0 => 'azeroth',
                1 => 'azeroth',
                571 => 'northrend',
                609 => 'azeroth',
            ];
            foreach ($azerothInstances as $instanceId) {
                $layers[$instanceId] = 'azeroth';
            }
            foreach ($outlandInstances as $instanceId) {
                $layers[$instanceId] = 'outland';
            }
            foreach ($northrendInstances as $instanceId) {
                $layers[$instanceId] = 'northrend';
            }
            $zones = [];
            $mapPlayers = [];
            $factionCounts = ['alliance' => 0, 'horde' => 0];
    
            foreach ($characters as $character) {
                $mapId = (int) ($character['map_id'] ?? -1);
                $race = (int) ($character['race'] ?? 0);
                $positionX = (float) ($character['position_x'] ?? 0);
                $positionY = (float) ($character['position_y'] ?? 0);
                // Map 530 is shared by Outland and the two starting-island groups.
                // Classify by the authoritative WotLK AreaID (characters.zone), never by
                // approximate world-coordinate thresholds.
                $zoneId = (int) ($character['zone_id'] ?? 0);
                $isBloodElfIsles = $mapId === 530
                    && in_array($zoneId, [3430, 3433, 3487, 4080], true);
                $isDraeneiIsles = $mapId === 530
                    && in_array($zoneId, [3524, 3525, 3557], true);
                $isAzerothStartingIsles = $isBloodElfIsles || $isDraeneiIsles;
                $faction = in_array($race, [2, 5, 6, 8, 10], true) ? 'horde' : 'alliance';
                $factionCounts[$faction]++;
                $continent = $isBloodElfIsles
                    ? 'Reinos del Este'
                    : ($isDraeneiIsles
                        ? 'Kalimdor'
                        : ($continentNames[$mapId] ?? 'Instancias y otras zonas'));
                $layer = $isAzerothStartingIsles
                    ? 'azeroth'
                    : ($mapId === 530 ? 'outland' : ($layers[$mapId] ?? ''));
                $zoneName = trim((string) ($character['location_name'] ?? 'Ubicación no disponible'));
                $key = $mapId . ':' . $zoneName;
    
                if (!isset($zones[$key])) {
                    $zones[$key] = [
                        'key' => $key,
                        'map_id' => $mapId,
                        'continent' => $continent,
                        'zone' => $zoneName,
                        'count' => 0,
                        'players' => [],
                    ];
                }
                $zones[$key]['count']++;
                $zones[$key]['players'][] = $character;
    
                $mapPlayers[] = [
                    'guid' => (int) ($character['guid'] ?? 0),
                    'name' => (string) ($character['name'] ?? ''),
                    'race' => $race,
                    'class' => (int) ($character['class'] ?? 0),
                    'gender' => (int) ($character['gender'] ?? 0),
                    'level' => (int) ($character['level'] ?? 0),
                    'map_id' => $mapId,
                    'zone_id' => (int) ($character['zone_id'] ?? 0),
                    'zone' => $zoneName,
                    'map_name' => (string) ($character['location_map_name'] ?? ''),
                    'position_x' => $positionX,
                    'position_y' => $positionY,
                    'guild' => (string) ($character['guild_name'] ?? ''),
                    'faction' => $faction,
                    'continent' => $continent,
                    'layer' => $layer,
                ];
            }
    
            uasort($zones, static fn(array $a, array $b): int => $b['count'] <=> $a['count']);
            $continentCounts = [
                'Reinos del Este' => 0,
                'Kalimdor' => 0,
                'Terrallende' => 0,
                'Rasganorte' => 0,
                'Instancias y otras zonas' => 0,
            ];
            foreach ($mapPlayers as $player) {
                $continentCounts[$player['continent']]++;
            }

        return [
            'worldMapZones' => array_values($zones),
            'worldMapPlayers' => $mapPlayers,
            'worldMapTotal' => count($mapPlayers),
            'worldMapCounts' => $continentCounts,
            'worldMapFactionCounts' => $factionCounts,
            'worldMapDatabaseError' => $databaseError,
        ];
    }

    /** Full page: static map layers are loaded once, not on every position refresh. */
    public function worldMap(): void
    {
        $snapshot = $this->loadWorldMapSnapshot();
        $mapData = (new WorldMapDataService())->load();

        View::render('world-map/index', array_merge($snapshot, [
            'pageTitle' => 'Mapa del reino',
            'pageStylesheets' => ['/assets/css/world-map.css'],
            'pageScripts' => ['/assets/js/world-map.js'],
            'worldMapAreas' => $mapData['mapAreas'],
        ]));
    }

    /**
     * Lightweight JSON endpoint used by the live map poller.
     * It intentionally does not reload static services, POIs or map assets.
     */
    public function worldMapData(): void
    {
        $snapshot = $this->loadWorldMapSnapshot();
        $payload = [
            'ok' => empty($snapshot['worldMapDatabaseError']),
            'error' => '',
            'players' => $snapshot['worldMapPlayers'],
            'total' => $snapshot['worldMapTotal'],
            'counts' => $snapshot['worldMapCounts'],
            'factions' => $snapshot['worldMapFactionCounts'],
            'updatedAt' => date('d/m/Y H:i:s'),
            'directoryHtml' => '',
        ];

        if ($payload['ok']) {
            $zones = $snapshot['worldMapZones'];
            $total = $snapshot['worldMapTotal'];
            ob_start();
            require YANIEL_ROOT . '/app/Views/world-map/online-directory.php';
            $payload['directoryHtml'] = (string) ob_get_clean();
        }

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    public function profile(): void
    {
        // The original perfil.php accepted ?guid= and displayed a public character sheet.
        // Without a GUID, preserve the MVC account character-list page.
        if ((int)($_GET['guid'] ?? 0) > 0) {
            (new ArmoryController())->index();
            return;
        }
        Guard::login();
        $rows=(new CharacterRepository())->forAccount((int)Auth::id());
        View::render('account/profile',['pageTitle'=>'Personajes','characters'=>$rows]);
    }

}

<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Throwable;
use Yaniel\Core\{Auth,Database,Env,Flash,Guard,Http,Translator,View};
use Yaniel\Models\AccountRepository;
use Yaniel\Models\AccountActivationRepository;
use Yaniel\Services\AccountMailService;
use Yaniel\Services\GmTicketService;
final class AdminController
{
    private const TABS=['items','noticias','reglas','usuarios','personajes','codigos','rifas','ruleta','monturas','teletransporte','anuncios','consultas'];

    public function index(): void
    {
        Guard::admin();
        $tab=(string)($_GET['tab']??'items'); if(!in_array($tab,self::TABS,true))$tab='items';
        if($tab==='anuncios' && !$this->canManageServerAnnouncements()){
            http_response_code(403);
            View::render('errors/403',['pageTitle'=>'Acceso denegado']);
            return;
        }
        $data=['pageTitle'=>'Panel GM','tab'=>$tab,'flash'=>Flash::take(),'csrfField'=>\Yaniel\Core\Csrf::field(),'canManageAnnouncements'=>$this->canManageServerAnnouncements()];
        $data['ticketCounts']=['open'=>0,'new'=>0,'closed'=>0,'followup'=>0];
        try{
            $ticketService=new GmTicketService();
            $data['ticketCounts']=$ticketService->counts();
            $data['ticketNotifications']=$ticketService->notificationSnapshot();
            if($tab==='consultas'){
                $data['ticketFilter']=(string)($_GET['estado']??'abiertas');
                if(!in_array($data['ticketFilter'],['nuevas','abiertas','cerradas','todas'],true))$data['ticketFilter']='abiertas';
                $data['ticketSearch']=trim((string)($_GET['buscar']??''));
                $data['tickets']=$ticketService->listTickets($data['ticketFilter'],$data['ticketSearch']);
            }
        }catch(Throwable $ticketError){
            error_log('[admin:gm-tickets] '.$ticketError->getMessage());
            $data['ticketSystemError'] = true;
            $data['tickets'] = [];
        }
        try{
            $shop = in_array($tab, ['items','codigos','rifas','teletransporte'], true) ? Database::connection('shop') : null;
            if($tab==='items'){$data['items']=$shop->query('SELECT * FROM web_shop_items ORDER BY id DESC LIMIT 200')->fetchAll();$data['categories']=$shop->query('SELECT * FROM web_shop_categories ORDER BY id')->fetchAll();$charDb=Database::connection('characters');$charName=(string)$charDb->query('SELECT DATABASE()')->fetchColumn();if(!preg_match('/^[A-Za-z0-9_]+$/',$charName))throw new \RuntimeException('Nombre de base de personajes no válido.');$data['shopPending']=$shop->query("SELECT p.id,p.account_id,p.character_guid,p.item_entry,p.cantidad,p.precio_pagado,p.estado,p.fecha_compra,c.name AS char_name,i.nombre AS item_nombre FROM web_shop_purchases p LEFT JOIN `{$charName}`.characters c ON c.guid=p.character_guid LEFT JOIN web_shop_items i ON i.item_entry=p.item_entry WHERE p.estado='pendiente' ORDER BY p.id ASC LIMIT 100")->fetchAll();$data['shopLedgerPending']=$shop->query("SELECT id,account_id,state,detail,created_at FROM web_operation_requests WHERE operation='shop_purchase' AND (state='pending' OR (state='processing' AND created_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE))) AND detail LIKE '%Compra 0;%' ORDER BY created_at ASC LIMIT 100")->fetchAll();}
            if($tab==='noticias'||$tab==='reglas'){$data['rowsEs']=(new \Yaniel\Models\ContentRepository())->all($tab,'es');}
            if($tab==='usuarios'){
                $data['users']=(new AccountRepository())->listUsers((string)($_GET['buscar']??''),50,0);
                foreach($data['users'] as &$socialUser){$socialUser['social_rank_key']=\Yaniel\Services\SocialRank::storedKey((int)$socialUser['id']);}
                unset($socialUser);
                $activationRepository = new AccountActivationRepository();
                $data['accountStatuses'] = $activationRepository->statusesFor(array_column($data['users'], 'id'));
                $data['pendingAccountCount'] = $activationRepository->pendingCount();
                $data['accountBanTableAvailable']=(bool)Database::connection('auth')->query("SHOW TABLES LIKE 'account_banned'")->fetchColumn();
            }
            if($tab==='personajes'){$data['characters']=(new \Yaniel\Models\CharacterRepository())->searchForModeration((string)($_GET['buscar']??''),100);$data['characterBanTableAvailable']=(bool)Database::connection('characters')->query("SHOW TABLES LIKE 'character_banned'")->fetchColumn();}
            if($tab==='codigos'){
                $data['codes']=$shop->query('SELECT * FROM web_gift_codes ORDER BY id DESC LIMIT 200')->fetchAll();
                $data['giftPending']=$shop->query("SELECT r.id,r.codigo_id,r.account_id,r.character_guid,r.delivery_state,r.fecha_canje,c.codigo,c.tipo,c.valor FROM web_gift_redemptions r INNER JOIN web_gift_codes c ON c.id=r.codigo_id WHERE r.delivery_state IN ('processing','pending') ORDER BY r.fecha_canje ASC LIMIT 100")->fetchAll();
            }
            if($tab==='rifas'){$data['raffles']=$shop->query('SELECT * FROM web_rifas ORDER BY id DESC LIMIT 100')->fetchAll();$data['raffleMoneyPending']=$shop->query("SELECT id,account_id,request_key,state,detail,created_at,updated_at FROM web_operation_requests WHERE operation='raffle_tickets' AND state IN ('processing','pending') ORDER BY created_at ASC LIMIT 100")->fetchAll();}
            if($tab==='teletransporte'){$data['teleportDestinations']=(new \Yaniel\Services\TeleportAdminService())->all();$data['teleportPending']=$shop->query("SELECT id,account_id,state,detail,created_at FROM web_operation_requests WHERE operation='teleport' AND state IN ('processing','pending') ORDER BY created_at ASC LIMIT 100")->fetchAll();}
            if($tab==='monturas'){$data['mounts']=\Yaniel\Models\MountCatalog::all();$selectedKey=(string)($_GET['mount']??'');$data['selectedMount']=null;foreach($data['mounts'] as $mount){if($mount['key']===$selectedKey){$data['selectedMount']=$mount;break;}}if($data['selectedMount']===null && !empty($data['mounts']))$data['selectedMount']=$data['mounts'][0];}
            if($tab==='anuncios'){$data['announcementState']=(new \Yaniel\Services\ServerAnnouncementScheduleService())->dashboard();}
        }catch(Throwable $e){error_log('[admin:index] '.$e->getMessage());}
        if ($tab === 'ruleta') {
            require_once YANIEL_ROOT . '/app/Support/ruleta_config.php';
            $data['config'] = ruleta_config();
        }
        View::render('admin/index',$data);
    }

    public function ticketSummaryAction(): void
    {
        Guard::admin();
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        try {
            $service = new GmTicketService();
            echo json_encode([
                'ok' => true,
                'counts' => $service->counts(),
                'notifications' => $service->notificationSnapshot(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (Throwable $e) {
            error_log('[admin:gm-tickets:summary] '.$e->getMessage());
            http_response_code(503);
            echo json_encode(['ok'=>false,'message'=>'No se pudo consultar el estado de los tickets.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

    /** Private GM-only map focused on the player's last saved character position. */
    public function ticketMapAction(): void
    {
        Guard::admin();
        try {
            $ticket = (new GmTicketService())->ticketLocation((int) ($_GET['id'] ?? 0));
            if (!$ticket) {
                Flash::set('error', 'No se encontró la consulta solicitada.');
                Http::redirect('/admin?tab=consultas');
                return;
            }

            $mapId = (int) ($ticket['currentMapId'] ?? $ticket['mapId'] ?? 0);
            $zoneId = (int) ($ticket['currentZoneId'] ?? 0);
            $x = (float) ($ticket['currentPosX'] ?? $ticket['posX'] ?? 0);
            $y = (float) ($ticket['currentPosY'] ?? $ticket['posY'] ?? 0);
            $z = (float) ($ticket['currentPosZ'] ?? $ticket['posZ'] ?? 0);
            $bloodElfIsles = $mapId === 530 && in_array($zoneId, [3430, 3433, 3487, 4080], true);
            $draeneiIsles = $mapId === 530 && in_array($zoneId, [3524, 3525, 3557], true);

            $outlandInstances = [540,542,543,544,545,546,547,548,550,552,553,554,555,556,557,558,559,562,564,565];
            $northrendInstances = [533,574,575,576,578,599,600,601,602,603,604,608,615,616,617,619,624,631,632,649,650,658,668,724];
            $azerothInstances = [2,13,17,30,33,34,35,36,37,43,44,47,48,70,90,109,129,150,169,189,209,229,230,249,269,289,309,329,349,369,389,409,429,449,450,451,469,489,509,529,531,532,534,560,568,572,580,585,595,618];

            if ($draeneiIsles || $mapId === 1) {
                $region = 'kalimdor';
            } elseif ($bloodElfIsles || $mapId === 0 || $mapId === 609 || in_array($mapId, $azerothInstances, true)) {
                $region = 'eastern-kingdoms';
            } elseif ($mapId === 571 || in_array($mapId, $northrendInstances, true)) {
                $region = 'northrend';
            } elseif ($mapId === 530 || in_array($mapId, $outlandInstances, true)) {
                $region = 'outland';
            } else {
                $region = 'eastern-kingdoms';
            }

            $layer = in_array($region, ['kalimdor', 'eastern-kingdoms'], true) ? 'azeroth' : $region;
            $continentNames = [
                'kalimdor' => 'Kalimdor',
                'eastern-kingdoms' => 'Reinos del Este',
                'outland' => 'Terrallende',
                'northrend' => 'Rasganorte',
            ];
            $continentName = $continentNames[$region] ?? 'Reinos del Este';
            $race = (int) ($ticket['characterRace'] ?? 0);
            $faction = in_array($race, [2, 5, 6, 8, 10], true) ? 'horde' : 'alliance';
            $playerName = (string) ($ticket['characterName'] ?: $ticket['name'] ?: 'Personaje');

            $mapPlayer = [
                'guid' => (int) ($ticket['playerGuid'] ?? 0),
                'name' => $playerName,
                'race' => $race,
                'class' => (int) ($ticket['characterClass'] ?? 0),
                'gender' => (int) ($ticket['characterGender'] ?? 0),
                'level' => (int) ($ticket['characterLevel'] ?? 0),
                'map_id' => $mapId,
                'zone_id' => $zoneId,
                'zone' => (string) ($ticket['currentLocationName'] ?? 'Ubicación no disponible'),
                'map_name' => (string) ($ticket['currentMapName'] ?? ''),
                'position_x' => $x,
                'position_y' => $y,
                'guild' => '',
                'faction' => $faction,
                'continent' => $continentName,
                'layer' => $layer,
            ];

            $counts = [
                'Reinos del Este' => 0,
                'Kalimdor' => 0,
                'Terrallende' => 0,
                'Rasganorte' => 0,
                'Instancias y otras zonas' => 0,
            ];
            $counts[$continentName] = 1;
            $mapData = (new \Yaniel\Services\WorldMapDataService())->load();

            View::render('world-map/index', [
                'pageTitle' => 'Ubicación de ' . $playerName,
                'pageStylesheets' => ['/assets/css/world-map.css'],
                'pageScripts' => ['/assets/js/world-map.js'],
                'worldMapZones' => [],
                'worldMapPlayers' => [$mapPlayer],
                'worldMapTotal' => 1,
                'worldMapCounts' => $counts,
                'worldMapFactionCounts' => [
                    'alliance' => $faction === 'alliance' ? 1 : 0,
                    'horde' => $faction === 'horde' ? 1 : 0,
                ],
                'worldMapDatabaseError' => false,
                'worldMapAreas' => $mapData['mapAreas'],
                'worldMapFocusGuid' => (int) ($ticket['playerGuid'] ?? 0),
                'worldMapFocusedPlayer' => [
                    'ticketId' => (int) $ticket['id'],
                    'name' => $playerName,
                    'online' => (int) ($ticket['characterOnline'] ?? 0) === 1,
                    'locationName' => (string) ($ticket['currentLocationName'] ?? 'Ubicación no disponible'),
                    'mapName' => (string) ($ticket['currentMapName'] ?? ''),
                    'mapId' => $mapId,
                    'zoneId' => $zoneId,
                    'x' => $x,
                    'y' => $y,
                    'z' => $z,
                    'source' => (string) ($ticket['locationSource'] ?? 'ticket'),
                    'searchName' => $playerName,
                ],
            ]);
        } catch (Throwable $error) {
            error_log('[admin:gm-ticket-map] ' . $error->getMessage());
            Http::redirect('/admin?tab=consultas');
        }
    }

    public function action(): void
    {
        Guard::admin(); Guard::post();
        $action=(string)($_POST['action']??'');
        $successMessage=Translator::t('admin_saved');
        try{
            switch($action){
                case 'news_create': $this->saveContent('noticias',null); break;
                case 'news_update': $this->saveContent('noticias',(int)($_POST['id']??-1)); break;
                case 'news_delete': $this->deleteContent('noticias',(int)($_POST['id']??-1)); break;
                case 'rules_create': $this->saveContent('reglas',null); break;
                case 'rules_update': $this->saveContent('reglas',(int)($_POST['id']??-1)); break;
                case 'rules_delete': $this->deleteContent('reglas',(int)($_POST['id']??-1)); break;
                case 'gift_create': $this->createGiftCode(); break;
                case 'gift_toggle': $this->giftToggle((int)($_POST['id']??0)); break;
                case 'gift_delete': $this->giftDelete((int)($_POST['id']??0)); break;
                case 'teleport_save': (new \Yaniel\Services\TeleportAdminService())->save($_POST); break;
                case 'teleport_toggle': (new \Yaniel\Services\TeleportAdminService())->toggle((int)($_POST['id']??0)); break;
                case 'teleport_delete': (new \Yaniel\Services\TeleportAdminService())->delete((int)($_POST['id']??0)); break;
                case 'mount_update': (new \Yaniel\Services\MountAdminService())->save($_POST, $_FILES['mount_image'] ?? []); break;
                case 'item_create': $this->itemCreate(); break;
                case 'item_update': $this->itemUpdate(); break;
                case 'item_toggle': $this->itemToggle((int)($_POST['id']??0)); break;
                case 'item_delete': $this->itemDelete((int)($_POST['id']??0)); break;
                case 'user_account_status': $successMessage=$this->userAccountStatus((int)($_POST['id']??0),(string)($_POST['account_status']??'')); break;
                case 'user_ban': $this->userBan((int)($_POST['id']??0),trim((string)($_POST['reason']??'')),(int)($_POST['duration']??0)); break;
                case 'user_unban': $this->userUnban((int)($_POST['id']??0)); break;
                case 'user_mute': $this->userMute((int)($_POST['id']??0),trim((string)($_POST['reason']??'')),(int)($_POST['mute_duration']??0)); break;
                case 'user_unmute': $this->userUnmute((int)($_POST['id']??0)); break;
                case 'user_gm': $this->userGm((int)($_POST['id']??0),(int)($_POST['gmlevel']??0)); break;
                case 'user_social_rank': $this->userSocialRank((int)($_POST['id']??0),(string)($_POST['social_rank']??'player')); break;
                case 'character_ban': $this->characterBan((int)($_POST['guid']??0),trim((string)($_POST['reason']??'')),(int)($_POST['duration']??0)); break;
                case 'character_unban': $this->characterUnban((int)($_POST['guid']??0)); break;
                case 'raffle_create': $this->raffleCreate(); break;
                case 'raffle_toggle': $this->raffleToggle((int)($_POST['id']??0)); break;
                case 'raffle_finish': $this->raffleFinish((int)($_POST['id']??0)); break;
                case 'raffle_prize_confirm': $this->rafflePrizeConfirm((int)($_POST['id']??0)); $successMessage='Entrega del premio marcada como confirmada.'; break;
                case 'raffle_delete': $this->raffleDelete((int)($_POST['id']??0)); break;
                case 'roulette_save': $this->saveRouletteSettings(); $successMessage='Configuración de la ruleta guardada.'; break;
                case 'ticket_view': (new GmTicketService())->markViewed((int)($_POST['id']??0)); $successMessage='Consulta marcada como revisada.'; break;
                case 'ticket_reply': (new GmTicketService())->reply((int)($_POST['id']??0),(string)($_POST['message']??'')); $successMessage='Respuesta enviada al jugador y ticket marcado como completado.'; break;
                case 'ticket_close': (new GmTicketService())->close((int)($_POST['id']??0)); $successMessage='Consulta cerrada correctamente.'; break;
                case 'announcement_schedule': $successMessage=$this->scheduleServerAnnouncements(); break;
                case 'announcement_cancel': $successMessage=$this->cancelServerAnnouncementBatch((string)($_POST['batch_id']??'')); break;
                case 'announcement_delete': $successMessage=$this->deleteServerAnnouncement((int)($_POST['id']??0)); break;
                default: throw new \RuntimeException('Acción administrativa no reconocida.');
            }
            Flash::set('success',$successMessage);
        }catch(Throwable $e){error_log('[admin:action] '.$e->getMessage());$safeMessage = ($e instanceof \RuntimeException && !$e instanceof \PDOException) ? $e->getMessage() : 'No se pudo completar la operación. Revisa los registros del servidor.';Flash::set('error',$safeMessage);}
        $tab=(string)($_POST['tab']??'items'); if(!in_array($tab,self::TABS,true))$tab='items';
        $suffix=$tab==='monturas'&&isset($_POST['mount_key'])?'&mount='.rawurlencode((string)$_POST['mount_key']):'';
        if($tab==='consultas'){
            $filter=(string)($_POST['estado']??'abiertas');
            if(in_array($filter,['nuevas','abiertas','cerradas','todas'],true))$suffix.='&estado='.rawurlencode($filter);
            $search=trim((string)($_POST['buscar']??''));
            if($search!=='')$suffix.='&buscar='.rawurlencode(mb_substr($search,0,80));
        }
        Http::redirect('/admin?tab='.$tab.$suffix);
    }


    private function saveContent(string $name,?int $id): void
    {
        $repo=new \Yaniel\Models\ContentRepository();
        $date=trim((string)($_POST['date']??date('Y-m-d')));
        if($date==='' || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) $date=date('Y-m-d');
        $title=trim((string)($_POST['title_es']??''));
        $body=trim((string)($_POST['body_es']??''));
        if($title==='' || $body==='') throw new \RuntimeException('Completa el título y el contenido.');
        if(mb_strlen($title)>180 || mb_strlen($body)>30000) throw new \RuntimeException('El título o el contenido supera el tamaño permitido.');

        $rows=$repo->all($name,'es');
        if($id!==null && ($id<0 || !array_key_exists($id,$rows))) {
            throw new \RuntimeException('No se encontró la entrada. Actualiza la página e inténtalo de nuevo.');
        }

        $isNews=$name==='noticias';
        $oldImage=null;
        if($id!==null) {
            $oldImage=$isNews && is_string($rows[$id]['imagen']??null) ? $rows[$id]['imagen'] : null;
        }

        $imageUploads=$isNews ? new \Yaniel\Services\NewsImageUploadService() : null;
        $newImage=$isNews ? $imageUploads->save($_FILES['news_image']??[]) : null;
        $removeImage=$isNews && !empty($_POST['remove_image']);

        $entry=['titulo'=>$title,'contenido'=>$body,'fecha'=>$date,'autor'=>Auth::username()??'GM'];
        if($isNews) {
            $entry['imagen']=$newImage ?? ($removeImage ? null : $oldImage);
        }

        if($id===null) {
            $nextId=1;
            foreach($rows as $row) $nextId=max($nextId,(int)($row['id']??0)+1);
            $entry['id']=$nextId;
            $rows[]=$entry;
        } else {
            $old=$rows[$id];
            $entry['id']=(int)($old['id']??($id+1));
            $entry['autor']=$old['autor']??(Auth::username()??'GM');
            $rows[$id]=$entry;
        }

        try {
            $repo->save($name,'es',array_values($rows));
        } catch(Throwable $error) {
            if($newImage!==null) $imageUploads?->delete($newImage);
            throw $error;
        }

        if($isNews && ($newImage!==null || $removeImage) && $oldImage!==null) {
            $imageUploads?->delete($oldImage);
        }
    }

    private function deleteContent(string $name,int $id): void
    {
        if($id<0) throw new \RuntimeException('Identificador de contenido no válido.');
        $repo=new \Yaniel\Models\ContentRepository();
        $rows=$repo->all($name,'es');
        if(!array_key_exists($id,$rows)) return;

        $image=$name==='noticias' && is_string($rows[$id]['imagen']??null) ? $rows[$id]['imagen'] : null;
        unset($rows[$id]);
        $repo->save($name,'es',array_values($rows));

        if($name==='noticias' && $image!==null) {
            (new \Yaniel\Services\NewsImageUploadService())->delete($image);
        }
    }

    private function createGiftCode(): void
    {
        $code=strtoupper(trim((string)($_POST['code']??'')));$type=(string)($_POST['reward_type']??'oro');$value=(int)($_POST['value']??0);$max=max(1,min(100000,(int)($_POST['max_uses']??1)));
        if(!preg_match('/^[A-Z0-9-]{4,50}$/',$code)||!in_array($type,['oro','item'],true)||$value<=0||$value>2147483647)throw new \RuntimeException('Datos de código no válidos.');
        // AzerothCore characters.money is an unsigned 32-bit copper value.
        if($type==='oro' && $value>429496)throw new \RuntimeException('El máximo de oro por código es 429 496 para evitar desbordar el dinero del personaje.');
        if($type==='item'){$w=Database::connection('world')->prepare('SELECT entry FROM item_template WHERE entry=? LIMIT 1');$w->execute([$value]);if(!$w->fetchColumn())throw new \RuntimeException('El ID del objeto no existe en la base de datos World.');}
        $expiry=trim((string)($_POST['expires_at']??''));
        if($expiry!==''){$expiry=str_replace('T',' ',$expiry);if(!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/',$expiry))throw new \RuntimeException('Fecha de expiración no válida.');$expiry.=':00';if(strtotime($expiry)<=time())throw new \RuntimeException('La fecha de expiración debe estar en el futuro.');}else{$expiry=null;}
        try{$stmt=Database::connection('shop')->prepare('INSERT INTO web_gift_codes (codigo,tipo,valor,usos_maximos,fecha_expiracion) VALUES (?,?,?,?,?)');$stmt->execute([$code,$type,$value,$max,$expiry]);}
        catch(\PDOException $e){if((string)$e->getCode()==='23000')throw new \RuntimeException('Ese código ya existe. Usa otro código.');throw $e;}
    }
    private function giftToggle(int $id): void { if($id<=0)throw new \RuntimeException('ID no válido.');$s=Database::connection('shop')->prepare('UPDATE web_gift_codes SET activo=1-activo WHERE id=?');$s->execute([$id]); }
    private function giftDelete(int $id): void
    {
        if($id<=0)throw new \RuntimeException('ID no válido.');
        $db=Database::connection('shop');
        $check=$db->prepare("SELECT COUNT(*) FROM web_gift_redemptions WHERE codigo_id=? AND delivery_state IN ('processing','pending')");
        $check->execute([$id]);
        if((int)$check->fetchColumn()>0)throw new \RuntimeException('No se puede eliminar este código: tiene una entrega pendiente de revisión.');
        $s=$db->prepare('DELETE FROM web_gift_codes WHERE id=?');
        $s->execute([$id]);
    }
    private function itemCreate(): void
    {
        $entry = (int)($_POST['item_entry'] ?? 0);
        $name = trim((string)($_POST['name_es'] ?? ''));
        $gold = (int)($_POST['price_gold'] ?? 0);
        $category = (int)($_POST['category_id'] ?? 0);
        if ($entry <= 0 || $name === '' || mb_strlen($name) > 100 || $gold <= 0 || $gold > 200000) {
            throw new \RuntimeException('Completa los datos. El precio debe estar entre 1 y 200 000 de oro.');
        }
        $world = Database::connection('world')->prepare('SELECT entry FROM item_template WHERE entry=? LIMIT 1');
        $world->execute([$entry]);
        if (!$world->fetchColumn()) throw new \RuntimeException('El artículo no existe en item_template de la base de datos World.');
        $categoryCheck = Database::connection('shop')->prepare('SELECT id FROM web_shop_categories WHERE id=? LIMIT 1');
        $categoryCheck->execute([$category]);
        if (!$categoryCheck->fetchColumn()) throw new \RuntimeException('Selecciona una categoría válida.');

        $uploads = new \Yaniel\Services\ImageUploadService();
        $image = $uploads->save($_FILES['item_image'] ?? []);
        try {
            $stmt = Database::connection('shop')->prepare('INSERT INTO web_shop_items (item_entry,nombre,nombre_en,precio,activo,categoria_id,imagen) VALUES (?,?,NULL,?,1,?,?)');
            $stmt->execute([$entry, $name, $gold * 10000, $category, $image]);
        } catch (Throwable $error) {
            $uploads->delete($image);
            throw $error;
        }
    }

    private function itemUpdate(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name_es'] ?? ''));
        $gold = (int)($_POST['price_gold'] ?? 0);
        $category = (int)($_POST['category_id'] ?? 0);
        if ($id <= 0 || $name === '' || mb_strlen($name) > 100 || $gold <= 0 || $gold > 200000) {
            throw new \RuntimeException('Los datos del artículo no son válidos.');
        }
        $shop = Database::connection('shop');
        $currentStmt = $shop->prepare('SELECT id,imagen FROM web_shop_items WHERE id=? LIMIT 1');
        $currentStmt->execute([$id]);
        $current = $currentStmt->fetch();
        if (!$current) throw new \RuntimeException('No se encontró el artículo que intentas editar.');
        $categoryCheck = $shop->prepare('SELECT id FROM web_shop_categories WHERE id=? LIMIT 1');
        $categoryCheck->execute([$category]);
        if (!$categoryCheck->fetchColumn()) throw new \RuntimeException('Selecciona una categoría válida.');

        $uploads = new \Yaniel\Services\ImageUploadService();
        $newImage = $uploads->save($_FILES['item_image'] ?? []);
        $removeImage = !empty($_POST['remove_image']);
        $finalImage = $newImage ?: ($removeImage ? null : ($current['imagen'] ?: null));
        try {
            $stmt = $shop->prepare('UPDATE web_shop_items SET nombre=?,nombre_en=NULL,precio=?,activo=?,categoria_id=?,imagen=? WHERE id=?');
            $stmt->execute([$name, $gold * 10000, !empty($_POST['activo']) ? 1 : 0, $category, $finalImage, $id]);
        } catch (Throwable $error) {
            $uploads->delete($newImage);
            throw $error;
        }
        if ($newImage || $removeImage) $uploads->delete((string)($current['imagen'] ?? ''));
    }

    private function itemToggle(int $id): void
    {
        if ($id <= 0) throw new \RuntimeException('ID no válido.');
        $s = Database::connection('shop')->prepare('UPDATE web_shop_items SET activo=1-activo WHERE id=?');
        $s->execute([$id]);
    }

    private function itemDelete(int $id): void
    {
        if ($id <= 0) throw new \RuntimeException('ID no válido.');
        $shop = Database::connection('shop');
        $find = $shop->prepare('SELECT imagen FROM web_shop_items WHERE id=? LIMIT 1');
        $find->execute([$id]);
        $image = $find->fetchColumn();
        $delete = $shop->prepare('DELETE FROM web_shop_items WHERE id=?');
        $delete->execute([$id]);
        if ($delete->rowCount() > 0 && is_string($image) && $image !== '') (new \Yaniel\Services\ImageUploadService())->delete($image);
    }
    private function userAccountStatus(int $id, string $status): string
    {
        if ($id <= 0 || $id === (int) Auth::id() || !in_array($status, ['active', 'disabled'], true)) {
            throw new \RuntimeException('Selecciona una cuenta y un estado válidos. No puedes cambiar tu propio acceso.');
        }

        $accounts = new AccountRepository();
        $account = $accounts->findById($id);
        if (!$account) {
            throw new \RuntimeException('La cuenta seleccionada no existe.');
        }
        if ($accounts->gmLevel($id) >= 4) {
            throw new \RuntimeException('Por seguridad, este panel no permite cambiar el estado de otra cuenta GM nivel 4 o superior.');
        }

        (new AccountActivationRepository())->setStatus($id, $status, (int) Auth::id());
        $email = trim((string) ($account['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                (new AccountMailService())->sendStatusChanged($email, (string) $account['username'], $status);
            } catch (Throwable $mailError) {
                error_log('[admin:account-status:mail] ' . $mailError->getMessage());
            }
        }

        return $status === 'active'
            ? 'Cuenta #' . $id . ' confirmada y activada.'
            : 'Cuenta #' . $id . ' desactivada.';
    }

    private function userBan(int $id,string $reason,int $duration=0): void
    {
        if($id<=0||$id===(int)Auth::id())throw new \RuntimeException('No puedes aplicar esta acción a esa cuenta.');
        $pdo=Database::connection('auth');
        if(!$pdo->query("SHOW TABLES LIKE 'account_banned'")->fetchColumn()) throw new \RuntimeException('No existe account_banned en la base de autenticación.');
        $seconds=$duration===0?0:max(60,min(315360000,$duration));
        $reason=trim(preg_replace('/[\\r\\n\\x00]+/u',' ',$reason)??'');
        $reason=$reason!==''?$reason:'Baneado por administrador';
        $pdo->beginTransaction();
        try {
            $max=$pdo->prepare('SELECT COALESCE(MAX(bandate),0) FROM account_banned WHERE id=?');$max->execute([$id]);
            $bandate=max(time(),(int)$max->fetchColumn()+1);
            // AzerothCore marks a permanent ban with unbandate equal to bandate.
            $unbandate=$seconds===0?$bandate:min(2147483647,$bandate+$seconds);
            $clear=$pdo->prepare('UPDATE account_banned SET active=0 WHERE id=? AND active=1');$clear->execute([$id]);
            $insert=$pdo->prepare('INSERT INTO account_banned (id,bandate,unbandate,bannedby,banreason,active) VALUES (?,?,?,?,?,1)');
            $insert->execute([$id,$bandate,$unbandate,Auth::username()??'GM',mb_substr($reason,0,250)]);
            $pdo->commit();
        } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
        // Account bans are effective at login; kick every active character now as well.
        try {
            $characters=Database::connection('characters')->prepare('SELECT name FROM characters WHERE account=? AND online=1');
            $characters->execute([$id]);
            $soap=new SoapService();
            foreach($characters->fetchAll(\PDO::FETCH_COLUMN) as $name){
                if(preg_match("~^[A-Za-z][A-Za-z'-]{1,11}$~", (string)$name)) {
                    try{$soap->execute('.kick '.(string)$name.' "'.str_replace('"','',mb_substr($reason,0,100)).'"');}
                    catch(Throwable $kickError){error_log('[admin:account-kick] '.$kickError->getMessage());}
                }
            }
        } catch(Throwable $kickError){error_log('[admin:account-kick-query] '.$kickError->getMessage());}
    }
    private function userUnban(int $id): void
    {
        if($id<=0)throw new \RuntimeException('ID no válido.');
        $pdo=Database::connection('auth');
        if(!$pdo->query("SHOW TABLES LIKE 'account_banned'")->fetchColumn()) throw new \RuntimeException('No existe account_banned en la base de autenticación.');
        $s=$pdo->prepare('UPDATE account_banned SET active=0 WHERE id=?');$s->execute([$id]);
    }

    /**
     * Mutes every character on an account through the emulator's native command.
     * AzerothCore accepts the duration in seconds; TrinityCore LK accepts minutes.
     * A large positive duration represents a permanent mute without changing the
     * emulator schema or bypassing its live-session handling.
     */
    private function userMute(int $id, string $reason, int $duration): void
    {
        if ($id <= 0 || $id === (int) Auth::id()) {
            throw new \RuntimeException('No puedes silenciar esa cuenta.');
        }

        $auth = Database::connection('auth');
        $accountCheck = $auth->prepare('SELECT id FROM account WHERE id = ? LIMIT 1');
        $accountCheck->execute([$id]);
        if (!$accountCheck->fetchColumn()) {
            throw new \RuntimeException('La cuenta seleccionada no existe.');
        }

        $characterDb = Database::connection('characters');
        $characterStmt = $characterDb->prepare(
            'SELECT name FROM characters WHERE account = ? ORDER BY online DESC, guid ASC LIMIT 1'
        );
        $characterStmt->execute([$id]);
        $characterName = (string) $characterStmt->fetchColumn();
        if ($characterName === "" || !preg_match("/^[A-Za-z][A-Za-z\'-]{1,11}$/", $characterName)) {
            throw new \RuntimeException('La cuenta no tiene un personaje válido para aplicar el mute.');
        }

        $reason = trim(preg_replace('/[\\r\\n\\x00"\\\\]+/u', ' ', $reason) ?? '');
        $reason = $reason !== '' ? mb_substr($reason, 0, 200) : 'Silenciado por administrador';

        if ($duration === 0) {
            // Fits signed 32-bit command parsers on both supported WotLK cores.
            $coreDuration = 2147483647;
        } else {
            $seconds = max(60, min(315360000, $duration));
            $coreDuration = \Yaniel\Core\GameCoreSchema::name() === 'trinitycore'
                ? max(1, (int) ceil($seconds / 60))
                : $seconds;
        }

        (new SoapService())->execute('.mute ' . $characterName . ' ' . $coreDuration . ' "' . $reason . '"');
    }

    private function userUnmute(int $id): void
    {
        if ($id <= 0) {
            throw new \RuntimeException('ID de cuenta no válido.');
        }

        $characterStmt = Database::connection('characters')->prepare(
            'SELECT name FROM characters WHERE account = ? ORDER BY online DESC, guid ASC LIMIT 1'
        );
        $characterStmt->execute([$id]);
        $characterName = (string) $characterStmt->fetchColumn();
        if ($characterName === "" || !preg_match("/^[A-Za-z][A-Za-z\'-]{1,11}$/", $characterName)) {
            throw new \RuntimeException('La cuenta no tiene un personaje válido para retirar el mute.');
        }

        (new SoapService())->execute('.unmute ' . $characterName);
    }

    private function characterBan(int $guid,string $reason,int $duration): void
    {
        if($guid<=0) throw new \RuntimeException('Selecciona un personaje válido.');
        $pdo=Database::connection('characters');
        if(!$pdo->query("SHOW TABLES LIKE 'character_banned'")->fetchColumn()) throw new \RuntimeException('No existe character_banned en la base de personajes. No se ha aplicado ninguna sanción.');
        $check=$pdo->prepare('SELECT guid FROM characters WHERE guid=? LIMIT 1');$check->execute([$guid]);
        if(!$check->fetchColumn()) throw new \RuntimeException('El personaje no existe.');
        $seconds=$duration===0?0:max(60,min(315360000,$duration));
        $characterStmt=$pdo->prepare('SELECT name,online FROM characters WHERE guid=? LIMIT 1');$characterStmt->execute([$guid]);$character=$characterStmt->fetch();
        if(!$character) throw new \RuntimeException('El personaje no existe.');
        $pdo->beginTransaction();
        try {
            $max=$pdo->prepare('SELECT COALESCE(MAX(bandate),0) FROM character_banned WHERE guid=?');$max->execute([$guid]);
            $bandate=max(time(),(int)$max->fetchColumn()+1);
            // AzerothCore represents a permanent character ban as unbandate = bandate.
            $unbandate=$seconds===0?$bandate:min(2147483647,$bandate+$seconds);
            $clear=$pdo->prepare('UPDATE character_banned SET active=0 WHERE guid=? AND active=1');$clear->execute([$guid]);
            $insert=$pdo->prepare('INSERT INTO character_banned (guid,bandate,unbandate,bannedby,banreason,active) VALUES (?,?,?,?,?,1)');
            $insert->execute([$guid,$bandate,$unbandate,Auth::username()??'GM',mb_substr($reason!==''?$reason:'Baneado por administrador',0,250)]);
            $pdo->commit();
        } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
        // A DB ban is checked on login. Expel the player immediately when still online.
        if((int)$character['online']===1) {
            try { $kickReason=trim(preg_replace('/[\\r\\n\\x00"]+/u',' ', $reason!==''?$reason:'Baneado por administrador')??''); (new SoapService())->execute('.kick '.(string)$character['name'].' "'.mb_substr($kickReason,0,100).'"'); }
            catch(Throwable $kickError) { error_log('[admin:character-kick] '.$kickError->getMessage()); }
        }
    }

    private function characterUnban(int $guid): void
    {
        if($guid<=0) throw new \RuntimeException('Identificador de personaje no válido.');
        $pdo=Database::connection('characters');
        if(!$pdo->query("SHOW TABLES LIKE 'character_banned'")->fetchColumn()) throw new \RuntimeException('No existe character_banned en la base de personajes.');
        $s=$pdo->prepare('UPDATE character_banned SET active=0 WHERE guid=? AND active=1');$s->execute([$guid]);
        if($s->rowCount()===0) throw new \RuntimeException('El personaje no tenía una sanción activa.');
    }
    private function userSocialRank(int $id, string $rank): void
    {
        // Guard::admin() at the action entry requires the administrator GM level 4.
        if ($id <= 0) {
            throw new \RuntimeException('Cuenta no válida.');
        }
        \Yaniel\Services\SocialRank::assign($id, $rank);
    }

    private function userGm(int $id,int $level): void
    {
        if($id<=0||$id===(int)Auth::id()||$level<0||$level>3)throw new \RuntimeException('Rango GM no válido.');
        $pdo=Database::connection('auth');
        $columns=\Yaniel\Core\GameCoreSchema::accountAccessColumns($pdo);
        $q=chr(96);
        $accountColumn=$q.$columns['account'].$q;
        $levelColumn=$q.$columns['level'].$q;
        $pdo->beginTransaction();
        try {
            // Manage only the global (-1) grant. Realm-specific permissions
            // for this account are preserved instead of being deleted.
            if($columns['realm']!==null) {
                $realmColumn=$q.$columns['realm'].$q;
                $s=$pdo->prepare("DELETE FROM account_access WHERE {$accountColumn}=? AND {$realmColumn}=-1");
            } else {
                $s=$pdo->prepare("DELETE FROM account_access WHERE {$accountColumn}=?");
            }
            $s->execute([$id]);
            if($level>0) {
                if($columns['realm']!==null) {
                    $s=$pdo->prepare("INSERT INTO account_access ({$accountColumn},{$levelColumn},{$realmColumn}) VALUES (?,?,-1)");
                } else {
                    $s=$pdo->prepare("INSERT INTO account_access ({$accountColumn},{$levelColumn}) VALUES (?,?)");
                }
                $s->execute([$id,$level]);
            }
            $pdo->commit();
        } catch(Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
    private function saveRouletteSettings(): void
    {
        $cost = (int) ($_POST['costo'] ?? 0);
        $rows = is_array($_POST['p'] ?? null) ? array_slice($_POST['p'], 0, 50) : [];
        $prizes = [];
        $invalidNames = [];
        $hasWeightedNonLevelPrize = false;
        $limits = ['nada' => 0, 'oro' => 200000, 'item' => 16777215, 'nivel' => 80];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['nombre'] ?? ''));
            if ($name === '') {
                continue;
            }

            $type = (string) ($row['tipo'] ?? 'nada');
            $value = (int) ($row['valor'] ?? 0);
            $count = (int) ($row['cant'] ?? 1);
            $weight = (int) ($row['peso'] ?? 0);
            $maximum = $limits[$type] ?? null;

            if ($maximum === null || $weight < 0 || $weight > 1000000
                || ($type !== 'nada' && ($value < 1 || $value > $maximum))
                || ($type === 'item' && ($count < 1 || $count > 1000))) {
                $invalidNames[] = $name;
                continue;
            }

            if ($type !== 'nivel' && $weight > 0) {
                $hasWeightedNonLevelPrize = true;
            }

            $shortName = function_exists('mb_substr')
                ? mb_substr($name, 0, 60, 'UTF-8')
                : substr($name, 0, 60);
            $prizes[] = [
                'nombre' => $shortName,
                'tipo' => $type,
                'valor' => $type === 'nada' ? 0 : $value,
                'cant' => max(1, $count),
                'peso' => $weight,
            ];
        }

        $totalWeight = array_sum(array_column($prizes, 'peso'));
        if ($cost < 1 || $cost > 200000 || $invalidNames !== [] || !$hasWeightedNonLevelPrize
            || $totalWeight < 1 || $totalWeight > 10000000) {
            $message = $invalidNames !== []
                ? 'Revisa estos premios: ' . implode(', ', $invalidNames)
                : 'Indica un precio válido y al menos un premio que no sea de nivel con peso mayor que 0.';
            throw new \RuntimeException($message);
        }

        $json = json_encode([
            'activa' => isset($_POST['activa']),
            'costo' => $cost,
            'premios' => $prizes,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (!is_string($json)) {
            throw new \RuntimeException('No se pudo preparar la configuración de la ruleta.');
        }

        $directory = YANIEL_ROOT . '/storage';
        if (!is_dir($directory) && !@mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new \RuntimeException('No se pudo crear la carpeta de almacenamiento de la ruleta.');
        }
        $temporary = $directory . '/ruleta.json.tmp';
        $target = $directory . '/ruleta.json';
        $written = is_writable($directory) && file_put_contents($temporary, $json, LOCK_EX) !== false;
        $saved = $written && @rename($temporary, $target);
        if (!$saved) {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
            throw new \RuntimeException('No se pudo guardar la ruleta. Revisa los permisos de storage/.');
        }
    }

    private function raffleCreate(): void
    {
        $entry=(int)($_POST['item_entry']??0);$name=trim((string)($_POST['item_name']??''));$price=(int)($_POST['ticket_price']??0);$seconds=max(0,(int)($_POST['duration_seconds']??0));
        if($entry<=0||$name===''||$price<=0||$seconds<=0||$seconds>31536000)throw new \RuntimeException('Datos de rifa no válidos.');
        $w=Database::connection('world')->prepare('SELECT entry FROM item_template WHERE entry=?');$w->execute([$entry]);if(!$w->fetchColumn())throw new \RuntimeException('El objeto no existe en el mundo.');
        $end=date('Y-m-d H:i:s',time()+$seconds);$s=Database::connection('shop')->prepare("INSERT INTO web_rifas (item_entry,item_nombre,item_nombre_en,precio_boleto,fecha_fin,estado) VALUES (?,?,NULL,?,?,'activa')");$s->execute([$entry,$name,$price,$end]);
    }
    private function raffleToggle(int $id): void { if($id<=0)throw new \RuntimeException('ID no válido.');$s=Database::connection('shop')->prepare("UPDATE web_rifas SET estado=IF(estado='activa','pausada','activa') WHERE id=? AND estado IN ('activa','pausada')");$s->execute([$id]); }
    private function raffleDelete(int $id): void
    {
        if ($id <= 0) throw new \RuntimeException('ID no válido.');
        $pdo = Database::connection('shop');
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM web_rifas WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetchColumn()) throw new \RuntimeException('La rifa no existe.');
            $tickets = $pdo->prepare('SELECT COALESCE(SUM(cantidad),0) FROM web_rifas_boletos WHERE rifa_id = ?');
            $tickets->execute([$id]);
            if ((int) $tickets->fetchColumn() > 0) {
                throw new \RuntimeException('No se puede borrar una rifa que tiene boletos comprados. Finalízala o gestiona primero los reembolsos.');
            }
            $delete = $pdo->prepare('DELETE FROM web_rifas WHERE id = ?');
            $delete->execute([$id]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
    private function raffleFinish(int $id): void
    {
        $result = (new YanielServicesRaffleService())->finalize($id);
        if ($result === null) {
            throw new RuntimeException('La rifa ya está finalizada o no existe.');
        }
    }

    private function rafflePrizeConfirm(int $id): void
    {
        if ($id <= 0) throw new \RuntimeException('ID no válido.');
        $pdo = Database::connection('shop');
        $stmt = $pdo->prepare("UPDATE web_rifas SET premio_estado='completado',premio_actualizado_en=NOW() WHERE id=? AND estado='finalizada' AND premio_estado='pendiente' AND ganador_guid IS NOT NULL");
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) throw new \RuntimeException('No se encontró un premio pendiente de confirmación.');
    }

    private function canManageServerAnnouncements(): bool
    {
        if (!Auth::check() || !Auth::isAdmin()) {
            return false;
        }

        $allowedUsername = strtoupper(trim((string) Env::get('GLOBAL_ANNOUNCE_USERNAME', 'YANIEL')));
        return $allowedUsername !== ''
            && strtoupper(trim((string) Auth::username())) === $allowedUsername;
    }

    private function assertCanManageServerAnnouncements(): void
    {
        if (!$this->canManageServerAnnouncements()) {
            throw new \RuntimeException('Esta herramienta está reservada a la cuenta autorizada de Yaniel.');
        }
    }

    private function scheduleServerAnnouncements(): string
    {
        $this->assertCanManageServerAnnouncements();
        $count = (new \Yaniel\Services\ServerAnnouncementScheduleService())->schedule(
            (string) ($_POST['announcement_messages'] ?? ''),
            (int) ($_POST['interval_seconds'] ?? 5),
            (int) Auth::id()
        );
        return $count . ' anuncio(s) añadido(s) a la secuencia del servidor.';
    }

    private function cancelServerAnnouncementBatch(string $batchId): string
    {
        $this->assertCanManageServerAnnouncements();
        $count = (new \Yaniel\Services\ServerAnnouncementScheduleService())->cancelBatch($batchId);
        return $count . ' anuncio(s) pendiente(s) cancelado(s).';
    }


    private function deleteServerAnnouncement(int $announcementId): string
    {
        $this->assertCanManageServerAnnouncements();
        (new \Yaniel\Services\ServerAnnouncementScheduleService())->deleteAnnouncement($announcementId);
        return 'Anuncio eliminado del historial.';
    }

}

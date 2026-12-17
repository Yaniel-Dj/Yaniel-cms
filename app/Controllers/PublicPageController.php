<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Throwable;
use Yaniel\Core\{Auth,Flash,Guard,Translator,View,Database};
use Yaniel\Models\{CharacterRepository,ContentRepository,GuideRepository};
use Yaniel\Core\Env;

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
        $guides=[];
        try { $guides=(new GuideRepository())->all(Translator::lang()); }
        catch(Throwable $e) { error_log('[guides] '.$e->getMessage()); }
        View::render('guides/index',['pageTitle'=>'Guías de profesiones','guides'=>$guides]);
    }

    public function factions(): void
    {
        $stats=['alliance_total'=>0,'horde_total'=>0,'alliance_online'=>0,'horde_online'=>0];
        try { $stats=(new CharacterRepository())->factionCounts(); }
        catch(Throwable $e) { error_log('[factions] '.$e->getMessage()); }
        View::render('ranking/factions',['pageTitle'=>'Facciones','stats'=>$stats]);
    }

    public function ranking(): void
    {
        // Migración completa de la página ranking.php original a MVC.
        // La definición de pestañas conserva los cuatro rankings, sus iconos,
        // columnas de orden y formatos; la consulta SQL vive en el repositorio.
        $lang = Translator::lang();
        $isEnglish = $lang === 'en';

        $rankings = [
            'nivel' => [
                'title' => $isEnglish ? 'Level' : 'Nivel',
                'icon' => '★',
                'metric' => 'level',
                'valueField' => 'level',
                'format' => fn($value): string => (string) (int) $value,
            ],
            'oro' => [
                'title' => $isEnglish ? 'Gold' : 'Oro',
                'icon' => '◈',
                'metric' => 'gold',
                'valueField' => 'money',
                'format' => fn($value): string => number_format(intdiv(max(0, (int) $value), 10000)) . ' ' . ($isEnglish ? 'gold' : 'oro'),
            ],
            'tiempo' => [
                'title' => $isEnglish ? 'Played time' : 'Tiempo jugado',
                'icon' => '◷',
                'metric' => 'time',
                'valueField' => 'totaltime',
                'format' => fn($value): string => (string) intdiv(max(0, (int) $value), 3600) . ' h',
            ],
            'pvp' => [
                'title' => $isEnglish ? 'PvP kills' : 'Bajas JcJ',
                'icon' => '⚔',
                'metric' => 'pvp',
                'valueField' => 'totalKills',
                'format' => fn($value): string => number_format(max(0, (int) $value)),
            ],
        ];

        // El parámetro tipo solo puede seleccionar una de las cuatro definiciones.
        $metric = (string) ($_GET['tipo'] ?? 'nivel');
        if (!isset($rankings[$metric])) {
            $metric = 'nivel';
        }
        $rankingConfig = $rankings[$metric];

        $labels = $isEnglish
            ? [
                'eyebrow' => 'HEROES OF AZEROTH',
                'title' => 'Ranking',
                'subtitle' => 'The top 50 characters in the realm.',
                'position' => '#', 'character' => 'Character', 'level' => 'Level',
                'race' => 'Race', 'class' => 'Class',
                'empty' => 'There are no characters in this ranking yet.',
                'db_error' => 'The ranking could not be loaded. Please try again later.',
                'online' => 'Online', 'offline' => 'Offline',
                'race_names' => [1=>'Human',2=>'Orc',3=>'Dwarf',4=>'Night Elf',5=>'Undead',6=>'Tauren',7=>'Gnome',8=>'Troll',10=>'Blood Elf',11=>'Draenei'],
                'class_names' => [1=>'Warrior',2=>'Paladin',3=>'Hunter',4=>'Rogue',5=>'Priest',6=>'Death Knight',7=>'Shaman',8=>'Mage',9=>'Warlock',11=>'Druid'],
            ]
            : [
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

    public function sanctions(): void
    {
        $rows=[];
        $page=max(1,(int)($_GET['pagina']??1));
        $perPage=20;
        try {
            $auth=Database::connection('auth');
            if ($auth->query("SHOW TABLES LIKE 'account_banned'")->fetchColumn()) {
                $s=$auth->query("SELECT a.username,ab.bandate,ab.unbandate,ab.bannedby,ab.banreason,'Cuenta' AS tipo FROM account_banned ab LEFT JOIN account a ON a.id=ab.id WHERE ab.active=1 AND (ab.unbandate=0 OR ab.unbandate=ab.bandate OR ab.unbandate>UNIX_TIMESTAMP()) ORDER BY ab.bandate DESC LIMIT 500");
                foreach($s->fetchAll() as $row) { $row['personaje']=''; $rows[]=$row; }
            }
        } catch(Throwable $e) { error_log('[sanctions:accounts] '.$e->getMessage()); }
        try {
            $chars=Database::connection('characters');
            if ($chars->query("SHOW TABLES LIKE 'character_banned'")->fetchColumn()) {
                $s=$chars->query("SELECT c.name AS username,cb.bandate,cb.unbandate,cb.bannedby,cb.banreason,'Personaje' AS tipo,c.name AS personaje FROM character_banned cb LEFT JOIN characters c ON c.guid=cb.guid WHERE cb.active=1 AND (cb.unbandate=0 OR cb.unbandate=cb.bandate OR cb.unbandate>UNIX_TIMESTAMP()) ORDER BY cb.bandate DESC LIMIT 500");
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

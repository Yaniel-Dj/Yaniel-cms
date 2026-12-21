<?php
declare(strict_types=1);

namespace Yaniel\Support;

/** Presentation-only mappings and formatting for the original WotLK armory. */
final class ArmoryPresenter
{
    private const RACE_MODELS = [
        1=>'Human',2=>'Orc',3=>'Dwarf',4=>'NightElf',5=>'Undead',
        6=>'Tauren',7=>'Gnome',8=>'Troll',10=>'BloodElf',11=>'Draenei',
    ];

    private const CLASS_NAMES = [
        1=>'Guerrero',2=>'Paladín',3=>'Cazador',4=>'Pícaro',5=>'Sacerdote',
        6=>'Caballero de la Muerte',7=>'Chamán',8=>'Mago',9=>'Brujo',11=>'Druida',
    ];

    private const CLASS_COLORS = [
        1=>'#C79C6E',2=>'#F58CBA',3=>'#ABD473',4=>'#FFF569',5=>'#FFFFFF',
        6=>'#C41F3B',7=>'#0070DE',8=>'#69CCF0',9=>'#9482C9',11=>'#FF7D0A',
    ];

    private const SLOT_NAMES = [
        0=>'Cabeza',1=>'Cuello',2=>'Hombros',3=>'Camisa',4=>'Pecho',5=>'Cintura',
        6=>'Piernas',7=>'Pies',8=>'Muñecas',9=>'Manos',10=>'Anillo',11=>'Anillo',
        12=>'Abalorio',13=>'Abalorio',14=>'Espalda',15=>'Mano derecha',
        16=>'Mano izquierda',17=>'A distancia',18=>'Tabardo',
    ];

    private const QUALITY_CLASSES = [
        0=>'q-pobre',1=>'q-comun',2=>'q-bueno',3=>'q-raro',4=>'q-epico',
        5=>'q-legendario',6=>'q-artefacto',7=>'q-reliquia',
    ];

    private const QUALITY_COLORS = [
        0=>'#9d9d9d',1=>'#ffffff',2=>'#1eff00',3=>'#0070dd',
        4=>'#a335ee',5=>'#ff8000',6=>'#e6cc80',7=>'#00ccff',
    ];

    public static function className(int $class): string
    {
        return self::CLASS_NAMES[$class] ?? 'Clase desconocida';
    }

    public static function classColor(int $class): string
    {
        return self::CLASS_COLORS[$class] ?? '#ffffff';
    }

    public static function classColors(): array
    {
        return self::CLASS_COLORS;
    }

    public static function isHorde(int $race): bool
    {
        return in_array($race, [2,5,6,8,10], true);
    }

    public static function modelPath(int $race, int $gender): string
    {
        $raceName = self::RACE_MODELS[$race] ?? 'Human';
        $genderName = $gender === 1 ? 'Female' : 'Male';
        return '/Img/armeria/3dmodels/character/' . $raceName . '/' . $genderName . '/' . strtolower($raceName) . '.gltf';
    }

    /** Keep the original armeria.php time display, including hours/minutes/seconds. */
    public static function formatPlayTime(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($days > 0) return $days . 'd ' . $hours . 'h';
        if ($hours > 0) return $hours . 'h ' . $minutes . 'm';
        if ($minutes > 0) return $minutes . 'm';
        return $seconds . 's';
    }

    public static function reputationRank(int $standing): array
    {
        $progress = self::reputationProgress($standing);
        return [$progress['rank'], $progress['color']];
    }

    /**
     * Sort unfinished reputations by percentage toward their next rank.
     * Completed Exalted reputations are kept at the end of the list.
     */
    public static function sortReputationsByProgress(array $reputations): array
    {
        usort($reputations, static function (array $left, array $right): int {
            $leftProgress = self::reputationProgress((int) ($left['standing'] ?? 0));
            $rightProgress = self::reputationProgress((int) ($right['standing'] ?? 0));

            $leftComplete = $leftProgress['next'] === null;
            $rightComplete = $rightProgress['next'] === null;
            if ($leftComplete !== $rightComplete) {
                return $leftComplete ? 1 : -1;
            }

            $progressOrder = $rightProgress['percent'] <=> $leftProgress['percent'];
            if ($progressOrder !== 0) {
                return $progressOrder;
            }

            $standingOrder = (int) ($right['standing'] ?? 0) <=> (int) ($left['standing'] ?? 0);
            if ($standingOrder !== 0) {
                return $standingOrder;
            }

            return strcasecmp(
                (string) ($left['faction_name'] ?? ''),
                (string) ($right['faction_name'] ?? '')
            );
        });

        return $reputations;
    }

    /**
     * Mark a faction as close to Exalted from 75% through Revered onward.
     */
    public static function isCloseToExalted(int $standing): bool
    {
        $progress = self::reputationProgress($standing);

        return $progress['next'] === 'Exaltado'
            && $progress['required'] > 0
            && ($progress['current'] * 4) >= ($progress['required'] * 3);
    }

    /**
     * Progress inside the current WotLK reputation bracket, not across the
     * entire Hated-to-Exalted scale.
     */
    public static function reputationProgress(int $standing): array
    {
        $standing = max(-42000, min(42999, $standing));
        $brackets = [
            ['rank'=>'Odiado','color'=>'#ff0000','start'=>-42000,'end'=>-6000,'next'=>'Hostil'],
            ['rank'=>'Hostil','color'=>'#ff4400','start'=>-6000,'end'=>-3000,'next'=>'Inamistoso'],
            ['rank'=>'Inamistoso','color'=>'#ff8800','start'=>-3000,'end'=>0,'next'=>'Neutral'],
            ['rank'=>'Neutral','color'=>'#ffff00','start'=>0,'end'=>3000,'next'=>'Amistoso'],
            ['rank'=>'Amistoso','color'=>'#88ff00','start'=>3000,'end'=>9000,'next'=>'Honorable'],
            ['rank'=>'Honorable','color'=>'#00ff88','start'=>9000,'end'=>21000,'next'=>'Reverenciado'],
            ['rank'=>'Reverenciado','color'=>'#00ccff','start'=>21000,'end'=>42000,'next'=>'Exaltado'],
            ['rank'=>'Exaltado','color'=>'#00ff00','start'=>42000,'end'=>42000,'next'=>null],
        ];

        foreach ($brackets as $bracket) {
            if ($standing < $bracket['start'] || ($bracket['end'] > $bracket['start'] && $standing >= $bracket['end'])) {
                continue;
            }

            $required = $bracket['end'] - $bracket['start'];
            $current = $required > 0 ? $standing - $bracket['start'] : 0;
            return [
                'rank' => $bracket['rank'],
                'color' => $bracket['color'],
                'current' => $current,
                'required' => $required,
                'percent' => $required > 0 ? round(($current / $required) * 100, 1) : 100.0,
                'next' => $bracket['next'],
                'remaining' => $bracket['next'] !== null ? max(0, $bracket['end'] - $standing) : 0,
            ];
        }

        // The standing is clamped above, so this is only a defensive fallback.
        return ['rank'=>'Exaltado','color'=>'#00ff00','current'=>0,'required'=>0,'percent'=>100.0,'next'=>null,'remaining'=>0];
    }

    public static function qualityClass(int $quality): string
    {
        return self::QUALITY_CLASSES[$quality] ?? '';
    }

    public static function qualityColor(int $quality): string
    {
        return self::QUALITY_COLORS[$quality] ?? '#ffffff';
    }

    public static function slotName(int $slot): string
    {
        return self::SLOT_NAMES[$slot] ?? 'Ranura';
    }

    public static function slotGroups(): array
    {
        return [
            'left' => [0,1,2,14,4,3,18,8],
            'right' => [9,5,6,7,10,11,12,13],
            'bottom' => [15,16,17],
        ];
    }

    public static function statName(int $type): ?string
    {
        return [3=>'Agilidad',4=>'Fuerza',5=>'Intelecto',6=>'Espíritu',7=>'Aguante'][$type] ?? null;
    }
}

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
        if ($standing >= 42000) return ['Exaltado','#00ff00'];
        if ($standing >= 21000) return ['Reverenciado','#00ccff'];
        if ($standing >= 9000) return ['Honorable','#00ff88'];
        if ($standing >= 3000) return ['Amistoso','#88ff00'];
        if ($standing >= 0) return ['Neutral','#ffff00'];
        if ($standing >= -3000) return ['Inamistoso','#ff8800'];
        if ($standing >= -6000) return ['Hostil','#ff4400'];
        return ['Odiado','#ff0000'];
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

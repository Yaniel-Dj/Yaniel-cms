<?php
declare(strict_types=1);

namespace Yaniel\\Controllers;

use Yaniel\\Core\\View;

final class ZonesByLevelController
{
    public function index(): void
    {
        $zones = [
            ['zona' => "Bosque de Elwynn", 'alianza' => "1–10", 'horda' => "—"],
            ['zona' => "Bosque Canción Eterna", 'alianza' => "—", 'horda' => "1–10"],
            ['zona' => "Isla Bruma Azur", 'alianza' => "1–10", 'horda' => "—"],
            ['zona' => "Mulgore", 'alianza' => "—", 'horda' => "1–10"],
            ['zona' => "Dun Morogh", 'alianza' => "1–11", 'horda' => "—"],
            ['zona' => "Claros de Tirisfal", 'alianza' => "—", 'horda' => "1–11"],
            ['zona' => "Durotar", 'alianza' => "—", 'horda' => "1–11"],
            ['zona' => "Teldrassil", 'alianza' => "1–11", 'horda' => "—"],
            ['zona' => "Páramos de Poniente", 'alianza' => "10–18", 'horda' => "—"],
            ['zona' => "Los Baldíos", 'alianza' => "—", 'horda' => "10–19"],
            ['zona' => "Tierras Fantasma", 'alianza' => "—", 'horda' => "10–20"],
            ['zona' => "Isla Bruma de Sangre", 'alianza' => "10–20", 'horda' => "—"],
            ['zona' => "Loch Modan", 'alianza' => "11–18", 'horda' => "—"],
            ['zona' => "Bosque de Argénteos", 'alianza' => "—", 'horda' => "11–19"],
            ['zona' => "Costa Oscura", 'alianza' => "11–19", 'horda' => "—"],
            ['zona' => "Montañas Crestagrana", 'alianza' => "18–22", 'horda' => "—"],
            ['zona' => "Sierra Espolón", 'alianza' => "—", 'horda' => "19–23"],
            ['zona' => "Vallefresno", 'alianza' => "19–29", 'horda' => "22–26"],
            ['zona' => "Bosque del Ocaso", 'alianza' => "22–28", 'horda' => "—"],
            ['zona' => "Laderas de Trabalomas", 'alianza' => "30–34", 'horda' => "25–30"],
            ['zona' => "Los Humedales", 'alianza' => "27–31", 'horda' => "—"],
            ['zona' => "Las Mil Agujas", 'alianza' => "30–35", 'horda' => "28–33"],
            ['zona' => "Desolace", 'alianza' => "33–38", 'horda' => "32–36"],
            ['zona' => "Vega de Tuercespina", 'alianza' => "34–45", 'horda' => "34–45"],
            ['zona' => "Tierras Altas de Arathi", 'alianza' => "37–40", 'horda' => "36–40"],
            ['zona' => "Marjal Revolcafango", 'alianza' => "38–41", 'horda' => "37–41"],
            ['zona' => "Tierras Inhóspitas", 'alianza' => "40–43", 'horda' => "40–43"],
            ['zona' => "Pantano de las Penas", 'alianza' => "—", 'horda' => "41–44"],
            ['zona' => "Tanaris", 'alianza' => "44–47", 'horda' => "44–47"],
            ['zona' => "Feralas", 'alianza' => "45–48", 'horda' => "45–48"],
            ['zona' => "Tierras del Interior", 'alianza' => "46–50", 'horda' => "47–50"],
            ['zona' => "La Garganta de Fuego", 'alianza' => "48–51", 'horda' => "48–51"],
            ['zona' => "Cráter de Un'Goro", 'alianza' => "50–54", 'horda' => "50–54"],
            ['zona' => "Azshara", 'alianza' => "52–55", 'horda' => "52–55"],
            ['zona' => "Frondavil", 'alianza' => "52–55", 'horda' => "52–55"],
            ['zona' => "Las Estepas Ardientes", 'alianza' => "53–56", 'horda' => "53–56"],
            ['zona' => "Tierras de la Peste del Oeste", 'alianza' => "54–57", 'horda' => "54–57"],
            ['zona' => "Tierras de la Peste: El Enclave Escarlata", 'alianza' => "55–58", 'horda' => "55–58"],
            ['zona' => "Cuna del Invierno", 'alianza' => "55–58", 'horda' => "55–58"],
            ['zona' => "Península del Fuego Infernal", 'alianza' => "58–62", 'horda' => "58–62"],
            ['zona' => "Marisma de Zangar", 'alianza' => "62–64", 'horda' => "62–64"],
            ['zona' => "Bosque de Terokkar", 'alianza' => "64–65", 'horda' => "64–65"],
            ['zona' => "Nagrand", 'alianza' => "65–67", 'horda' => "65–67"],
            ['zona' => "Tundra Boreal", 'alianza' => "68–72", 'horda' => "68–72"],
            ['zona' => "Fiordo Aquilonal", 'alianza' => "68–72", 'horda' => "68–72"],
            ['zona' => "Cementerio de Dragones", 'alianza' => "71–74", 'horda' => "71–74"],
            ['zona' => "Colinas Pardas", 'alianza' => "73–74", 'horda' => "73–74"],
            ['zona' => "Zul'Drak", 'alianza' => "74–77", 'horda' => "74–77"],
            ['zona' => "Cuenca de Sholazar", 'alianza' => "76–78", 'horda' => "76–78"],
            ['zona' => "Las Cumbres Tormentosas", 'alianza' => "77–80", 'horda' => "77–80"],
            ['zona' => "Corona de Hielo", 'alianza' => "78–80", 'horda' => "78–80"]
        ];

        View::render('guides/zones-by-level', [
            'pageTitle' => 'Zonas por nivel',
            'pageStylesheets' => ['/assets/css/zones-by-level.css'],
            'pageScripts' => ['/assets/js/zones-by-level.js'],
            'zones' => $zones,
        ]);
    }
}

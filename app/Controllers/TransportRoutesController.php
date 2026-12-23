<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Yaniel\Core\View;

final class TransportRoutesController
{
    public function index(): void
    {
        $routes = [
            ['tipo' => "Barco", 'ruta' => "Aldea Rut'theran – Auberdine", 'faccion' => "Alianza"],
            ['tipo' => "Barco", 'ruta' => "Amarre de Valaar, Isla Bruma Azur – Auberdine", 'faccion' => "Alianza"],
            ['tipo' => "Zepelín", 'ruta' => "Campamento Grom'gol – Entrañas (torre de zepelines)", 'faccion' => "Horda"],
            ['tipo' => "Zepelín", 'ruta' => "Campamento Grom'gol – Orgrimmar (torre de zepelines)", 'faccion' => "Horda"],
            ['tipo' => "Barco", 'ruta' => "Costa Olvidada – Fortaleza Plumaluna", 'faccion' => "Alianza"],
            ['tipo' => "Portal", 'ruta' => "El Portal Oscuro", 'faccion' => "Neutral"],
            ['tipo' => "Zepelín", 'ruta' => "Entrañas (torre de zepelines) – Campo Venganza", 'faccion' => "Horda"],
            ['tipo' => "Portal", 'ruta' => "Orbe de translocación", 'faccion' => "Horda"],
            ['tipo' => "Zepelín", 'ruta' => "Orgrimmar (torre de zepelines) – Bastión Grito de Guerra", 'faccion' => "Horda"],
            ['tipo' => "Zepelín", 'ruta' => "Orgrimmar (torre de zepelines) – Cima del Trueno (torre de zepelines)", 'faccion' => "Horda"],
            ['tipo' => "Zepelín", 'ruta' => "Orgrimmar (torre de zepelines) – Entrañas (torre de zepelines)", 'faccion' => "Horda"],
            ['tipo' => "Portal", 'ruta' => "Portal a Cima del Trueno", 'faccion' => "Horda"],
            ['tipo' => "Portal", 'ruta' => "Portal a Darnassus", 'faccion' => "Alianza"],
            ['tipo' => "Portal", 'ruta' => "Portal a Entrañas", 'faccion' => "Horda"],
            ['tipo' => "Portal", 'ruta' => "Portal a Exodar", 'faccion' => "Alianza"],
            ['tipo' => "Portal", 'ruta' => "Portal a Forjaz", 'faccion' => "Alianza"],
            ['tipo' => "Portal", 'ruta' => "Portal a Isla de Quel'Danas", 'faccion' => "Neutral"],
            ['tipo' => "Portal", 'ruta' => "Portal a Lunargenta", 'faccion' => "Horda"],
            ['tipo' => "Portal", 'ruta' => "Portal a Orgrimmar", 'faccion' => "Horda"],
            ['tipo' => "Portal", 'ruta' => "Portal a Ventormenta", 'faccion' => "Alianza"],
            ['tipo' => "Portal", 'ruta' => "Portal de Teldrassil", 'faccion' => "Alianza"],
            ['tipo' => "Barco", 'ruta' => "Puerto de Menethil – Isla Theramore", 'faccion' => "Alianza"],
            ['tipo' => "Barco", 'ruta' => "Puerto de Menethil – Valgarde", 'faccion' => "Alianza"],
            ['tipo' => "Barco", 'ruta' => "Puerto de Ventormenta – Auberdine", 'faccion' => "Alianza"],
            ['tipo' => "Barco", 'ruta' => "Puerto de Ventormenta – Fortaleza Denuedo", 'faccion' => "Alianza"],
            ['tipo' => "Barco", 'ruta' => "Puerto Moa'ki – Komawa", 'faccion' => "Neutral"],
            ['tipo' => "Tranvía", 'ruta' => "Tranvía Subterráneo", 'faccion' => "Alianza"],
            ['tipo' => "Barco", 'ruta' => "Trinquete – Bahía del Botín", 'faccion' => "Neutral"],
            ['tipo' => "Barco", 'ruta' => "Unu'pe – Puerto Moa'ki", 'faccion' => "Neutral"]
        ];

        View::render('guides/transport-routes', [
            'pageTitle' => 'Barcos, zepelines y portales',
            'pageStylesheets' => ['/assets/css/transport-routes.css'],
            'pageScripts' => ['/assets/js/transport-routes.js'],
            'routes' => $routes,
        ]);
    }
}

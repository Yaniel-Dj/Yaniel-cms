<?php
declare(strict_types=1);

namespace Yaniel\\Controllers;

use Yaniel\\Core\\View;

final class XpCalculatorController
{
    public function index(): void
    {
        View::render('guides/xp-calculator', [
            'pageTitle' => 'Calculador de XP',
            'pageStylesheets' => ['/assets/css/xp-calculator.css'],
            'pageScripts' => ['/assets/js/xp-calculator.js'],
        ]);
    }
}

<?php
declare(strict_types=1);
namespace Yaniel\Controllers;
use Yaniel\Core\View;
final class TalentCalculatorController
{
    public function index(): void
    {
        View::render('talents/index', [
            'pageTitle' => 'Calculador de talentos WotLK 3.3.5a',
            'pageStylesheets' => ['/assets/css/talent-calculator.css'],
            'pageScripts' => ['/assets/js/talent-calculator.js'],
        ]);
    }
}

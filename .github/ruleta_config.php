<?php
declare(strict_types=1);

// Configuración de la ruleta. Se guarda en storage/ruleta.json (oro en unidades de oro).
function ruleta_config(): array
{
    $default = ['activa' => true, 'costo' => 100, 'premios' => [
        ['nombre' => 'Sin premio', 'tipo' => 'nada', 'valor' => 0, 'cant' => 1, 'peso' => 45],
        ['nombre' => '50 de oro', 'tipo' => 'oro', 'valor' => 50, 'cant' => 1, 'peso' => 30],
        ['nombre' => '200 de oro', 'tipo' => 'oro', 'valor' => 200, 'cant' => 1, 'peso' => 10],
        ['nombre' => 'Bolsa de tejido de escarcha', 'tipo' => 'item', 'valor' => 41599, 'cant' => 1, 'peso' => 10],
        ['nombre' => '5 Emblemas de Escarcha', 'tipo' => 'item', 'valor' => 49426, 'cant' => 5, 'peso' => 4],
        ['nombre' => 'Subida a nivel 80', 'tipo' => 'nivel', 'valor' => 80, 'cant' => 1, 'peso' => 1],
    ]];
    $file = dirname(__DIR__, 2) . '/storage/ruleta.json';
    if (!is_file($file)) return $default;
    $data = json_decode((string) file_get_contents($file), true);
    if (is_array($data) && isset($data['costo'], $data['premios'], $data['activa'])) return $data;
    error_log('[roulette] storage/ruleta.json no es válido');
    return ['activa' => false] + $default;
}

<?php
declare(strict_types=1);

// Compatibilidad con enlaces antiguos: la administración ahora vive en el Panel GM.
require_once __DIR__ . '/app/bootstrap.php';

use Yaniel\Core\{Guard, Http};

Guard::admin();
Http::redirect('/admin?tab=ruleta', 302);

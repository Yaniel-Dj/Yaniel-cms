<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use Yaniel\Core\Csrf;
use Yaniel\Core\Http;
use Yaniel\Core\Session;

$checks = [];
$checks['session_started'] = session_status() === PHP_SESSION_ACTIVE;
$checks['csrf_token_length'] = strlen(Csrf::token()) === 64;
$checks['csrf_validates_own_token'] = Csrf::validate(Csrf::token());
$checks['csrf_rejects_wrong_token'] = !Csrf::validate(str_repeat('0', 64));
$checks['html_escaping'] = Http::escape('<script>') === '&lt;script&gt;';

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? '[OK] ' : '[FAIL] ') . $name . PHP_EOL;
}
if ($failed !== []) {
    exit(1);
}

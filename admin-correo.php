<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

(new \Yaniel\Controllers\MailAdminController())->handle();

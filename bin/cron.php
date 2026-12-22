<?php
// Daily: php bin/cron.php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
echo Cron::run();

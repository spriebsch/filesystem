<?php declare(strict_types=1);

use Rector\Config\RectorConfig;
use spriebsch\filesystem\migration\FilesystemRector;

require_once __DIR__ . '/FilesystemRector.php';

return RectorConfig::configure()->withoutParallel()->withRules([FilesystemRector::class]);

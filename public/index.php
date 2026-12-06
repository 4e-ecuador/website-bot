<?php

use App\Kernel;

// Maintenance mode, see bin/maintenance. Before the autoloader, so the page also shows while bin/deploy replaces vendor/.
require dirname(__DIR__).'/bin/maintenance.php';

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};

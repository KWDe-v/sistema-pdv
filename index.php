<?php

declare(strict_types=1);

/**
 * Front controller — ponto de entrada único da aplicação.
 *
 * Funciona na raiz do domínio ou em subpasta, com ou sem mod_rewrite
 * (neste caso usa index.php?route=...).
 */

require __DIR__ . '/app/Core/Autoload.php';

use App\Core\Autoload;
use App\Core\App;

Autoload::register();

$app = new App(__DIR__);
$app->boot();
$app->run();

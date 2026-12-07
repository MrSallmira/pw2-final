<?php

declare(strict_types=1);

require dirname(__DIR__) . "/vendor/autoload.php";

foreach (glob(__DIR__ . '/../src/Economie/*.php') as $fisier) {
    require_once $fisier;
}

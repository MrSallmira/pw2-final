<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Economie/obiectiv.php';

$tinta = 3000;
$progres = calculeazaProgresulObiectivului($tinta, 800, 200);
echo "Bicicletă — economisit: {$progres['economisit']} MDL, de strâns: {$progres['deStrans']} MDL.", PHP_EOL;

if ($progres['economisit'] !== 1000.0 || $progres['deStrans'] !== 2000.0) {
    exit(1);
}

$pesteTinta = calculeazaProgresulObiectivului($tinta, 2900, 200);
echo "Țintă depășită — economisit: {$pesteTinta['economisit']} MDL, de strâns: {$pesteTinta['deStrans']} MDL.", PHP_EOL;

if ($pesteTinta['economisit'] !== 3100.0 || $pesteTinta['deStrans'] !== 0.0) {
    exit(1);
}

echo "OK", PHP_EOL;

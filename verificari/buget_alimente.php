<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Economie/buget.php';

$bugetAlimente = 500;
$cheltuieli = [
    ['data' => '2026-11-12', 'categorie' => 'Alimente', 'suma' => 120],
    ['data' => '2026-11-12', 'categorie' => 'Transport', 'suma' => 30],
    ['data' => '2026-10-31', 'categorie' => 'Alimente', 'suma' => 75],
];

$dupaPrima = calculeazaBugetulRamas($bugetAlimente, $cheltuieli, '2026-11', 'Alimente');
$cheltuieli[] = ['data' => '2026-11-20', 'categorie' => 'Alimente', 'suma' => 45];
$dupaADoua = calculeazaBugetulRamas($bugetAlimente, $cheltuieli, '2026-11', 'Alimente');

echo "După prima cumpărătură: $dupaPrima MDL.", PHP_EOL;
echo "După a doua cumpărătură: $dupaADoua MDL.", PHP_EOL;

if ($dupaPrima !== 380.0 || $dupaADoua !== 335.0) {
    exit(1);
}

$cheltuieli[] = ['data' => '2026-12-01', 'categorie' => 'Alimente', 'suma' => 80];
$noiembrie = calculeazaBugetulRamas($bugetAlimente, $cheltuieli, '2026-11', 'Alimente');
$decembrie = calculeazaBugetulRamas($bugetAlimente, $cheltuieli, '2026-12', 'Alimente');

echo "Sold pentru noiembrie: $noiembrie MDL.", PHP_EOL;
echo "Sold pentru decembrie: $decembrie MDL.", PHP_EOL;

if ($noiembrie !== 335.0 || $decembrie !== 420.0) {
    exit(1);
}

echo "OK", PHP_EOL;

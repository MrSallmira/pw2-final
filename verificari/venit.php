<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Economie/venit.php';

$solduri = ['Cont curent' => 1200, 'Economii' => 500];
$venit = [
    'cont' => 'Cont curent',
    'sursa' => 'Salariu',
    'data' => '2026-12-02',
    'suma' => 6000,
];

$solduri = adaugaVenitInCont($solduri, $venit);
echo $venit['cont'], ' — sold după încasare: ', $solduri[$venit['cont']], ' MDL.', PHP_EOL;

echo 'Economii: ', $solduri['Economii'], ' MDL.', PHP_EOL;

if ($solduri['Cont curent'] !== 7200 || $solduri['Economii'] !== 500) {
    exit(1);
}

$solduriInainte = $solduri;
$venitVacanta = ['cont' => 'Vacanță', 'suma' => 300];

try {
    $solduri = adaugaVenitInCont($solduri, $venitVacanta);
    echo "Eroare: funcția a acceptat un cont inexistent.", PHP_EOL;
    exit(1);
} catch (InvalidArgumentException $eroare) {
    echo $eroare->getMessage(), PHP_EOL;
}

if ($solduri !== $solduriInainte) {
    echo "Eroare: lista conturilor sau soldurile s-au modificat.", PHP_EOL;
    exit(1);
}

echo "OK", PHP_EOL;

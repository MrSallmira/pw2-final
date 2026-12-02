<?php

declare(strict_types=1);

$solduri = ['Cont curent' => 1200];
$venit = [
    'cont' => 'Cont curent',
    'sursa' => 'Salariu',
    'data' => '2026-12-02',
    'suma' => 6000,
];

$solduri[$venit['cont']] += $venit['suma'];
echo $venit['cont'], ' — sold după încasare: ', $solduri[$venit['cont']], ' MDL.', PHP_EOL;

if ($solduri['Cont curent'] !== 7200) {
    exit(1);
}

echo "OK", PHP_EOL;

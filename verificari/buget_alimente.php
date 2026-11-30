<?php

declare(strict_types=1);

$bugetAlimente = 500;
$cheltuieli = [
    ['data' => '2026-11-12', 'categorie' => 'Alimente', 'suma' => 120],
    ['data' => '2026-11-12', 'categorie' => 'Transport', 'suma' => 30],
    ['data' => '2026-10-31', 'categorie' => 'Alimente', 'suma' => 75],
];

$totalAlimente = 0;
foreach ($cheltuieli as $cheltuiala) {
    if ($cheltuiala['categorie'] === 'Alimente' && str_starts_with($cheltuiala['data'], '2026-11-')) {
        $totalAlimente += $cheltuiala['suma'];
    }
}

$disponibil = $bugetAlimente - $totalAlimente;
echo "Alimente, noiembrie: $totalAlimente MDL cheltuiți, $disponibil MDL disponibili.", PHP_EOL;

if ($disponibil !== 380) {
    exit(1);
}

<?php

declare(strict_types=1);

/** Luna are formatul AAAA-LL, iar datele cheltuielilor au formatul AAAA-LL-ZZ. */
function calculeazaBugetulRamas(float $buget, array $cheltuieli, string $luna, string $categorie): float
{
    $disponibil = $buget;
    foreach ($cheltuieli as $cheltuiala) {
        if ($cheltuiala['categorie'] === $categorie && str_starts_with($cheltuiala['data'], $luna . '-')) {
            $disponibil -= $cheltuiala['suma'];
        }
    }

    return round($disponibil, 2);
}

<?php

declare(strict_types=1);

function calculeazaSoldFinal(float $sumaInitiala, float $procentAnual, int $ani): float
{
    $sold = $sumaInitiala;

    for ($an = 1; $an <= $ani; $an++) {
        $sold += $sold * $procentAnual / 100;
    }

    return round($sold, 2);
}

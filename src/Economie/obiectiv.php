<?php

declare(strict_types=1);

function calculeazaProgresulObiectivului(float $tinta, float $economisit, float $contributie): array
{
    $total = round($economisit + $contributie, 2);

    return [
        'economisit' => $total,
        'deStrans' => max(0.0, round($tinta - $total, 2)),
    ];
}

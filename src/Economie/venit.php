<?php

declare(strict_types=1);

function adaugaVenitInCont(array $solduri, array $venit): array
{
    $cont = $venit['cont'];
    if (!array_key_exists($cont, $solduri)) {
        throw new InvalidArgumentException('Contul ales nu există.');
    }

    $solduri[$cont] += $venit['suma'];

    return $solduri;
}

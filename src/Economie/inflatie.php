<?php

declare(strict_types=1);

function calculeazaInflatiaCosului(float $costVechi, float $costNou): float
{
    if (!is_finite($costVechi) || $costVechi <= 0) {
        throw new InvalidArgumentException('Costul vechi trebuie să fie finit și mai mare decât zero.');
    }

    if (!is_finite($costNou) || $costNou < 0) {
        throw new InvalidArgumentException('Costul nou trebuie să fie finit și pozitiv sau zero.');
    }

    return ($costNou - $costVechi) / $costVechi * 100;
}

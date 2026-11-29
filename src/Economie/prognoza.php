<?php

declare(strict_types=1);

/** @param list<int|float> $solduri Solduri lunare, în ordine cronologică. */
function prognozeazaSoldul(array $solduri): float
{
    if (count($solduri) < 3) {
        throw new InvalidArgumentException('Sunt necesare cel puțin trei solduri lunare.');
    }

    $ultimeleTrei = array_slice($solduri, -3);
    foreach ($ultimeleTrei as $sold) {
        if ((!is_int($sold) && !is_float($sold)) || !is_finite($sold)) {
            throw new InvalidArgumentException('Soldul trebuie să fie un număr finit.');
        }
    }

    return round(array_sum($ultimeleTrei) / 3, 2);
}

<?php

declare(strict_types=1);

namespace Buget\Model;

use InvalidArgumentException;

final class Tranzactie
{
    public private(set) string $suma;

    public function __construct(public readonly int $contId, public readonly TipTranzactie $tip, string $suma)
    {
        if (!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $suma) || (float) $suma <= 0) {
            throw new InvalidArgumentException('Introdu o sumă pozitivă cu cel mult două zecimale.');
        }
        $this->suma = $suma;
    }
}

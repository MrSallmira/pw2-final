<?php

declare(strict_types=1);

namespace Buget\Model;

enum TipTranzactie: string
{
    case Venit = 'venit';
    case Cheltuiala = 'cheltuiala';
}

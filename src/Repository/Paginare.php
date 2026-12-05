<?php

declare(strict_types=1);

namespace Buget\Repository;

trait Paginare
{
    protected function limita(array $filtre): string
    {
        $pagina = max(1, min(1000000, (int) ($filtre['pagina'] ?? 1)));
        $marime = max(1, min(100, (int) ($filtre['marime'] ?? 20)));
        $inceput = ($pagina - 1) * $marime;
        return " LIMIT $marime OFFSET $inceput";
    }
}

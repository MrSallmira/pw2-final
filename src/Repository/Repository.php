<?php

declare(strict_types=1);

namespace Buget\Repository;

interface Repository
{
    public function lista(array $filtre): array;
    public function salveaza(?int $id, array $date): int;
    public function sterge(int $id): void;
}

<?php

declare(strict_types=1);

namespace Buget\Repository;

use PDO;

final class TranzactieRepository extends ResursaRepository
{
    public function __construct(PDO $db, array $user)
    {
        parent::__construct($db, 'tranzactii', $user);
    }

    public function lista(array $filtre): array
    {
        $sql = 'SELECT t.*, c.nume AS categorie FROM tranzactii t
                JOIN categorii c ON c.id = t.categorie_id
                JOIN membri_cont m ON m.cont_id = t.cont_id WHERE m.utilizator_id = ?';
        $parametri = [$this->user['id']];
        if (($filtre['categorie'] ?? '') !== '') {
            $sql .= ' AND c.nume = ?';
            $parametri[] = $filtre['categorie'];
        }
        $camp = array_find(['id', 'data', 'suma'], fn ($c) => $c === ($filtre['sort'] ?? null)) ?? 'id';
        $ordine = ($filtre['ordine'] ?? '') === 'desc' ? 'DESC' : 'ASC';
        $sql .= " ORDER BY t.$camp $ordine, t.id ASC";
        return interogare($this->db, $sql . $this->limita($filtre), $parametri)->fetchAll();
    }
}

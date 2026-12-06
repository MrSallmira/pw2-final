<?php

declare(strict_types=1);

namespace Buget\Repository;

use Buget\Model\TipTranzactie;
use Buget\Model\Tranzactie;
use DomainException;
use InvalidArgumentException;
use PDO;
use Throwable;

class ResursaRepository implements Repository
{
    use Paginare;

    public const CAMPURI = [
        'utilizatori' => ['email', 'parola', 'rol'],
        'conturi' => ['nume', 'moneda', 'sold_initial'],
        'categorii' => ['nume'],
        'tranzactii' => ['cont_id', 'categorie_id', 'tip', 'suma', 'data'],
        'bugete' => ['cont_id', 'categorie_id', 'luna', 'plafon'],
        'obiective' => ['cont_id', 'nume', 'tinta', 'economisit'],
        'cursuri_valutare' => ['data', 'moneda', 'nominal', 'curs_mdl'],
    ];

    public function __construct(protected PDO $db, protected string $tabel, protected array $user)
    {
        if (!isset(self::CAMPURI[$tabel])) {
            throw new InvalidArgumentException('Resursă necunoscută.');
        }
    }

    private function restrictie(array &$parametri): string
    {
        if ($this->tabel === 'utilizatori' && $this->user['rol'] !== 'administrator') {
            $parametri[] = $this->user['id'];
            return 'r.id = ?';
        }
        $cont = match ($this->tabel) {
            'conturi' => 'r.id',
            'tranzactii', 'bugete', 'obiective' => 'r.cont_id',
            default => null,
        };
        if ($cont === null) {
            return '1=1';
        }
        $parametri[] = $this->user['id'];
        return "EXISTS (SELECT 1 FROM membri_cont m WHERE m.cont_id = $cont AND m.utilizator_id = ?)";
    }

    private function coloane(): string
    {
        return $this->tabel === 'utilizatori' ? 'r.id, r.email, r.rol' : 'r.*';
    }

    public function lista(array $filtre): array
    {
        $parametri = [];
        $unde = $this->restrictie($parametri);
        $sql = "SELECT {$this->coloane()} FROM {$this->tabel} r WHERE $unde ORDER BY r.id";
        return interogare($this->db, $sql . $this->limita($filtre), $parametri)->fetchAll();
    }

    public function citeste(int $id, bool $blocare = false): array
    {
        $parametri = [$id];
        $unde = $this->restrictie($parametri);
        $sql = "SELECT {$this->coloane()} FROM {$this->tabel} r WHERE r.id = ? AND $unde";
        $rand = interogare($this->db, $sql . ($blocare ? ' FOR UPDATE' : ''), $parametri)->fetch();
        return $rand ?: throw new DomainException('Resursa nu este disponibilă.');
    }

    public function poateScrie(): bool
    {
        return !in_array($this->tabel, ['utilizatori', 'categorii', 'cursuri_valutare'], true)
            || $this->user['rol'] === 'administrator';
    }

    private function autorizeaza(): void
    {
        if (!$this->poateScrie()) {
            throw new DomainException('Operație rezervată administratorului.');
        }
    }

    private function valori(array $date, bool $editare): array
    {
        $valori = [];
        foreach (self::CAMPURI[$this->tabel] as $camp) {
            $v = $date[$camp] ?? null;
            if ($camp === 'parola' && $editare && ($v === '' || $v === null)) {
                continue;
            }
            if (!is_scalar($v) || trim((string) $v) === '') {
                throw new InvalidArgumentException("Completează câmpul $camp.");
            }
            $v = (string) $v;
            if ($camp === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('E-mail invalid.');
            }
            if ($camp === 'parola') {
                if (strlen($v) < 8 || strlen($v) > 72 || str_contains($v, "\0")) {
                    throw new InvalidArgumentException('Parola trebuie să aibă 8–72 de octeți.');
                }
                $v = password_hash($v, PASSWORD_DEFAULT);
            }
            $valori[$camp] = $v;
        }
        if (isset($valori['cont_id'])) {
            $membru = interogare($this->db, 'SELECT 1 FROM membri_cont WHERE cont_id=? AND utilizator_id=? FOR UPDATE', [
                $valori['cont_id'], $this->user['id'],
            ])->fetchColumn();
            if (!$membru) {
                throw new DomainException('Cont inaccesibil.');
            }
        }
        if ($this->tabel === 'tranzactii') {
            $tip = TipTranzactie::tryFrom($valori['tip']) ?? throw new InvalidArgumentException('Tip invalid.');
            $tranzactie = new Tranzactie((int) $valori['cont_id'], $tip, $valori['suma']);
            $valori['suma'] = $tranzactie->suma;
        }
        return $valori;
    }

    public function salveaza(?int $id, array $date, bool $partial = false): int
    {
        $this->autorizeaza();
        $this->db->beginTransaction();
        try {
            if ($id !== null) {
                $existent = $this->citeste($id, true);
                if ($partial) {
                    $date += $existent;
                }
            }
            $valori = $this->valori($date, $id !== null);
            $campuri = array_keys($valori);
            if ($id === null) {
                $coloane = implode(', ', $campuri);
                $marcaje = implode(', ', array_fill(0, count($campuri), '?'));
                interogare($this->db, "INSERT INTO {$this->tabel} ($coloane) VALUES ($marcaje)", array_values($valori));
                $id = (int) $this->db->lastInsertId();
                if ($this->tabel === 'conturi') {
                    interogare($this->db, 'INSERT INTO membri_cont VALUES (?, ?)', [$id, $this->user['id']]);
                }
            } else {
                $set = implode('=?, ', $campuri) . '=?';
                interogare($this->db, "UPDATE {$this->tabel} SET $set WHERE id=?", [...array_values($valori), $id]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function sterge(int $id): void
    {
        $this->autorizeaza();
        $parametri = [$id];
        $unde = $this->restrictie($parametri);
        $sql = "DELETE r FROM {$this->tabel} r WHERE r.id=? AND $unde";
        if (interogare($this->db, $sql, $parametri)->rowCount() !== 1) {
            throw new DomainException('Resursa nu este disponibilă.');
        }
    }
}

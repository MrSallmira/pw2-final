<?php

declare(strict_types=1);

namespace Buget\Controller;

use Buget\Repository\ResursaRepository;
use Buget\Repository\TranzactieRepository;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;

final class GestiuneController
{
    public function afiseaza(PDO $db, array $user, string $resursa, ?int $id): void
    {
        if (!isset(ResursaRepository::CAMPURI[$resursa])) {
            http_response_code(404);
            return;
        }
        $repo = $resursa === 'tranzactii'
            ? new TranzactieRepository($db, $user)
            : new ResursaRepository($db, $resursa, $user);
        $bazaUrl = '/gestiune/' . $resursa;
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if ($id !== null && ($_POST['actiune'] ?? '') === 'sterge') {
                    $repo->sterge($id);
                } else {
                    $repo->salveaza($id, $_POST);
                }
                header('Location: ' . $bazaUrl, true, 303);
                return;
            }
            $rand = $id === null ? [] : $repo->citeste($id);
            $lista = $repo->lista($_GET);
            require dirname(__DIR__, 2) . '/views/gestiune.php';
        } catch (DomainException $e) {
            http_response_code(403);
            echo h($e->getMessage());
        } catch (InvalidArgumentException | PDOException $e) {
            http_response_code(422);
            echo $e instanceof InvalidArgumentException ? h($e->getMessage()) : 'Verifică valorile și înregistrările asociate.';
        }
    }
}

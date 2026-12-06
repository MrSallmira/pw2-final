<?php

declare(strict_types=1);

namespace Buget\Controller;

use Buget\Repository\ResursaRepository;
use Buget\Repository\TranzactieRepository;
use Buget\Service\CursBnm;
use DomainException;
use InvalidArgumentException;
use JsonException;
use PDO;
use PDOException;
use RuntimeException;

final class ApiController
{
    private function raspunde(int $cod, mixed $corp = null): never
    {
        http_response_code($cod);
        if ($cod !== 204) {
            echo json_encode($corp, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function executa(PDO $db, string $cale, string $metoda): never
    {
        $antet = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $user = null;
        if (preg_match('/^Bearer ([a-f0-9]{64})$/iD', $antet, $m)) {
            $user = interogare($db, 'SELECT u.id, u.rol FROM tokenuri_api t JOIN utilizatori u ON u.id=t.utilizator
                WHERE t.amprenta=? AND t.expira>?', [hash('sha256', $m[1]), time()])->fetch();
        }
        if (!$user) {
            header('WWW-Authenticate: Bearer');
            $this->raspunde(401, ['eroare' => 'Token absent, expirat sau invalid.']);
        }
        $id = null;
        if (preg_match('~^/api/tranzactii/([1-9][0-9]*)$~D', $cale, $m)) {
            $id = (int) $m[1];
            $permise = ['GET', 'PATCH', 'DELETE'];
        } else {
            $permise = match ($cale) {
                '/api/conturi', '/api/cursuri/EUR' => ['GET'],
                '/api/tranzactii' => ['GET', 'POST'],
                default => [],
            };
        }
        if (!$permise) {
            $this->raspunde(404, ['eroare' => 'Ruta nu există.']);
        }
        if (!in_array($metoda, $permise, true)) {
            header('Allow: ' . implode(', ', $permise));
            $this->raspunde(405, ['eroare' => 'Metodă indisponibilă.']);
        }
        try {
            if ($cale === '/api/cursuri/EUR') {
                $this->raspunde(200, (new CursBnm())->euro($db));
            }
            $repo = $cale === '/api/conturi'
                ? new ResursaRepository($db, 'conturi', $user)
                : new TranzactieRepository($db, $user);
            if ($metoda === 'GET') {
                $this->raspunde(200, $id === null ? $repo->lista($_GET) : $repo->citeste($id));
            }
            if ($metoda === 'DELETE') {
                $repo->sterge($id);
                $this->raspunde(204);
            }
            if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
                $this->raspunde(415, ['eroare' => 'Trimite application/json.']);
            }
            $date = json_decode(file_get_contents('php://input'), false, 16, JSON_THROW_ON_ERROR);
            $campuri = ResursaRepository::CAMPURI['tranzactii'];
            if (!$date instanceof \stdClass || !(array) $date || array_diff(array_keys((array) $date), $campuri)) {
                throw new InvalidArgumentException('Câmpuri invalide.');
            }
            $idSalvat = $repo->salveaza($id, (array) $date, partial: $metoda === 'PATCH');
            if ($id === null) {
                header('Location: /api/tranzactii/' . $idSalvat);
            }
            $this->raspunde($id === null ? 201 : 200, $repo->citeste($idSalvat));
        } catch (DomainException $e) {
            $this->raspunde(404, ['eroare' => 'Resursă indisponibilă.']);
        } catch (JsonException $e) {
            $this->raspunde(400, ['eroare' => 'JSON invalid.']);
        } catch (InvalidArgumentException $e) {
            $this->raspunde(422, ['eroare' => $e->getMessage()]);
        } catch (PDOException $e) {
            if (in_array(substr((string) $e->getCode(), 0, 2), ['22', '23'], true)) {
                $this->raspunde(422, ['eroare' => 'Valori incompatibile cu baza de date.']);
            }
            throw $e;
        } catch (RuntimeException $e) {
            $this->raspunde(502, ['eroare' => 'Cursul BNM este temporar indisponibil.']);
        }
    }
}

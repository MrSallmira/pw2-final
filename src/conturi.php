<?php

declare(strict_types=1);

function directorDate(): string
{
    $dir = getenv('BUGET_DATE') ?: dirname(__DIR__) . '/var';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Directorul de date este indisponibil.');
    }
    return $dir;
}

function baza(): PDO
{
    $db = new PDO('sqlite:' . directorDate() . '/buget.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec("CREATE TABLE IF NOT EXISTS utilizatori (
        id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE, parola TEXT NOT NULL,
        rol TEXT NOT NULL DEFAULT 'membru' CHECK (rol IN ('membru','administrator'))
    )");
    $db->exec('CREATE TABLE IF NOT EXISTS tokenuri (
        amprenta TEXT PRIMARY KEY, utilizator INTEGER NOT NULL REFERENCES utilizatori(id), expira INTEGER NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS cheltuieli (
        id INTEGER PRIMARY KEY, utilizator INTEGER NOT NULL REFERENCES utilizatori(id),
        categorie TEXT NOT NULL, data TEXT NOT NULL, bani INTEGER NOT NULL CHECK (bani > 0)
    )');
    return $db;
}

function interogare(PDO $db, string $sql, array $valori): PDOStatement
{
    $cerere = $db->prepare($sql);
    $cerere->execute($valori);
    return $cerere;
}

function seteazaToken(string $token, int $expira): void
{
    setcookie('buget_token', $token, [
        'expires' => $expira, 'path' => '/', 'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax',
    ]);
}

function incepeSesiunea(int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['id' => $id, 'csrf' => bin2hex(random_bytes(32))];
}

function retineAcces(PDO $db, int $id): void
{
    $token = bin2hex(random_bytes(32));
    $expira = time() + 30 * 86400;
    interogare($db, 'INSERT INTO tokenuri VALUES (?, ?, ?)', [hash('sha256', $token), $id, $expira]);
    seteazaToken($token, $expira);
}

function utilizatorCurent(PDO $db): ?array
{
    $token = $_COOKIE['buget_token'] ?? '';
    if (!isset($_SESSION['id']) && is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token)) {
        $db->beginTransaction();
        $id = interogare($db, 'DELETE FROM tokenuri WHERE amprenta = ? AND expira > ? RETURNING utilizator',
            [hash('sha256', $token), time()])->fetchColumn();
        if ($id !== false) {
            retineAcces($db, (int) $id);
        }
        $db->commit();
        if ($id !== false) {
            incepeSesiunea((int) $id);
        }
    }
    return interogare($db, 'SELECT id, email, rol FROM utilizatori WHERE id = ?', [$_SESSION['id'] ?? null])->fetch() ?: null;
}

function valideazaCheltuiala(array $date, array &$erori): ?array
{
    $categorie = $date['categorie'] ?? null;
    $data = $date['data'] ?? null;
    $suma = $date['suma'] ?? null;
    if (!in_array($categorie, ['Alimente', 'Transport', 'Locuință', 'Altele'], true)) {
        $erori['categorie'] = 'Alege o categorie.';
    }
    $zi = is_string($data) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $data) ? DateTimeImmutable::createFromFormat('!Y-m-d', $data) : false;
    if (!$zi || $zi->format('Y-m-d') !== $data) {
        $erori['data'] = 'Introdu o dată validă.';
    }
    if (!is_string($suma) || !preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $suma)
        || filter_var($suma, FILTER_VALIDATE_FLOAT) === false || (float) $suma <= 0) {
        $erori['suma'] = 'Introdu o sumă pozitivă cu cel mult două zecimale.';
    }
    if ($erori) {
        return null;
    }
    [$lei, $rest] = array_pad(explode('.', $suma), 2, '');
    return [$categorie, $data, (int) $lei * 100 + (int) str_pad($rest, 2, '0')];
}

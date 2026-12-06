<?php

declare(strict_types=1);

require_once __DIR__ . '/configurare.php';

function directorDate(): string
{
    $dir = configurareBuget('BUGET_DATE') ?: dirname(__DIR__) . '/var';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Directorul de date este indisponibil.');
    }
    return $dir;
}

function baza(): PDO
{
    if ($dsn = configurareBuget('BUGET_DSN')) {
        return new PDO($dsn, configurareBuget('BUGET_USER') ?: '', configurareBuget('BUGET_PASSWORD') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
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
    $db->exec('CREATE TABLE IF NOT EXISTS incercari_login (
        cheie TEXT NOT NULL, interval_id INTEGER NOT NULL, numar INTEGER NOT NULL, PRIMARY KEY (interval_id, cheie)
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
        $id = interogare(
            $db,
            'DELETE FROM tokenuri WHERE amprenta = ? AND expira > ? RETURNING utilizator',
            [hash('sha256', $token), time()]
        )->fetchColumn();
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
    if (
        !is_string($suma) || !preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $suma)
        || filter_var($suma, FILTER_VALIDATE_FLOAT) === false || (float) $suma <= 0
    ) {
        $erori['suma'] = 'Introdu o sumă pozitivă cu cel mult două zecimale.';
    }
    if ($erori) {
        return null;
    }
    [$lei, $rest] = array_pad(explode('.', $suma), 2, '');
    return [$categorie, $data, (int) $lei * 100 + (int) str_pad($rest, 2, '0')];
}

function folosesteMaria(PDO $db): bool
{
    return $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
}

function adaugaCheltuiala(PDO $db, int $id, array $rand): void
{
    if (!folosesteMaria($db)) {
        interogare($db, 'INSERT INTO cheltuieli (utilizator, categorie, data, bani) VALUES (?, ?, ?, ?)', [$id, ...$rand]);
        return;
    }
    [$categorie, $data, $bani] = $rand;
    $rezultat = interogare($db, "INSERT INTO tranzactii (cont_id, categorie_id, tip, suma, data)
        SELECT m.cont_id, c.id, 'cheltuiala', ?, ? FROM membri_cont m
        JOIN conturi a ON a.id=m.cont_id AND a.moneda='MDL' JOIN categorii c ON c.nume=?
        WHERE m.utilizator_id=? ORDER BY m.cont_id LIMIT 1", [number_format($bani / 100, 2, '.', ''), $data, $categorie, $id]);
    if ($rezultat->rowCount() !== 1) {
        throw new DomainException('Este necesar un cont în MDL și o categorie existentă.');
    }
}

function cheltuielileMele(PDO $db, int $id, bool $desc = false): PDOStatement
{
    $ordine = $desc ? 'DESC' : 'ASC';
    $sql = folosesteMaria($db)
        ? "SELECT c.nume AS categorie, t.data, t.suma * 100 AS bani FROM tranzactii t
           JOIN categorii c ON c.id=t.categorie_id JOIN membri_cont m ON m.cont_id=t.cont_id
           JOIN conturi a ON a.id=t.cont_id WHERE m.utilizator_id=? AND a.moneda='MDL' AND t.tip='cheltuiala' ORDER BY t.id $ordine"
        : "SELECT categorie, data, bani FROM cheltuieli WHERE utilizator=? ORDER BY id $ordine";
    return interogare($db, $sql, [$id]);
}

function inregistreaza(PDO $db, string $email, string $parola): bool
{
    $db->beginTransaction();
    try {
        interogare($db, 'INSERT INTO utilizatori (email, parola) VALUES (?, ?)', [$email, password_hash($parola, PASSWORD_DEFAULT)]);
        if (folosesteMaria($db)) {
            $id = $db->lastInsertId();
            $db->exec("INSERT INTO conturi (nume) VALUES ('Cont personal')");
            interogare($db, 'INSERT INTO membri_cont VALUES (?, ?)', [$db->lastInsertId(), $id]);
        }
        $db->commit();
        return true;
    } catch (Throwable $e) {
        $db->rollBack();
        if ($e instanceof PDOException && in_array($e->errorInfo[1] ?? null, [19, 1062], true)) {
            return false;
        }
        throw $e;
    }
}

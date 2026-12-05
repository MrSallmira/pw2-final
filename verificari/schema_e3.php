<?php

declare(strict_types=1);

// Folosește o bază dedicată testului. Schema rămâne disponibilă pentru inspecție.
$dsn = getenv('BUGET_TEST_DSN');
if (!$dsn || !str_starts_with($dsn, 'mysql:')) {
    fwrite(STDERR, "Setează BUGET_TEST_DSN pentru o bază MariaDB de test.\n");
    exit(1);
}
$db = new PDO($dsn, getenv('BUGET_TEST_USER') ?: '', getenv('BUGET_TEST_PASSWORD') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
foreach (glob(dirname(__DIR__) . '/database/migrations/*.sql') as $fisier) {
    foreach (preg_split('/;\s*$/m', trim(file_get_contents($fisier)), -1, PREG_SPLIT_NO_EMPTY) as $sql) {
        $db->exec($sql);
    }
}
function insereaza(PDO $db, string $sql, array $valori): int
{
    $db->prepare($sql)->execute($valori);
    return (int) $db->lastInsertId();
}
$db->beginTransaction();
try {
    $suffix = bin2hex(random_bytes(8));
    $comun = insereaza($db, 'INSERT INTO conturi (nume) VALUES (?)', ['Familie']);
    $membri = [];
    foreach (['ana', 'ion'] as $nume) {
        $email = "$nume.$suffix@example.test";
        $membri[] = $email;
        $id = insereaza($db, 'INSERT INTO utilizatori (email, parola) VALUES (?, ?)', [$email, password_hash($suffix, PASSWORD_DEFAULT)]);
        $personal = insereaza($db, 'INSERT INTO conturi (nume) VALUES (?)', [$nume]);
        $db->prepare('INSERT INTO membri_cont (cont_id, utilizator_id) VALUES (?, ?), (?, ?)')->execute([$comun, $id, $personal, $id]);
    }
    $lista = $db->prepare('SELECT u.email FROM utilizatori u JOIN membri_cont m ON m.utilizator_id = u.id WHERE m.cont_id = ? ORDER BY u.email');
    $lista->execute([$comun]);
    if ($lista->fetchAll(PDO::FETCH_COLUMN) !== $membri) {
        throw new RuntimeException('Lista membrilor contului comun este incorectă.');
    }
    $categorie = insereaza($db, 'INSERT INTO categorii (nume) VALUES (?)', ["Alimente-$suffix"]);
    $inregistrare = $db->prepare("INSERT INTO tranzactii (cont_id, categorie_id, tip, suma, data) VALUES (?, ?, 'cheltuiala', 80, '2026-12-05')");
    $inregistrare->execute([$comun, $categorie]);
    // Creăm apoi ștergem un cont fără legături, ca ID-ul inexistent să fie cunoscut.
    $inexistent = insereaza($db, 'INSERT INTO conturi (nume) VALUES (?)', ['Temporar']);
    $db->prepare('DELETE FROM conturi WHERE id = ?')->execute([$inexistent]);
    try {
        $inregistrare->execute([$inexistent, $categorie]);
        throw new RuntimeException('Baza a acceptat un cont inexistent.');
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) !== 1452) {
            throw $e;
        }
    }
    echo "JOIN: doi membri. Cheltuială validă: 80 MDL. Cont inexistent: respins (1452).\n";
} finally {
    $db->rollBack();
}
echo "OK\n";

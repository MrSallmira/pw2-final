<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/conturi.php';

$dsn = getenv('BUGET_TEST_DSN');
if (!$dsn || !str_starts_with($dsn, 'mysql:')) {
    fwrite(STDERR, "Este necesară o bază MariaDB dedicată verificării.\n");
    exit(1);
}
putenv('BUGET_DSN=' . $dsn);
putenv('BUGET_USER=' . getenv('BUGET_TEST_USER'));
putenv('BUGET_PASSWORD=' . getenv('BUGET_TEST_PASSWORD'));
$db = baza();
$prefix = bin2hex(random_bytes(6));
$parola = bin2hex(random_bytes(10));
foreach (['admin', 'membru', 'extern'] as $rol) {
    $email = "$rol.$prefix@example.test";
    inregistreaza($db, $email, $parola);
    $ids[$rol] = (int) interogare($db, 'SELECT id FROM utilizatori WHERE email=?', [$email])->fetchColumn();
}
interogare($db, "UPDATE utilizatori SET rol='administrator' WHERE id=?", [$ids['admin']]);
$cont = interogare($db, 'SELECT cont_id FROM membri_cont WHERE utilizator_id=?', [$ids['admin']])->fetchColumn();
interogare($db, 'INSERT INTO membri_cont VALUES (?, ?)', [$cont, $ids['membru']]);
$categorii = $db->query('SELECT nume, id FROM categorii')->fetchAll(PDO::FETCH_KEY_PAIR);
$python = getenv('PYTHON') ?: (PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3');
// Trigger temporar, limitat la contul creat în baza dedicată testului.
$trigger = 'test_import_' . $prefix;
$contTest = (int) $cont;
$db->exec("CREATE TRIGGER $trigger AFTER INSERT ON tranzactii FOR EACH ROW
    BEGIN
        IF NEW.cont_id = $contTest AND NEW.suma = 11.11 THEN
            SET @primul_rand_e3 = NEW.id;
        ELSEIF NEW.cont_id = $contTest AND NEW.suma = 22.22 AND @primul_rand_e3 IS NOT NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Al doilea rând de test a fost respins';
        END IF;
    END");
try {
    $proces = proc_open([
        $python, __DIR__ . '/scenariu_e3.py', PHP_BINARY, $prefix, $parola,
        $cont, $categorii['Alimente'], $categorii['Transport'],
    ], [STDIN, STDOUT, STDERR], $pipes);
    $status = is_resource($proces) ? proc_close($proces) : 1;
} finally {
    $db->exec("DROP TRIGGER $trigger");
}
exit($status);

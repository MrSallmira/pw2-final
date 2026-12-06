<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/conturi.php';

$db = baza();
$id = interogare($db, 'SELECT id FROM utilizatori WHERE email=?', [$argv[1] ?? ''])->fetchColumn();
if (!$id || !folosesteMaria($db)) {
    fwrite(STDERR, "Este necesar un utilizator înregistrat în MariaDB.\n");
    exit(1);
}
$token = bin2hex(random_bytes(32));
interogare($db, 'INSERT INTO tokenuri_api (amprenta, utilizator, expira) VALUES (?, ?, ?)', [
    hash('sha256', $token), $id, time() + 86400,
]);
echo $token, PHP_EOL;

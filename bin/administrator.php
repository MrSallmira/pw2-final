<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/conturi.php';
$email = strtolower(trim($argv[1] ?? ''));
if (PHP_SAPI !== 'cli' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit(1);
}
$rezultat = interogare(baza(), "UPDATE utilizatori SET rol = 'administrator' WHERE email = ?", [$email]);
exit($rezultat->rowCount() === 1 ? 0 : 1);

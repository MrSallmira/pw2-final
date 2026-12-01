<?php

declare(strict_types=1);

$tinta = 3000;
$economisit = 800;
$contributie = 200;

$economisit += $contributie;
$deStrans = max(0, $tinta - $economisit);

echo "Bicicletă — economisit: $economisit MDL, de strâns: $deStrans MDL.", PHP_EOL;

if ($economisit !== 1000 || $deStrans !== 2000) {
    exit(1);
}

echo "OK", PHP_EOL;

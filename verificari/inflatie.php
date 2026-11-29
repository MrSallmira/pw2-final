<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Economie/inflatie.php';

$scumpire = calculeazaInflatiaCosului(100, 125);
$ieftinire = calculeazaInflatiaCosului(125, 100);

echo "Scumpire: 25 lei raportați la 100 lei = {$scumpire}%.", PHP_EOL;
echo "Ieftinire: -25 lei raportați la 125 lei = {$ieftinire}%.", PHP_EOL;

if ($scumpire !== 25.0 || $ieftinire !== -20.0) {
    echo "Eroare: rezultatele așteptate sunt 25% și -20%.", PHP_EOL;
    exit(1);
}

echo "OK", PHP_EOL;

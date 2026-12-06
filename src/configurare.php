<?php

declare(strict_types=1);

function configurareBuget(string $cheie): string
{
    $valoare = getenv($cheie);
    if ($valoare !== false) {
        return $valoare;
    }
    static $locale = null;
    if ($locale === null) {
        $cale = dirname(__DIR__) . '/.env';
        $locale = is_file($cale) ? parse_ini_file($cale, false, INI_SCANNER_RAW) : [];
        if ($locale === false) {
            throw new RuntimeException('Configurarea locală este invalidă.');
        }
    }
    return (string) ($locale[$cheie] ?? '');
}

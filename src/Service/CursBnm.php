<?php

declare(strict_types=1);

namespace Buget\Service;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;

final class CursBnm
{
    public function euro(PDO $db): array
    {
        $azi = new DateTimeImmutable('today', new DateTimeZone('Europe/Chisinau'));
        $url = 'https://www.bnm.md/en/official_exchange_rates?get_xml=1&date=' . $azi->format('d.m.Y');
        $client = curl_init($url);
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FAILONERROR => true,
        ]);
        $corp = curl_exec($client);
        if (!is_string($corp) || curl_getinfo($client, CURLINFO_RESPONSE_CODE) !== 200) {
            throw new RuntimeException('BNM este indisponibilă.');
        }
        $xml = simplexml_load_string($corp, options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $data = $xml === false ? '' : (string) $xml['Date'];
        $zi = DateTimeImmutable::createFromFormat('!d.m.Y', $data);
        if (!$zi || $zi->format('d.m.Y') !== $data || $xml->getName() !== 'ValCurs') {
            throw new RuntimeException('Data publicată de BNM este invalidă.');
        }
        foreach ($xml->Valute as $valuta) {
            if ((string) $valuta->CharCode !== 'EUR') {
                continue;
            }
            $valoare = str_replace(',', '.', (string) $valuta->Value);
            $nominal = filter_var((string) $valuta->Nominal, FILTER_VALIDATE_INT);
            if (!$nominal || $nominal < 1 || !preg_match('/^\d{1,10}(?:\.\d{1,8})?$/D', $valoare) || (float) $valoare <= 0) {
                throw new RuntimeException('Curs EUR invalid.');
            }
            $rand = ['data' => $zi->format('Y-m-d'), 'moneda' => 'EUR', 'nominal' => $nominal, 'curs_mdl' => $valoare];
            interogare($db, 'INSERT INTO cursuri_valutare (data, moneda, nominal, curs_mdl) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE nominal=VALUES(nominal), curs_mdl=VALUES(curs_mdl)', array_values($rand));
            return $rand;
        }
        throw new RuntimeException('Publicația BNM nu conține EUR.');
    }
}

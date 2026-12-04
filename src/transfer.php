<?php

declare(strict_types=1);

final class EroareImport extends RuntimeException
{
}

function importaCheltuieli(PDO $db, int $id, array $fisier): int
{
    $cale = null;
    try {
        if (($fisier['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($fisier['tmp_name'])) {
            throw new EroareImport('Selectează un fișier JSON valid.');
        }
        $sursa = $fisier['tmp_name'];
        $marime = filesize($sursa);
        if ($marime === false || $marime === 0 || $marime > 65536) {
            throw new EroareImport('Fișierul trebuie să aibă între 1 octet și 64 KiB.');
        }
        $tip = (new finfo(FILEINFO_MIME_TYPE))->file($sursa);
        if (!in_array($tip, ['application/json', 'text/plain'], true)) {
            throw new EroareImport('Tip de fișier neacceptat.');
        }
        $cale = directorDate() . '/import-' . bin2hex(random_bytes(16));
        if (!move_uploaded_file($sursa, $cale)) {
            throw new RuntimeException('Mutarea fișierului a eșuat.');
        }
        $lista = json_decode(file_get_contents($cale), false, 16, JSON_THROW_ON_ERROR);
        if (!is_array($lista) || !$lista) {
            throw new EroareImport('Fișierul trebuie să conțină o listă de cheltuieli.');
        }
        $randuri = [];
        foreach ($lista as $i => $element) {
            $erori = [];
            $rand = $element instanceof stdClass ? valideazaCheltuiala((array) $element, $erori) : null;
            if ($rand === null) {
                throw new EroareImport('Verifică rândul ' . ($i + 1) . '.');
            }
            $randuri[] = $rand;
        }
        $db->beginTransaction();
        foreach ($randuri as $rand) {
            interogare($db, 'INSERT INTO cheltuieli (utilizator, categorie, data, bani) VALUES (?, ?, ?, ?)', [$id, ...$rand]);
        }
        $db->commit();
        return count($randuri);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $mesaj = $e instanceof EroareImport ? $e->getMessage() : 'Importul nu a putut fi efectuat.';
        error_log(gmdate('c') . ' Import respins: ' . $e::class . ' — ' . $mesaj . PHP_EOL, 3, directorDate() . '/erori.log');
        throw new EroareImport($mesaj, 0, $e);
    } finally {
        if ($cale !== null && is_file($cale)) {
            unlink($cale);
        }
    }
}

function exportaCheltuieli(PDO $db, int $id): never
{
    $lista = [];
    foreach (interogare($db, 'SELECT categorie, data, bani FROM cheltuieli WHERE utilizator = ? ORDER BY id', [$id]) as $rand) {
        $lista[] = [
            'categorie' => $rand['categorie'], 'data' => $rand['data'],
            'suma' => number_format($rand['bani'] / 100, 2, '.', ''),
        ];
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="cheltuieli.json"');
    echo json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

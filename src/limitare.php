<?php

declare(strict_types=1);

// Rezervă atomic o încercare înainte de verificarea parolei.
function asteptareLogin(PDO $db, string $cheie, int $acum): int
{
    $interval = intdiv($acum, 600);
    $sql = 'INSERT INTO incercari_login (cheie, interval_id, numar) VALUES (?, ?, 1) ';
    $sql .= folosesteMaria($db)
        ? 'ON DUPLICATE KEY UPDATE numar = LEAST(numar + 1, 6)'
        : 'ON CONFLICT(interval_id, cheie) DO UPDATE SET numar = MIN(numar + 1, 6)';
    $db->beginTransaction();
    try {
        interogare($db, 'DELETE FROM incercari_login WHERE interval_id < ?', [$interval]);
        interogare($db, $sql, [$cheie, $interval]);
        $n = interogare($db, 'SELECT numar FROM incercari_login WHERE cheie=? AND interval_id=?', [$cheie, $interval]);
        $blocat = (int) $n->fetchColumn() > 5;
        $db->commit();
        return $blocat ? 600 - ($acum % 600) : 0;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

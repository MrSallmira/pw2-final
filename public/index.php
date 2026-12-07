<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/conturi.php';
require dirname(__DIR__) . '/src/transfer.php';

require dirname(__DIR__) . '/src/limitare.php';

set_exception_handler(static function (Throwable $e): void {
    error_log('Eroare aplicație: ' . $e::class);
    http_response_code(500);
    echo str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
        ? '{"eroare":"Serviciul este temporar indisponibil."}'
        : 'Serviciul este temporar indisponibil.';
});
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
$cale = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($cale === '/curs-bnm.js') {
    header('Content-Type: text/javascript; charset=utf-8');
    readfile(__DIR__ . '/curs-bnm.js');
    exit;
}
if (str_starts_with($cale, '/api/')) {
    header('Cache-Control: no-store');
    header('Content-Type: application/json; charset=utf-8');
    require dirname(__DIR__) . '/vendor/autoload.php';
    (new \Buget\Controller\ApiController())->executa(baza(), $cale, $_SERVER['REQUEST_METHOD']);
}
if ($cale === '/curs-bnm') {
    require dirname(__DIR__) . '/views/curs-bnm.php';
    exit;
}
session_start([
    'use_strict_mode' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$db = baza();
$user = utilizatorCurent($db);
$page = $_GET['p'] ?? ($user ? 'buget' : 'login');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$erori = [];
function h(mixed $v): string
{
    return htmlspecialchars(is_scalar($v) ? (string) $v : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function mergi(string $pagina): never
{
    header('Location: ?p=' . $pagina, true, 303);
    exit;
}
function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}
if (!in_array($page, ['login', 'inregistrare', 'buget', 'admin', 'export', 'logout'], true)) {
    http_response_code(404);
    exit('Pagina nu există.');
}
if ($post && (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf']))) {
    http_response_code(403);
    exit('Reîncarcă formularul.');
}
$cale = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($cale !== '/' && $cale !== '/index.php') {
    if (!folosesteMaria($db) || !preg_match('~^/gestiune/([a-z_]+)(?:/([1-9][0-9]*))?/?$~D', $cale, $ruta)) {
        http_response_code(404);
        exit;
    }
    if (!$user) {
        header('Location: /?p=login', true, 303);
        exit;
    }
    require dirname(__DIR__) . '/vendor/autoload.php';
    (new \Buget\Controller\GestiuneController())->afiseaza($db, $user, $ruta[1], isset($ruta[2]) ? (int) $ruta[2] : null);
    exit;
}
if (!in_array($page, ['login', 'inregistrare'], true) && !$user) {
    mergi('login');
}
if ($page === 'admin' && $user['rol'] !== 'administrator') {
    http_response_code(403);
    exit('Acces rezervat administratorului.');
}
if ($page === 'export') {
    exportaCheltuieli($db, (int) $user['id']);
}
if ($page === 'admin' && $post) {
    try {
        $_SESSION['importate'] = importaCheltuieli($db, (int) $user['id'], $_FILES['fisier'] ?? []);
        mergi('admin');
    } catch (\Buget\Exception\EroareImport $e) {
        $erori['fisier'] = $e->getMessage();
    }
}
if ($page === 'logout') {
    if (!$post) {
        header('Allow: POST', true, 405);
        exit;
    }
    interogare($db, 'DELETE FROM tokenuri WHERE utilizator = ?', [$user['id']]);
    seteazaToken('', time() - 3600);
    $_SESSION = [];
    session_destroy();
    mergi('login');
}
if ($post && in_array($page, ['login', 'inregistrare'], true)) {
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $parola = $_POST['parola'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erori['email'] = 'Adresa de e-mail este invalidă.';
    }
    if (!is_string($parola) || strlen($parola) < 8 || strlen($parola) > 72 || str_contains($parola, "\0")) {
        $erori['parola'] = 'Introdu o parolă de 8–72 de octeți.';
    }
    if (!$erori && $page === 'inregistrare') {
        if (inregistreaza($db, $email, $parola)) {
            mergi('login');
        }
        $erori['email'] = 'Adresa este deja înregistrată.';
    } elseif (!$erori) {
        $acum = time();
        $cheie = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $email);
        $pauza = asteptareLogin($db, $cheie, $acum);
        if ($pauza > 0) {
            error_log('Autentificare limitată.');
            header('Retry-After: ' . $pauza);
            http_response_code(429);
            exit('Prea multe încercări. Încearcă mai târziu.');
        }
        $cont = interogare($db, 'SELECT id, parola FROM utilizatori WHERE email = ?', [$email])->fetch();
        if ($cont && password_verify($parola, $cont['parola'])) {
            interogare($db, 'DELETE FROM incercari_login WHERE cheie=? AND interval_id=?', [$cheie, intdiv($acum, 600)]);
            incepeSesiunea((int) $cont['id']);
            if (isset($_COOKIE['buget_token'])) {
                interogare($db, 'DELETE FROM tokenuri WHERE amprenta = ?', [hash('sha256', $_COOKIE['buget_token'])]);
                seteazaToken('', time() - 3600);
            }
            if (isset($_POST['retine'])) {
                retineAcces($db, (int) $cont['id']);
            }
            mergi('buget');
        }
        $erori['parola'] = 'Date de autentificare incorecte.';
    }
}
if ($post && $page === 'buget') {
    $rand = valideazaCheltuiala($_POST, $erori);
    if ($rand) {
        try {
            adaugaCheltuiala($db, (int) $user['id'], $rand);
            mergi('buget');
        } catch (DomainException $e) {
            $erori['categorie'] = $e->getMessage();
        }
    }
}
if ($erori) {
    http_response_code(422);
}
?>
<!doctype html><html lang="ro"><meta charset="utf-8"><title>Bugetul familiei</title>
<h1>Bugetul familiei</h1>
<?php if ($page === 'login' || $page === 'inregistrare') : ?>
<h2><?= $page === 'login' ? 'Autentificare' : 'Cont nou' ?></h2>
<form method="post"><?= csrf() ?>
<label>E-mail <input name="email" type="email" value="<?= h($_POST['email'] ?? '') ?>"></label> <?= h($erori['email'] ?? '') ?><br>
<label>Parolă <input name="parola" type="password"></label> <?= h($erori['parola'] ?? '') ?><br>
    <?php if ($page === 'login') :
        ?><label><input type="checkbox" name="retine">Ține-mă minte</label><?php
    endif ?>
<button><?= $page === 'login' ? 'Intră în cont' : 'Creează contul' ?></button></form>
<a href="?p=inregistrare">Înregistrare</a> · <a href="?p=login">Autentificare</a>
<?php else : ?>
<nav>
<a href="/curs-bnm">Curs EUR</a> ·
    <?php if (folosesteMaria($db)) : ?>
<a href="/gestiune/tranzactii">Gestiune</a> ·
    <?php endif; ?>
<a href="?p=buget">Cheltuieli</a> · <a href="?p=export">Export JSON</a>
    <?php if ($user['rol'] === 'administrator') : ?>
 · <a href="?p=admin">Administrare</a>
    <?php endif; ?>
</nav>
<form method="post" action="?p=logout"><?= csrf() ?><button>Ieșire</button></form>
    <?php if ($page === 'admin') :
        ?><h2>Administrare</h2>
        <?php if (isset($_SESSION['importate'])) :
            ?><p>Cheltuieli importate: <?= (int) $_SESSION['importate'] ?></p><?php unset($_SESSION['importate']);
        endif ?>
<form method="post" enctype="multipart/form-data"><?= csrf() ?>
<label>Cheltuieli în format JSON (maximum 64 KiB) <input type="file" name="fisier" accept=".json"></label>
        <?= h($erori['fisier'] ?? '') ?><button>Importă</button></form>
    <?php else :
        ?><h2>Cheltuială nouă</h2>
<form method="post"><?= csrf() ?>
<label>Categorie <select name="categorie"><?php foreach (['Alimente', 'Transport', 'Locuință', 'Altele'] as $cat) : ?>
<option<?= ($_POST['categorie'] ?? '') === $cat ? ' selected' : '' ?>><?= h($cat) ?></option><?php
                                          endforeach ?></select></label> <?= h($erori['categorie'] ?? '') ?><br>
<label>Data <input type="date" name="data" value="<?= h($_POST['data'] ?? date('Y-m-d')) ?>"></label> <?= h($erori['data'] ?? '') ?><br>
<label>Sumă (MDL) <input name="suma" value="<?= h($_POST['suma'] ?? '') ?>"></label> <?= h($erori['suma'] ?? '') ?><br>
<button>Salvează</button></form><h2>Cheltuielile mele</h2><ul>
        <?php foreach (cheltuielileMele($db, (int) $user['id'], true) as $r) : ?>
<li><?= h($r['data']) ?> · <?= h($r['categorie']) ?> · <?= number_format($r['bani'] / 100, 2, '.', '') ?> MDL</li>
        <?php endforeach ?></ul><?php
    endif;
endif ?>
</html>

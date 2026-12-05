<!doctype html><html lang="ro"><meta charset="utf-8"><title>Gestiune</title>
<nav><a href="/?p=buget">Buget</a>
<?php foreach (array_keys(\Buget\Repository\ResursaRepository::CAMPURI) as $nume) : ?>
<a href="/gestiune/<?= h($nume) ?>"><?= h($nume) ?></a>
<?php endforeach ?></nav>
<h1><?= h(ucfirst($resursa)) ?></h1>
<form method="get" action="<?= h($bazaUrl) ?>">
<?php if ($resursa === 'tranzactii') : ?>
<label>Categorie <input name="categorie" value="<?= h($_GET['categorie'] ?? '') ?>"></label>
<label>Sortare <select name="sort"><?php foreach (['id', 'suma', 'data'] as $s) : ?>
<option <?= ($_GET['sort'] ?? '') === $s ? 'selected' : '' ?>><?= h($s) ?></option><?php
                                   endforeach ?></select></label>
<label>Ordine <select name="ordine"><option>asc</option><option <?= ($_GET['ordine'] ?? '') === 'desc' ? 'selected' : '' ?>>desc</option></select></label>
<?php endif ?>
<label>Pagina <input name="pagina" type="number" min="1" value="<?= h($_GET['pagina'] ?? 1) ?>"></label>
<label>Rânduri <input name="marime" type="number" min="1" max="100" value="<?= h($_GET['marime'] ?? 20) ?>"></label><button>Afișează</button></form>
<table><?php foreach ($lista as $i => $item) : ?>
    <?php if ($i === 0) :
        ?><tr><?php foreach (array_keys($item) as $k) :
    ?><th><?= h($k) ?></th><?php
        endforeach ?><th>Fișă</th></tr><?php
    endif ?>
<tr><?php foreach ($item as $v) :
    ?><td><?= h($v) ?></td><?php
    endforeach ?>
<td><a href="<?= h($bazaUrl . '/' . $item['id']) ?>">Deschide</a></td></tr>
       <?php endforeach ?></table>
<?php if ($repo->poateScrie()) : ?>
<h2><?= $id === null ? 'Adaugă' : 'Modifică' ?></h2>
<form method="post"><?= csrf() ?>
    <?php foreach (\Buget\Repository\ResursaRepository::CAMPURI[$resursa] as $camp) : ?>
<label><?= h($camp) ?> <input name="<?= h($camp) ?>" type="<?= $camp === 'parola' ? 'password' : 'text' ?>" value="<?= h($rand[$camp] ?? '') ?>"></label>
    <?php endforeach ?><button>Salvează</button></form>
    <?php if ($id !== null) :
        ?><form method="post"><?= csrf() ?><button name="actiune" value="sterge">Șterge</button></form><?php
    endif ?>
<?php endif ?></html>

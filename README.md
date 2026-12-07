# pw2-final
Student: Ababii Sergiu
Grupa: IT-2501

## Dobândă compusă

Pentru un depozit de 1 000 MDL cu dobândă anuală de 10%, fără depuneri sau retrageri, funcția din [dobanda.php](src/Economie/dobanda.php) calculează soldul final.

| An | Sold inițial (MDL) | Dobândă (MDL) | Sold final (MDL) |
|---|---:|---:|---:|
| 1 | 1 000 | 1 000 × 10% = 100 | 1 100 |
| 2 | 1 100 | 1 100 × 10% = 110 | 1 210 |

Dobânda totală este de 210 MDL.

## Prognoza soldului prin medie mobilă

Funcția [prognozeazaSoldul()](src/Economie/prognoza.php) primește soldurile de la sfârșitul unor luni consecutive, de la cel mai vechi la cel mai recent. Pentru luna următoare calculează media ultimelor trei solduri și rotunjește rezultatul la doi zecimali. Dacă sunt mai puțin de trei luni, funcția semnalează că istoricul este insuficient.

Pentru soldurile de 900, 1 200, 1 500 și 1 800 MDL, ultimele trei luni dau (1 200 + 1 500 + 1 800) / 3 = **1 500 MDL**.

## Verificarea mediului PHP

Proiectul cere PHP 8.4 sau mai nou. Deschide terminalul în folderul proiectului și rulează pe rând cele două comenzi:

```sh
php -v
php --ini
```

Citește versiunea de pe primul rând afișat de `php -v`. În rezultatul comenzii `php --ini`, caută `Loaded Configuration File`. Dacă acolo apare o cale, aceea este calea fișierului `php.ini` încărcat de PHP în terminal.

Exemplu din mediul de verificare: `php -v` a afișat `PHP 8.4.28 (cli)`, iar la `Loaded Configuration File` a apărut `(none)`. În acest mediu, PHP 8.4.28 rulează fără un fișier `php.ini` încărcat.

## Pornire locală pentru E2

Cu PHP 8.4+, PDO SQLite și un director de sesiuni accesibil, rulează `php -S 127.0.0.1:8000 -t public` și deschide `http://127.0.0.1:8000`. Înregistrează un cont, apoi autentifică-te. Contul nou are rolul de membru. Pentru a promova un cont de test deja înregistrat, rulează local `php bin/administrator.php adresa@example.test`.

Datele pentru E2 sunt păstrate în SQLite, în directorul privat `var/`. Poți alege un alt director privat prin `BUGET_DATE`. Folosește `public/` ca rădăcină web și HTTPS la publicare.

În pagina Administrare, un administrator poate importa cheltuieli în propriul cont dintr-un fișier JSON de maximum 64 KiB. Exemplu: `[{"categorie":"Alimente","data":"2026-12-04","suma":"80.00"}]`. Exportul din meniu descarcă toate cheltuielile contului curent în același format. Pentru testul HTTP complet, activează și extensia `fileinfo`, instalează Python 3 și rulează `php verificari/e2.php`. Testul pornește un server local și lucrează cu date temporare.

## Pornire locală pentru E3

Folosește MariaDB cu InnoDB, PHP 8.4 sau mai nou, PDO MySQL, fileinfo și Composer. Creează o bază pentru proiect și aplică în ordine fișierele SQL din `database/migrations/`. A treia migrare adaugă categoriile folosite de formularul E2. În PowerShell poți configura conexiunea pentru terminalul curent astfel:

```powershell
$env:BUGET_DSN = 'mysql:host=127.0.0.1;dbname=buget;charset=utf8mb4'
$env:BUGET_USER = 'buget'
$env:BUGET_PASSWORD = Read-Host 'Parola MariaDB' -MaskInput
composer install
php -S 127.0.0.1:8000 -t public public/index.php
```

Deschide pagina principală, înregistrează un membru și intră în „Gestiune”. Contul personal în MDL se creează la înregistrare. Formularul simplu și importul E2 folosesc primul cont accesibil în MDL, în ordinea ID-ului. În formularul E3 alegi explicit contul. Membrii gestionează datele conturilor lor. Administratorii pot modifica și utilizatori, categorii și cursuri valutare. SQLite rămâne disponibil pentru scenariul E2 când variabila BUGET_DSN lipsește. Datele SQLite existente rămân în fișierul original.

Exemplu de listă: `/gestiune/tranzactii?categorie=Alimente&sort=suma&ordine=desc&marime=1&pagina=2`. Ruta trece prin controllerul de gestiune, repository și vizualizarea din `views/gestiune.php`.

Pentru probe pregătește o bază MariaDB de test goală. Setează `BUGET_TEST_DSN`, `BUGET_TEST_USER` și `BUGET_TEST_PASSWORD` pentru acea bază. Rulează `php verificari/schema_e3.php`, apoi `php verificari/e3.php` cu Python 3 disponibil. Scenariul pornește serverul HTTP local, verifică toate cele șapte resurse și lasă datele de probă în baza de test. Rulează `composer audit --locked` pentru dependențele din fișierul lock.

## Protecții E4

Aplică și migrarea `database/migrations/004_limitare_login.sql` la actualizarea unei baze MariaDB existente. Pentru configurare locală, copiază `.env.example` în `.env` în rădăcina proiectului și completează valorile local. Variabilele de mediu ale serverului au prioritate. Păstrează doar `public/` ca rădăcină web.

Pe o bază de test, rulează `python verificari/audit_e4.py php` după instalarea PHP 8.4+ și Python 3. Testul verifică antetele, respingerea unui formular fără token CSRF și limita de cinci încercări de autentificare pentru aceeași adresă de e-mail și același IP într-un interval de zece minute. Rezultatele pe categorii sunt în [auditul E4](docs/audit-owasp-2025.md).

## API de buget și cursul EUR

Folosește o bază MariaDB de test cu migrările 001–005, PHP 8.4+ cu PDO MySQL, cURL și SimpleXML. Rulează `composer install` și pornește aplicația din rădăcina proiectului cu `php -S 127.0.0.1:8000 -t public public/index.php`. Înregistrează un utilizator. Dintr-un terminal cu aceeași configurație de bază de date rulează `php bin/token-api.php adresa@example.test` pentru adresa înregistrată. Comanda afișează o singură dată tokenul, valabil 24 de ore. În bază se păstrează amprenta lui. La publicare folosește HTTPS.

| Metodă și rută | Rezultat |
|---|---|
| GET /api/conturi | 200 cu lista conturilor membrului |
| GET /api/tranzactii | 200 cu lista filtrată și paginată |
| POST /api/tranzactii | 201, tranzacția nouă și antetul Location |
| GET /api/tranzactii/{id} | 200 cu tranzacția accesibilă |
| PATCH /api/tranzactii/{id} | 200 cu valorile actualizate |
| DELETE /api/tranzactii/{id} | 204, corp gol |
| GET /api/cursuri/EUR | 200 cu data publicației, moneda, nominalul și valoarea în MDL; 502 dacă sursa nu poate fi citită |

Trimite tokenul în antetul `Authorization: Bearer …`. Pentru POST și PATCH folosește JSON. Un token invalid primește 401. O tranzacție absentă sau inaccesibilă primește 404.

Importă [colecția Postman](postman/buget.postman_collection.json). Setează local variabilele `baseUrl`, `token`, `contId` (cont propriu în MDL) și `categorieId` (ID-ul categoriei Alimente). Rulează colecția pe rând. Testul salvează automat ID-ul cheltuielii create, modifică suma de la 80 la 85 MDL și șterge acea cheltuială. Păstrează tokenul doar ca valoare locală.

Deschide `/curs-bnm`, introdu tokenul și apasă „Afișează cursul”. Pagina citește API-ul prin fetch. Serviciul cere prin HTTPS publicația BNM pentru ziua din Chișinău și actualizează rândul pentru data publicată și EUR. Pentru comparație verifică data, nominalul și valoarea din publicația oficială.

## Verificarea E5 dintr-o clonă curată

În PowerShell, setează o parolă locală în variabila de mediu `BUGET_DB_PASSWORD` și pornește serviciile:

```powershell
$env:BUGET_DB_PASSWORD = Read-Host 'Parola bazei locale' -MaskInput
docker compose up --build -d
docker compose exec web composer verifica
```

Deschide http://localhost:8000. Pe un volum nou, MariaDB aplică automat migrările SQL în ordinea numelui. Un volum existent își păstrează datele. Pentru o probă separată folosește un nume de proiect Compose nou. Comanda de verificare rulează PHPUnit cu Xdebug pentru `src/Economie`, PHPStan la nivelul 3 și PHP_CodeSniffer pe codul aplicației și pe teste. Raportul Clover cu liniile executate se scrie în `var/acoperire.xml`.

Rezultate la 7 decembrie 2026, cu PHP 8.4.27 și MariaDB 11.8.9 pornite local: PHPUnit 12.5.47 — 22 teste, 22 aserțiuni, toate trecute. Xdebug 3.4.5 — 31 din 31 de linii executabile în cele șase fișiere din `src/Economie`; în Clover, fiecare element `line` indică numărul liniei și de câte ori a fost executată. PHPStan nivel 3 — zero erori. PHP_CodeSniffer — zero erori și 26 de avertismente (lungimea liniilor și declarații în fișiere care execută și instrucțiuni). Din cauza avertismentelor, ultima comandă din `composer verifica` a întors codul 2. `composer audit --locked` nu a găsit avize de securitate. `docker compose config -q` a trecut; pornirea serviciilor Docker a rămas neverificată deoarece motorul Docker nu a fost accesibil în mediul de test. Pentru proba Postman cu doi membri configurează și `tokenExtern` conform [verificării E4](docs/verificare-e4.md).

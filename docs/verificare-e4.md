# Verificarea E4 pe 7 decembrie 2026

Bază MariaDB 11.8.9 nouă, migrări 001–005, PHP 8.4.27. Cele două identități de probă sunt membri obișnuiți cu conturi personale distincte. Creează fiecare token cu `php bin/token-api.php email` după înregistrare. Păstrează valorile tokenurilor în mediul local Postman. Pentru Newman, setează în acel mediu `baseUrl`, `token` (proprietarul), `tokenExtern` (al doilea membru), `contId` (contul proprietarului) și `categorieId` (Alimente).

| Probă și comandă | Rezultatul cerut | Rezultatul obținut |
|---|---|---|
| `php verificari/schema_e3.php` și `php verificari/e3.php` pe baza de test | Migrări și integritate, CRUD pe șapte entități, rollback | Ambele au afișat OK. Cheia străină a refuzat contul inexistent (1452), iar totalul după rollback a rămas 100 MDL. |
| `python verificari/audit_e4.py php` | CSRF 403, nosniff, no-referrer și CSP frame-ancestors; după cinci parole greșite, 429 cu Retry-After între 1 și 600 s | OK pe SQLite și pe MariaDB. |
| `newman run postman/buget.postman_collection.json -e mediu-local.json` (la rulare, variabilele au fost transmise cu --env-var) | Proprietarul creează o cheltuială de 80 MDL. Celălalt membru încearcă PATCH la 85. Proprietarul recitește suma. | POST 201, PATCH extern 404, GET al proprietarului 200 cu 80 MDL. PATCH al proprietarului 200 cu 85 MDL, DELETE 204. Total: 10 cereri și 17 aserțiuni reușite. |
| GET /api/cursuri/EUR cu token; clic pe „Afișează cursul” în Chromium; citire XML oficial cu cURL pentru 07.12.2026 | Coincid data publicată, nominalul și valoarea | API, pagina cu fetch și XML: 7 decembrie 2026, nominal 1 EUR, 20,1287 MDL. Valoarea din 6 decembrie era 20,1307 MDL. |

Sursă pentru comparația valutară: [publicația BNM din 7 decembrie](https://www.bnm.md/en/official_exchange_rates?get_xml=1&date=07.12.2026).

# E3 — verificarea aplicației pe o bază goală

Cod de plecare: d7a46de647cfc3dc03bb8756af428b5c2e1c9025. Probe rulate pe 6 decembrie 2026 cu PHP 8.4.27 și MariaDB 11.8.9. Pentru reproducere, pregătește o bază dedicată conform README, cu drept de creare și ștergere a triggerului de test. Rulează `php verificari/schema_e3.php`, apoi `php verificari/e3.php`.

| Cerință | Dovadă | Rezultat |
|---|---|---|
| ER, migrări și chei străine | `docs/schema-er.md`, migrările 001–003, testul de schemă și catalogul information_schema | 9 tabele, 8 chei străine. O tranzacție cu un cont inexistent a fost refuzată cu 1452. |
| Relație mulți-la-mulți, JOIN și indecși | `membri_cont`, testul de schemă, SHOW INDEX pentru membri_cont și tranzactii | JOIN a întors cei doi membri așteptați. S-au confirmat cheia compusă, indicele invers și indicele pe cont și dată. |
| CRUD pe șapte entități | `verificari/scenariu_e3.py` prin `verificari/e3.php` | Creare, citire, actualizare și ștergere prin HTTP pentru utilizatori, conturi, categorii, tranzacții, bugete, obiective și cursuri valutare. |
| MVC și rută parametrizată | `public/index.php` → `GestiuneController::afiseaza` → `TranzactieRepository::lista` → `views/gestiune.php` | Scenariul a deschis fișa prin ID și a citit valorile din HTML. Fluxul E2 de autentificare păstrează logică procedurală în punctul de intrare. |
| PDO pregătit și drepturi | `interogare` în `src/conturi.php`, `ResursaRepository` și `TranzactieRepository` | Valorile cererii sunt legate la parametri. Un utilizator extern a primit 403 la modificare. |
| Filtrare, sortare și paginare | Lista de tranzacții, categoria Alimente, sumă descrescătoare, un rând pe pagină | Prima pagină a afișat 80 MDL și a doua 20 MDL. Cheltuiala Transport de 15 MDL a rămas în afara rezultatului. |
| Tranzacție SQL | `src/transfer.php`, trigger temporar și comparație între două exporturi în testul E3 | După inserarea de 11,11 MDL, triggerul a refuzat 22,22 MDL pe aceeași conexiune. HTTP 422, export identic, total 100 MDL. Triggerul se elimină în finally. |
| Clase și PHP 8.4 | `src/Model/TipTranzactie.php`, `Tranzactie.php`, interfața Repository, traitul Paginare și array_find în TranzactieRepository | Crearea și listarea tranzacțiilor au executat conversia enum, modelul cu ID readonly și sumă cu scriere privată, selecția coloanei permise și paginarea. |
| Namespace și PSR-4 | `composer dump-autoload -o --strict-psr` | Autoîncărcare generată cu succes. |
| PSR-12 | `phpcs --standard=PSR12 --report=summary src public views verificari bin` | 0 erori, 23 avertismente. Avertismentele de stil rămân deschise. |
| Dependențe | `composer install`, apoi `composer audit --locked` | Instalare reușită. Auditul a ieșit cu codul 1 și mesajul că nu există pachete instalate. Fișierul lock nu conține pachete terțe. |

Testul anterior respingea o sumă negativă la validarea formularului. Proba adăugată trece două sume valide de acea verificare și urmărește efectul erorii de scriere asupra întregului lot. Testul HTTP E2 a trecut separat pe SQLite.

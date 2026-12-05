# Schema bugetului familial

Schema E3 pornește de la o bază MariaDB goală. Aplicația E2 folosește SQLite. Aceste migrări pregătesc tabelele pentru integrarea E3.

```mermaid
erDiagram
    utilizatori ||--o{ membri_cont : participa
    conturi ||--o{ membri_cont : are
    utilizatori ||--o{ tokenuri : primeste
    conturi ||--o{ tranzactii : inregistreaza
    categorii ||--o{ tranzactii : grupeaza
    conturi ||--o{ bugete : planifica
    categorii ||--o{ bugete : delimiteaza
    conturi ||--o{ obiective : finanteaza
    utilizatori {
        bigint id PK
        varchar email UK
    }
    conturi {
        bigint id PK
        char moneda
        decimal sold_initial
    }
    membri_cont {
        bigint cont_id PK,FK
        bigint utilizator_id PK,FK
    }
    tokenuri {
        char amprenta PK
        bigint utilizator FK
    }
    categorii {
        bigint id PK
        varchar nume UK
    }
    tranzactii {
        bigint id PK
        bigint cont_id FK
        bigint categorie_id FK
        decimal suma
        date data
    }
    bugete {
        bigint id PK
        bigint cont_id FK
        bigint categorie_id FK
        date luna
        decimal plafon
    }
    obiective {
        bigint id PK
        bigint cont_id FK
        decimal tinta
        decimal economisit
    }
    cursuri_valutare {
        bigint id PK
        date data
        char moneda
        int nominal
        decimal curs_mdl
    }
```

Un rând în `membri_cont` dă unui utilizator acces la un cont. Cheia primară compusă împiedică înscrierea de două ori a aceleiași persoane. Ana și Ion pot împărți contul familiei și pot avea câte un cont personal. Indicele invers permite căutarea conturilor unui utilizator.

Sumele din tranzacții sunt pozitive și exprimate în moneda contului. Tipul operației stabilește dacă soldul crește sau scade. Indicele `idx_tranzactii_cont_data (cont_id, data)` ajută la afișarea extrasului lunar. Pentru un cont și o categorie se admite un singur buget pe lună. Data bugetului este prima zi a lunii. Cursurile sunt un catalog zilnic independent: perechea dată–monedă este unică, iar cursul indică valoarea în MDL pentru nominalul publicat.

## Aplicare și verificare

Creează o bază de test goală în MariaDB. Instalează extensia PHP `pdo_mysql`. În linia de comandă Windows, setează conexiunea pentru utilizatorul tău de test:

```bat
set "BUGET_TEST_DSN=mysql:host=127.0.0.1;dbname=buget_test;charset=utf8mb4"
set "BUGET_TEST_USER=student"
set "BUGET_TEST_PASSWORD=parola-locala"
php verificari/schema_e3.php
```

Scriptul aplică în ordine [001_conturi.sql](../database/migrations/001_conturi.sql) și [002_economie.sql](../database/migrations/002_economie.sql). Creează date temporare într-o tranzacție și verifică lista membrilor prin JOIN. Înregistrează o cheltuială de 80 MDL în contul comun, apoi încearcă aceeași sumă cu un cont inexistent. Verificarea cere eroarea MariaDB 1452 și încheie tranzacția cu rollback. Tabelele rămân disponibile pentru inspecție. Rezultatul așteptat este `OK`. [Test PHP](../verificari/schema_e3.php)

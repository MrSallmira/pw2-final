# Bugetul familial · verificarea E1 și planul pentru E2

Situația la 4 decembrie 2026, înaintea acestei publicații, pe [main la d0ee6c8](https://github.com/MrSallmira/pw2-final/tree/d0ee6c8f6f47c7c36680cbf9b5826464ea83cfb9). Repere din planul de Programare Web II: secțiunea 1, tabelul și sarcinile detaliate din secțiunea 2, capitolele 1–2 din tabelul raportului și fișa temei 1. E1 acoperă săptămânile 1–4 și are ponderea de 10%.

| Cerință | Dovadă | Ce lipsește |
|---|---|---|
| Alegerea temei și confirmarea profesorului | Tema 1, Gestiunea bugetului familial, disciplina Economie. Funcțiile și exemplele de mai jos tratează această temă. | Confirmarea profesorului: de confirmat. |
| Analiza domeniului și a 2–3 aplicații | [Comparația dintre Actual Budget și YNAB](analiza-aplicatii.md), [scenariile familiei](cerinte.md) și formulele de mai jos. | Integrarea analizei în capitolul 1 al raportului final. |
| Actori, roluri, cerințe funcționale și nefuncționale | [Cerințele existente](cerinte.md) acoperă salariul, alimentele și bicicleta. Tabelele de mai jos completează specificația cu rolurile, bugetul lunar, controlul accesului și rezultatele așteptate. | De realizat diagrama cazurilor de utilizare pentru capitolul 2. |
| Git inițializat, README, minimum 20 de commituri pe parcursul semestrului | [README](../README.md) și [istoricul până la verificare](https://github.com/MrSallmira/pw2-final/commits/d0ee6c8f6f47c7c36680cbf9b5826464ea83cfb9/). Sunt 21 de commituri în total, din 28 noiembrie până la 3 decembrie inclusiv. | Pragul numeric este atins. Intervalul observat acoperă șase zile. Lipsesc dovezi privind lucrul distribuit pe semestru și verificările la laborator. |
| PHP 8.4+, configurarea php.ini și Composer | [composer.json](../composer.json) cere PHP ≥8.4 și definește comanda de verificare. [README](../README.md) arată verificarea versiunii și interpretarea rezultatului pentru php.ini. Verificările de mai jos au rulat cu PHP 8.4.28. | De consemnat configurația efectivă de pe calculatorul studentului. În exemplul din README, PHP rulează fără php.ini încărcat. PHP 8.5 este recomandat. |
| Venituri, cheltuieli pe categorii, bugete lunare, obiective | Exemple executabile pentru [venituri](../verificari/venit.php), [cheltuieli și bugete](../verificari/buget_alimente.php) și [obiective](../verificari/obiectiv_economisire.php). | Formularele, accesul pe roluri și salvarea persistentă urmează în E2–E3. |
| Dobândă compusă, funcție independentă și exemplu | [dobanda.php](../src/Economie/dobanda.php). Cu capitalizare anuală, soldul este capital × (1 + procent/100) la puterea numărului de ani. Pentru 1 000 MDL, 10% și doi ani rezultă 1 210 MDL. [Tabel anual](../README.md). | De inclus în raport și în testele PHPUnit din E5. |
| Inflația cheltuielilor pentru același coș | [inflatie.php](../src/Economie/inflatie.php) și [exemplu](../verificari/inflatie.php). Se păstrează cantitățile și se compară costurile: 100 × (cost nou − cost vechi) / cost vechi, pentru cost vechi pozitiv. De la 100 la 125 MDL rezultă +25%, iar de la 125 la 100 rezultă −20%. | De inclus în raport și în testele PHPUnit. |
| Prognoza soldului prin medie mobilă | [prognoza.php](../src/Economie/prognoza.php). Media ultimelor trei solduri lunare este (1 200 + 1 500 + 1 800) / 3 = 1 500 MDL. Soldul anterior de 900 MDL rămâne în afara ferestrei. | De inclus în raport și în testele PHPUnit. |

## Cazuri de utilizare pentru familie

Model propus: membrul lucrează cu datele propriei familii. Administratorul familiei poate gestiona și bugetele sau drepturile membrilor. Vizitatorul poate începe înregistrarea sau autentificarea. Restricțiile se verifică pe server.

| Cine și ce face | Pași și rezultat la succes | Ce se întâmplă la eroare |
|---|---|---|
| Membrul înregistrează salariul | Alege contul cu 1 200 MDL, introduce 6 000 MDL și salvează. Soldul devine 7 200 MDL; celelalte conturi își păstrează soldul. | Contul inexistent sau inaccesibil este respins. Soldurile rămân intacte. |
| Membrul adaugă o cheltuială | Alege „Alimente”, data și suma de 80 MDL. Dintr-un buget disponibil de 500 MDL rămân 420 MDL. Reîncărcarea paginii păstrează o singură tranzacție. | Dacă suma lipsește, apare eroarea lângă câmp. Categoria și data rămân completate. |
| Administratorul stabilește bugetul lunar | Alege luna, categoria și plafonul de 500 MDL. Membrul consultă plafonul, totalul cheltuit și diferența pentru aceeași lună și categorie. | La sumă negativă sau acces fără drept, plafonul anterior se păstrează. |
| Membrul economisește pentru bicicletă | Alege ținta de 3 000 MDL și adaugă 200 MDL la cei 800 existenți. Vede 1 000 MDL economisiți și încă 2 000 MDL de strâns. | O contribuție negativă este respinsă; progresul rămâne cel anterior. |

## Fluxuri propuse pentru E2

| Actor și flux | Pași și rezultat așteptat | Cum verific eroarea |
|---|---|---|
| Vizitator · înregistrare | Introduce e-mailul și parola. Serverul validează și creează un cont de membru, cu parola stocată prin password_hash. | E-mailul invalid primește mesaj la câmp. Parola rămâne goală la reafișare. |
| Membru sau administrator · intrare și ieșire | La autentificare se verifică parola, se regenerează identificatorul sesiunii și se aplică drepturile rolului. Opțional, „ține-mă minte” folosește un token aleator, cu expirare, amprentă în baza de date și cookie protejat. La ieșire se revocă tokenul și se închide sesiunea. | O parolă greșită lasă pagina privată inaccesibilă. După logout, fostul token nu redeschide pagina. Membrul obișnuit nu poate administra roluri. |
| Membru · formulare | Completează câmpurile și trimite POST. Serverul validează cu filter_var și regulile domeniului. La succes răspunde cu 303 către pagina rezultatului, afișată prin GET. Valorile text afișate în HTML sunt escapate cu htmlspecialchars. | La date invalide se arată erori pe câmpuri, se repopulează valorile permise și se păstrează soldul. Se poate repeta exemplul de 80 MDL de mai sus. |
| Administrator · încărcare și import | Alege un fișier JSON cu tranzacții. Serverul verifică dimensiunea și tipul MIME, atribuie un nume nou și îl stochează în afara webroot. Validează structura și drepturile asupra conturilor înainte de salvare. La succes afișează numărul de tranzacții importate. | Un fișier prea mare, un tip neacceptat sau un rând invalid produce un mesaj clar. Importul trebuie să lase datele intacte la eșec. |
| Membru · export | Alege luna și descarcă tranzacțiile autorizate în JSON. Compară numărul și totalul din fișier cu lista lunii. | O cerere pentru datele altei familii este refuzată fără divulgarea tranzacțiilor. |
| Administrator · tratarea erorilor la import | La un fișier invalid se ridică o excepție proprie. Blocul catch înregistrează cauza în jurnal și arată utilizatorului un mesaj scurt. În finally se eliberează resursele temporare. | După un import respins, verifică mesajul, intrarea din jurnal și curățarea fișierului temporar. Jurnalul trebuie să excludă parole și tokenuri. |

## Reproducerea exemplelor E1

Din rădăcina proiectului, `composer verifica-buget` rulează cele trei exemple pentru salariu, alimente și bicicletă. Exemplul pentru inflație se rulează separat cu `php verificari/inflatie.php`. Fiecare script afișează `OK` la succes. Exemplele E1 validează calculele în terminal. Scenariile web E2 de mai sus sunt criterii pentru următoarea implementare.

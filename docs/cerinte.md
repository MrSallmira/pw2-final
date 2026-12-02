# Cerințe pentru gestiunea bugetului familial

## Înregistrez o cheltuială

Un membru autentificat al familiei vrea să vadă cât mai poate cheltui pe alimente în luna curentă. În exemplul de mai jos, familia a stabilit un buget de 500 MDL pentru alimente în noiembrie și nu a înregistrat încă nicio cumpărătură în această categorie.

1. Membrul deschide formularul pentru o cheltuială nouă.
2. Introduce suma de 120 MDL și data cumpărăturii, 12 noiembrie 2026. Alege categoria „Alimente” și salvează.
3. Aplicația confirmă salvarea și afișează cumpărătura în lista de cheltuieli pentru noiembrie.
4. În bugetul lunii, membrul vede 500 MDL alocați, 120 MDL cheltuiți și **380 MDL disponibili** la „Alimente”.

Suma disponibilă se obține scăzând din buget toate cheltuielile familiei din categoria și luna selectate. Pentru a verifica exemplul din terminal, rulează `php verificari/buget_alimente.php` din directorul proiectului.

## Pun bani deoparte pentru un obiectiv

Un membru autentificat al familiei înregistrează o contribuție la un obiectiv de economisire. În acest exemplu, familia vrea să cumpere o bicicletă de 3 000 MDL și a strâns deja 800 MDL.

1. Membrul deschide lista de obiective și alege „Bicicletă”.
2. Selectează „Adaugă o contribuție”, introduce 200 MDL în câmpul „Sumă” și salvează.
3. După salvare, pagina obiectivului trebuie să arate **1 000 MDL economisiți** (800 + 200) și **2 000 MDL de strâns** (3 000 − 1 000).

Pentru a verifica aceste sume, rulează `php verificari/obiectiv_economisire.php` din directorul proiectului.

## Înregistrez un venit

Un membru autentificat al familiei înregistrează salariul în contul în care a primit banii.

1. Membrul deschide formularul „Venit nou”. Din lista conturilor familiei alege „Cont curent”, cu soldul inițial de 1 200 MDL.
2. În câmpul „Sursă” scrie „Salariu”, la „Data încasării” alege 2 decembrie 2026, iar la „Sumă” introduce 6 000 MDL.
3. Salvează venitul și deschide istoricul contului. Acolo trebuie să apară o singură încasare de 6 000 MDL cu sursa și data introduse.
4. Verifică soldul contului după salvare. Cei 1 200 MDL inițiali plus salariul de 6 000 MDL dau **7 200 MDL**.

Calculul din exemplu se poate verifica din directorul proiectului cu `php verificari/venit.php`.

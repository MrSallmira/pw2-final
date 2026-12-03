# Cum gestionează o familie banii în Actual Budget și YNAB

| Situație | Actual Budget (buget pe plicuri) | YNAB |
|---|---|---|
| Cum înregistrez salariul de 6 000 MDL? | Deschid contul în care am primit salariul, adaug o tranzacție de încasare și aleg o categorie de venit. Suma devine disponibilă pentru buget. [Registrul contului](https://actualbudget.org/docs/tour/accounts/) · [Venituri](https://actualbudget.org/docs/budgeting/#income) | Înregistrez salariul în contul în care au intrat banii și aleg categoria „Ready to Assign”. Apoi pot împărți suma între categoriile familiei. [Înregistrarea venitului](https://support.ynab.com/en_us/getting-out-of-overdraft-in-ynab-a-guide-B1blkysC9) |
| Cum pun deoparte 500 MDL pentru alimente luna aceasta? | În bugetul lunii aleg rândul „Alimente” și introduc 500 în coloana „Budgeted”. După o cumpărătură încadrată la alimente, verific suma disponibilă în „Balance”. [Bugetul lunar](https://actualbudget.org/docs/budgeting/) | În planul lunii aleg categoria pentru alimente și îi aloc 500 din „Ready to Assign”. Verific suma disponibilă în categorie înainte de următoarea cumpărătură. [Alocarea banilor](https://support.ynab.com/en_us/assigning-your-money-a-guide-SypgkrNJi) |
| Cum urmăresc economiile pentru o bicicletă de 3 000 MDL? | Creez categoria „Bicicletă” și îi aloc bani pe măsură ce economisesc. Soldul pozitiv al categoriei se reportează. Îl compar cu prețul bicicletei. [Categorii](https://actualbudget.org/docs/budgeting/categories/) · [Economii și reportare](https://actualbudget.org/docs/budgeting/) | Aleg categoria „Bicicletă” și creez o țintă de 3 000 MDL cu data la care vreau să cumpăr bicicleta. YNAB îmi arată cât să pun deoparte până atunci. [Configurarea țintei](https://support.ynab.com/how-to-use-targets-rk5kkI9ks) · [Urmărirea obiectivului](https://www.ynab.com/features/goal-tracking) |

## Verificări în proiect

Din directorul proiectului se pot rula cele trei exemple:

- `php verificari/venit.php` verifică dacă salariul de 6 000 MDL ridică soldul contului de la 1 200 la 7 200 MDL.
- `php verificari/buget_alimente.php` verifică dacă din bugetul de 500 MDL rămân 380 MDL după o cumpărătură de 120 MDL.
- `php verificari/obiectiv_economisire.php` verifică dacă, după o contribuție de 200 MDL la cei 800 MDL strânși, mai sunt de economisit 2 000 MDL pentru bicicletă.

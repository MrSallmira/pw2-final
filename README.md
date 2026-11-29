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

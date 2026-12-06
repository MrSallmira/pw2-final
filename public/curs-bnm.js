const rezultat = document.querySelector('#rezultat');
document.querySelector('#citeste').addEventListener('click', async () => {
    rezultat.textContent = 'Se încarcă…';
    try {
        const raspuns = await fetch('/api/cursuri/EUR', {
            headers: {Authorization: 'Bearer ' + document.querySelector('#token').value.trim()}
        });
        const curs = await raspuns.json();
        if (!raspuns.ok) throw new Error(curs.eroare);
        rezultat.textContent = curs.data + ' · ' + curs.nominal + ' ' + curs.moneda + ' = ' + curs.curs_mdl + ' MDL';
    } catch (eroare) {
        rezultat.textContent = eroare.message || 'Cursul este indisponibil.';
    }
});

"""Scenariu HTTP E3 într-o bază MariaDB dedicată testelor."""
import json
from pathlib import Path
import re
import socket
import subprocess
import sys
import tempfile
import os
import time

from scenariu_e2 import Browser, verifica

php, prefix, parola, cont, alimente, transport = sys.argv[1:]
root = Path(__file__).resolve().parents[1]


def sesiune(url, rol):
    browser = Browser(url)
    browser.cere('login')
    cod, _ = browser.cere('login', {'email': f'{rol}.{prefix}@example.test', 'parola': parola})
    verifica(cod == 303, 'autentificare ' + rol)
    browser.cere('buget')
    return browser


def cerere(browser, cale, date=None, cod=200):
    status, pagina = browser.cere('gestiune/' + cale, date)
    verifica(status == cod, f'{cale}: {status}, așteptat {cod}')
    return pagina


def scenariu(url):
    admin, membru, extern = [sesiune(url, rol) for rol in ('admin', 'membru', 'extern')]
    for resursa, date, camp, schimbat in [
        ('utilizatori', dict(email=f'nou.{prefix}@example.test', parola=parola, rol='membru'), 'email', f'alt.{prefix}@example.test'),
        ('conturi', dict(nume=prefix, moneda='MDL', sold_initial='0'), 'nume', prefix + '-alt'),
        ('categorii', dict(nume=prefix), 'nume', prefix + '-alt'),
        ('bugete', dict(cont_id=cont, categorie_id=alimente, luna='2026-12-01', plafon='300'), 'plafon', '400'),
        ('obiective', dict(cont_id=cont, nume=prefix, tinta='500', economisit='20'), 'nume', prefix + '-alt'),
        ('cursuri_valutare', dict(data='2026-12-05', moneda='EUR', nominal='1', curs_mdl='20'), 'curs_mdl', '21'),
        ('tranzactii', dict(cont_id=cont, categorie_id=transport, tip='venit', data='2026-12-05', suma='5'), 'suma', '6'),
    ]:
        pagina = cerere(admin, resursa + '?marime=100')
        vechi = set(re.findall(r'href="(/gestiune/[^"]+/\d+)"', pagina))
        cerere(admin, resursa, date, 303)
        pagina = cerere(admin, resursa + '?marime=100')
        nou, = set(re.findall(r'href="(/gestiune/[^"]+/\d+)"', pagina)) - vechi
        ruta = nou.removeprefix('/gestiune/')
        cerere(admin, ruta, dict(date, **{camp: schimbat}), 303)
        verifica(schimbat in cerere(admin, ruta), 'modificare ' + resursa)
        cerere(admin, ruta, {'actiune': 'sterge'}, 303)
        cerere(admin, ruta, cod=403)

    model = dict(cont_id=cont, tip='cheltuiala', data='2026-12-05')
    for suma, categorie in [('80', alimente), ('20', alimente), ('15', transport)]:
        cerere(admin, 'tranzactii', dict(model, suma=suma, categorie_id=categorie), 303)
    filtre = 'tranzactii?categorie=Alimente&sort=suma&ordine=desc&marime=1&pagina='
    for pagina, suma in [('1', '80.00'), ('2', '20.00')]:
        corp = cerere(membru, filtre + pagina)
        verifica(re.findall(r'<td>(\d+\.\d\d)</td>', corp) == [suma], 'filtrare și paginare')
    ruta = re.search(r'href="/gestiune/(tranzactii/\d+)"', corp)[1]
    cerere(extern, ruta, dict(model, categorie_id=alimente, suma='50'), 403)
    admin.cere('admin')
    rand = dict(categorie='Alimente', data='2026-12-05', suma='10')
    status, _ = admin.cere('admin', fisier=json.dumps([rand, dict(rand, suma='-1')]).encode())
    verifica(status == 422, 'import invalid')
    total = sum(float(r['suma']) for r in json.loads(admin.cere('export')[1]) if r['categorie'] == 'Alimente')
    verifica(total == 100, 'total după import')
    inainte = json.loads(admin.cere('export')[1])
    lot = [dict(rand, suma='11.11'), dict(rand, suma='22.22')]
    status, corp = admin.cere('admin', fisier=json.dumps(lot).encode())
    verifica(status == 422 and 'Importul nu a putut fi efectuat.' in corp, 'refuz la scriere în MariaDB')
    status, corp = admin.cere('export')
    verifica(status == 200 and json.loads(corp) == inainte, 'rollback integral după a doua inserare')
    print('Rollback SQL confirmat: export identic, total Alimente 100 MDL.')
    print('OK: CRUD 7 entități, pagini 80/20 MDL, acces extern respins, total după import 100 MDL.')


with tempfile.TemporaryDirectory() as work:
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        host = '127.0.0.1:' + str(sock.getsockname()[1])
    server = subprocess.Popen([php, '-S', host, '-t', 'public', 'public/index.php'], cwd=root,
                              env=dict(os.environ, BUGET_DATE=work), stderr=subprocess.DEVNULL)
    try:
        for _ in range(100):
            try:
                with socket.create_connection(('127.0.0.1', int(host.split(':')[1])), timeout=.1):
                    break
            except OSError:
                time.sleep(.03)
        scenariu('http://' + host + '/')
    finally:
        server.terminate()
        server.wait(timeout=10)

"""Test HTTP pentru mediul local; folosește doar biblioteca standard Python."""
import http.cookiejar
import json
import os
from pathlib import Path
import re
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request


class FaraRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


def verifica(conditie, mesaj):
    if not conditie:
        raise RuntimeError(mesaj)


class Browser:
    def __init__(self, url):
        self.url = url
        self.cookies = http.cookiejar.CookieJar()
        self.client = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.cookies), FaraRedirect())
        self.token = ''

    def cere(self, pagina, campuri=None, fisier=None):
        headers = {}
        body = None
        if fisier is not None:
            boundary = 'bugetTestPart'
            body = (f'--{boundary}\r\nContent-Disposition: form-data; name="csrf"\r\n\r\n'
                    f'{self.token}\r\n--{boundary}\r\nContent-Disposition: form-data; '
                    'name="fisier"; filename="date.json"\r\nContent-Type: application/json\r\n\r\n'
                    ).encode() + fisier + f'\r\n--{boundary}--\r\n'.encode()
            headers['Content-Type'] = 'multipart/form-data; boundary=' + boundary
        elif campuri is not None:
            body = urllib.parse.urlencode(dict(campuri, csrf=self.token)).encode()
        req = urllib.request.Request(self.url + (pagina if pagina.startswith('gestiune/') else '?p=' + pagina), data=body, headers=headers)
        try:
            response = self.client.open(req, timeout=8)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            self.antete = response.headers
            s = response.read().decode()
            m = re.search(r'name="csrf" value="([a-f0-9]+)"', s)
            if m:
                self.token = m[1]
            return response.status, s


def flux(url, php, root, env, complet):
    b = Browser(url)
    b.cere('inregistrare')
    cont = {'email': 'membru@example.test', 'parola': 'Exemplu-test-84'}
    verifica(b.cere('inregistrare', cont)[0] == 303, 'înregistrare')
    b.cere('login')
    verifica(b.cere('login', dict(cont, retine='on'))[0] == 303, 'autentificare')
    b.cere('buget')
    verifica(b.cere('admin')[0] == 403, 'restricție administrator')
    model = {'categorie': 'Alimente', 'data': '2026-12-04', 'suma': ''}
    cod, pagina = b.cere('buget', model)
    verifica(cod == 422 and 'Introdu o sumă' in pagina and 'selected>Alimente' in pagina
             and model['data'] in pagina, 'validare și repopulare')
    verifica(b.cere('buget', dict(model, suma='80'))[0] == 303, 'redirecționare după salvare')
    for _ in range(2):
        verifica(b.cere('buget')[1].count('80.00 MDL</li>') == 1, 'reîncărcare fără dublare')
    for cookie in list(b.cookies):
        if cookie.name == 'PHPSESSID':
            b.cookies.clear(cookie.domain, cookie.path, cookie.name)
    verifica(b.cere('buget')[0] == 200, 'reluarea sesiunii prin token')
    retinut = next(c for c in b.cookies if c.name == 'buget_token')
    verifica(b.cere('logout', {})[0] == 303, 'deconectare')
    b.cookies.clear()
    b.cookies.set_cookie(retinut)
    verifica(b.cere('buget')[0] == 303, 'revocarea tokenului')
    if complet:
        verifica_fisiere(b, php, root, env)
    print('OK')


def ruleaza(php, root, complet=True, scenariu=flux):
    with tempfile.TemporaryDirectory() as work:
        env = dict(os.environ, BUGET_DATE=str(Path(work) / 'date'))
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            port = sock.getsockname()[1]
        host = f'127.0.0.1:{port}'
        server = subprocess.Popen([php, '-S', host, '-t', str(root / 'public')],
                                  env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        try:
            for _ in range(100):
                try:
                    with socket.create_connection(('127.0.0.1', port), timeout=.1):
                        break
                except OSError:
                    time.sleep(.03)
            scenariu('http://' + host + '/', php, root, env, complet)
        finally:
            server.terminate()
            server.wait(timeout=10)


def verifica_fisiere(b, php, root, env):
    cont = {'email': 'admin@example.test', 'parola': 'Cont-test-2026'}
    b.cere('inregistrare')
    verifica(b.cere('inregistrare', cont)[0] == 303, 'cont pentru administrator')
    subprocess.run([php, str(root / 'bin/administrator.php'), cont['email']], env=env, check=True)
    b.cere('login')
    verifica(b.cere('login', cont)[0] == 303, 'autentificare administrator')
    verifica(b.cere('admin')[0] == 200, 'acces administrator')
    verifica(json.loads(b.cere('export')[1]) == [], 'izolarea cheltuielilor între conturi')
    rand = {'categorie': 'Alimente', 'data': '2026-12-04', 'suma': '80.00'}
    lista = [rand, dict(rand, suma='20.00')]
    verifica(b.cere('admin', fisier=json.dumps(lista).encode())[0] == 303, 'import valid')
    verifica('Cheltuieli importate: 2' in b.cere('admin')[1], 'confirmarea importului')
    verifica(json.loads(b.cere('export')[1]) == lista, 'două cheltuieli, total 100 MDL')
    date = Path(env['BUGET_DATE'])
    jurnal = date / 'erori.log'
    for continut, mesaj in [
        (json.dumps([rand, dict(rand, suma='-1')]).encode(), 'rândul 2'),
        (b' ' * 65537, '64 KiB'),
        (b'%PDF-1.4\n%document', 'Tip de fișier'),
        (b'[{"categorie": "Alimente", "data": ', 'Importul nu a putut'),
    ]:
        marime = jurnal.stat().st_size if jurnal.exists() else 0
        cod, pagina = b.cere('admin', fisier=continut)
        verifica(cod == 422 and mesaj in pagina, mesaj)
        verifica(jurnal.stat().st_size > marime, 'jurnalizarea erorii')
        verifica(not list(date.glob('import-*')), 'ștergerea fișierului temporar')
        verifica(json.loads(b.cere('export')[1]) == lista, 'import respins integral')


if __name__ == '__main__':
    ruleaza(sys.argv[1], Path(__file__).resolve().parents[1])

"""Verificări defensive pe un server local de test."""
import sys
from pathlib import Path
from scenariu_e2 import Browser, ruleaza, verifica


def audit(url, php, root, env, complet):
    b = Browser(url)
    cod, _ = b.cere('login')
    verifica(cod == 200, 'formular login')
    for antet, valoare in [('X-Content-Type-Options', 'nosniff'), ('Referrer-Policy', 'no-referrer'),
                           ('Content-Security-Policy', "frame-ancestors 'none'")]:
        verifica(valoare in b.antete.get(antet, ''), antet)
    campuri = dict(email='audit@example.test', parola='ExempluAudit2026')
    b.token = ''
    verifica(b.cere('login', campuri)[0] == 403, 'CSRF')
    b.cere('login')
    for _ in range(5):
        verifica(b.cere('login', campuri)[0] == 422, 'verificare autentificare')
    verifica(b.cere('login', campuri)[0] == 429, 'limitare')
    verifica(1 <= int(b.antete['Retry-After']) <= 600, 'interval de așteptare')
    print('OK: trei antete, CSRF 403, limitare 429 și Retry-After.')


if __name__ == '__main__':
    ruleaza(sys.argv[1], Path(__file__).resolve().parents[1], scenariu=audit)

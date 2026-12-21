"""Religion-Lehrpläne: Zuordnung eines Stufenstands zu Schulart, Schulstufe und Klasse (zu gen_religion.py)."""

# ------------------------------------------------------------------------------------------------ Ziele
def stufe_schulart(n, sek1='Mittelschule', sek2='Schulen der Sekundarstufe II'):
    if n <= 4:
        return 'Volksschule', n, n
    if n <= 8:
        return sek1, n, n - 4
    return sek2, n, None


def ziel_schulstufe(sek1='Mittelschule', sek2='Schulen der Sekundarstufe II', schulart=None, klasse_ab9=False):
    def f(st):
        s = st.get('schulstufe')
        if not s:
            return None
        sem = st.get('semester')
        x = {'semester': sem[0]} if sem and len(sem) == 1 else ({'semester_spanne': sem} if sem else {})
        if len(s) == 1:
            sa, n, k = stufe_schulart(s[0], sek1, sek2)
            if klasse_ab9 and n >= 9:
                k = n - 8
            return schulart or sa, n, k, x
        arten = {stufe_schulart(n, sek1, sek2)[0] for n in s}
        sa = schulart or (arten.pop() if len(arten) == 1 else ' bzw. '.join(dict.fromkeys(stufe_schulart(n, sek1, sek2)[0] for n in s)))
        x['schulstufen'] = s
        return sa, None, None, x
    return f


def ziel_klasse(schulart, offset):
    """Klasse n → schulstufe n+offset (MS/AHS-Unterstufe 4, AHS-Oberstufe 4: 5. Klasse = 9. Schulstufe)."""
    def f(st):
        k = st.get('klasse') or st.get('jahrgang')
        if not k:
            return None
        sem = st.get('semester')
        x = {'semester': sem[0]} if sem and len(sem) == 1 else ({'semester_spanne': sem} if sem else {})
        if len(k) == 1:
            return schulart, k[0] + offset, k[0], x
        x['schulstufen'] = [n + offset for n in k]
        return schulart, None, None, x
    return f


def ziel_jahrgang(schulart, offset=8, nur_semester=False):
    """BHS/BMS: Jahrgang bzw. Klasse n → schulstufe n+8; reines Semester s → Jahrgang (s+1)//2."""
    def f(st):
        k = st.get('jahrgang') or st.get('klasse')
        sem = st.get('semester')
        if not k and sem:
            ks = sorted({(s + 1) // 2 for s in sem})
            k = ks
        if not k:
            return None
        x = {'semester': sem[0]} if sem and len(sem) == 1 else ({'semester_spanne': sem} if sem else {})
        if len(k) == 1:
            return schulart, k[0] + offset, k[0], x
        x['schulstufen'] = [n + offset for n in k]
        return schulart, None, None, x
    return f


def ziel_kolleg(schulart, sonderform):
    def f(st):
        sem = st.get('semester')
        if not sem:
            return None
        x = {'sonderform': sonderform}
        if len(sem) == 1:
            x['semester'] = sem[0]
        else:
            x['semester_spanne'] = sem
        return schulart, None, None, x
    return f


def ziel_fest(schulart, schulstufe, klasse=None, **extra):
    return lambda st: (schulart, schulstufe, klasse, dict(extra))

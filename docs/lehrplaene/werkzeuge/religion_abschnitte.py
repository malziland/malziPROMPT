"""Religion: Lehrpläne, die als Abschnitt eines Hauptlehrplans kundgemacht sind, und Verweise im Protokoll (zu gen_religion.py)."""
import re
import basis_ergaenzung as B
from religion_ziele import ziel_klasse
from religion_kern import erfassen, NUR, Q, KATH, EVANG


# Religionslehrpläne, die als Abschnitt eines Hauptlehrplans kundgemacht sind (OGD-Titelsuche „Religionsunterricht“).
# Erfasst nur, wo der Abschnitt eigenen Lehrstoff enthält; reine Verweise auf eine Bekanntmachung stehen im Protokoll.
def bereich(L, von, bis, ab=0):
    a = next(i for i in range(ab, len(L)) if re.search(von, L[i]))
    b = next(i for i in range(a + 1, len(L)) if re.search(bis, L[i]))
    return a, b


if not NUR or '10008568' in NUR:
    L = B.zeilen(Q, '10008568')
    a, b = bereich(L, r'^## \[UeberschrG1\] d\) ISRAELITISCHER RELIGIONSUNTERRICHT', r'^## \[UeberschrG1\] e\) ')
    erfassen('10008568', 'israelitisch', 'Anlage A', dict(
        start=r'^Lehrstoffverteilung', ziel=ziel_klasse('AHS', 4),
        gilt_fuer='Lehrplan der allgemeinbildenden höheren Schule, Siebenter Teil, d) Israelitischer Religionsunterricht',
        hinweis=('Teil des AHS-Lehrplans (BGBl. Nr. 88/1985); Mittelschule und Volksschule verweisen auf diese Bekanntmachung. '
                 'Die Lehrstoffverteilung gilt laut Lehrplan in vollem Ausmaß nur bei klassenweisem Unterricht. Die Fassung '
                 'BGBl. II Nr. 323/2026 (ab 01.09.2027) verweist stattdessen auf den mit BGBl. II Nr. 1/2023 bekanntgemachten Lehrplan.')),
        L=L, a=a, b=b, titel='')
if not NUR or '10009845' in NUR:
    L = B.zeilen(Q, '10009845')
    SPORT = 'Lehrgang zur Ausbildung von Sportlehrerinnen und Sportlehrern'
    ziel_sport = lambda st: (SPORT, None, None, dict({'sonderform': 'Lehrgang'},
                                                      **({'semester': st['semester'][0]} if st.get('semester') else {})))
    a, b = bereich(L, r'^## \[UeberschrArt\] a\) Katholischer Religionsunterricht', r'^## \[UeberschrArt\] b\) ')
    erfassen('10009845', KATH, 'Anlage A.1', dict(modus='saetze', ziel=ziel_sport,
             gilt_fuer=SPORT + ', IV. Lehrpläne für den Religionsunterricht, a) Katholischer Religionsunterricht',
             hinweis='Die übrigen Lehrgänge dieser Verordnung (Anlagen A.2 bis C.21) wenden diesen Lehrplan sinngemäß an oder verweisen darauf.'),
             L=L, a=a, b=b, titel='')
    a, b = bereich(L, r'^## \[UeberschrArt\] b\) Evangelischer Religionsunterricht', r'^## \[UeberschrG1\] V\. ', a)
    erfassen('10009845', EVANG, 'Anlage A.1', dict(modus='saetze', ziel=ziel_sport,
             gilt_fuer=SPORT + ', IV. Lehrpläne für den Religionsunterricht, b) Evangelischer Religionsunterricht',
             hinweis='Die übrigen Lehrgänge dieser Verordnung (Anlagen A.2 bis C.21) verweisen auf diesen Lehrplan.'),
             L=L, a=a, b=b, titel='')
for gnr, was in (('10009275', 'Volksschule und Sonderschulen'), ('20007850', 'Mittelschule'), ('10010046', 'Polytechnische Schule'),
                 ('10009286', 'Minderheiten-Volksschulen'), ('20005911', 'Meister-, Werkmeister- und Bauhandwerkerschulen'),
                 ('10008594', 'technische, gewerbliche und kunstgewerbliche Fachschulen'), ('20009288', 'HTL 2015'),
                 ('10008618', 'HTL (alt)'), ('10008880', 'BASOP-Lehrgang'), ('20011657', 'Lehrgang für Früherziehung'),
                 ('20009975', 'Kollegs BAfEP/BASOP'), ('20012333', 'Lehrgang BAfEP für BASOP-Absolventen'),
                 ('20009968', 'Forstfachschule')):
    B.LOG.append('VERWEIS %s (%s): Abschnitt „Lehrpläne für den Religionsunterricht“ verweist nur auf eigene Bekanntmachungen '
                 'oder ordnet sinngemäße Anwendung an – kein eigener Lehrstoff, nicht gesondert erfasst.' % (gnr, was))

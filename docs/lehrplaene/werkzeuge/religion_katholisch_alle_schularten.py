"""Religion: katholische Bekanntmachung mit 18 Anlagen, Gesetzesnummer 20003080 (zu gen_religion.py)."""
from religion_lesen import STOP
from religion_ziele import ziel_klasse, ziel_jahrgang, ziel_kolleg, ziel_fest
from religion_kern import erfassen, nicht_erfasst, KATH


# Katholisch, Bekanntmachung mit 18 Anlagen (20003080)
K = '20003080'
KOMP = dict(start=r'^Kompetenzbeschreibung$', stop=r'^(Leitkompetenz|Kompetenzbereich)', modus='saetze')
erfassen(K, KATH, 'Anlage 1', dict(KOMP, ziel=ziel_fest('Volksschule', 0, 0), gilt_fuer='Vorschulstufe an Volksschulen'))
ANW = dict(start=r'^Anwendungsbereiche$', stop=r'^(Kompetenzbeschreibung|Leitkompetenz|Kompetenzbereich|Die Schülerinnen)')
erfassen(K, KATH, 'Anlage 2', dict(ANW, ziel=ziel_klasse('Volksschule', 0), gilt_fuer='Volksschulen'))
erfassen(K, KATH, 'Anlage 3', dict(ANW, ziel=ziel_klasse('Mittelschule', 4),
                                   gilt_fuer='Mittelschulen und Unterstufe allgemeinbildender höherer Schulen'))
erfassen(K, KATH, 'Anlage 4', dict(KOMP, ziel=ziel_klasse('Sonderschule', 0), gilt_fuer='Allgemeine Sonderschulen (1.–8. Schulstufe)'))
erfassen(K, KATH, 'Anlage 5', dict(KOMP, ziel=ziel_fest('Berufsvorbereitungsjahr', None),
                                   gilt_fuer='Berufsvorbereitungsjahr an Sonderschulen (9. Schulstufe)'))
erfassen(K, KATH, 'Anlage 6', dict(start=r'^Lehrstoff', ziel=ziel_jahrgang('Berufsbildende höhere Schule')))
nicht_erfasst(K + ' Anlage 7', 'Sonderformen der BHS: kein eigener Lehrstoff („Es gelten die in Anlage 6 Z 3 und 4 angeführten '
              'Kompetenzen, Themenbereiche und an den Kompetenzen orientierten Einzelthemen.“); Lehrstoff steht bei Anlage 6.')
erfassen(K, KATH, 'Anlage 8', dict(start=r'^Themen:?$', stop=STOP + r'|^Die Schülerinnen', ziel=lambda st: (
    ('Berufsschule', None, st['klasse'][0], {}) if st.get('klasse') else None),
    hinweis='Berufsschulklasse; die Schulstufe hängt vom Bildungsweg vor der Lehre ab.'))
BMS = dict(start=r'^Kompetenzen und Themen$')
erfassen(K, KATH, 'Anlage 9', dict(BMS, ziel=ziel_fest('Fachschule', 9, 1, schulform='einjährige berufsbildende mittlere Schule')))
erfassen(K, KATH, 'Anlage 10', dict(BMS, ziel=ziel_jahrgang('Fachschule'), extra={'schulform': 'zweijährige berufsbildende mittlere Schule'}))
erfassen(K, KATH, 'Anlage 11', dict(BMS, ziel=ziel_jahrgang('Fachschule'), extra={'schulform': 'dreijährige berufsbildende mittlere Schule'}))
erfassen(K, KATH, 'Anlage 12', dict(BMS, ziel=ziel_jahrgang('Fachschule'), extra={'schulform': 'vierjährige berufsbildende mittlere Schule'}))
erfassen(K, KATH, 'Anlage 13', dict(BMS, ziel=lambda st: (
    ('Fachschule', None, st['klasse'][0], dict({'sonderform': 'Sonderform'}, **({'semester_spanne': st['semester']} if st.get('semester') else {})))
    if st.get('klasse') else None)))
erfassen(K, KATH, 'Anlage 14', dict(ziel=ziel_kolleg('Bildungsanstalt für Elementarpädagogik', 'Lehrgang'),
                                    gilt_fuer='Lehrgang für Früherziehung'))
erfassen(K, KATH, 'Anlage 15', dict(start=r'THEMENBEREICHE UND AN KOMPETENZEN', ziel=lambda st: (
    ('Bildungsanstalt für Elementarpädagogik', None, st['jahrgang'][0],
     dict({'sonderform': 'Aufbaulehrgang'}, **({'semester': st['semester'][0]} if st.get('semester') else {})))
    if st.get('jahrgang') else None)))
erfassen(K, KATH, 'Anlage 16', dict(ziel=ziel_fest('Bildungsanstalt für Elementarpädagogik', None, None, sonderform='Lehrgang',
                                                  semester=1)))
erfassen(K, KATH, 'Anlage 17', dict(ziel=ziel_jahrgang('Fachschule'), extra={'fachschule': 'Fachschule für Sozialberufe mit Pflegevorbereitung'}))
erfassen(K, KATH, 'Anlage 18', dict(ziel=ziel_jahrgang('Höhere Lehranstalt (humanberuflich)'),
                                    extra={'fachrichtung': 'Höhere Lehranstalt für Pflege und Sozialbetreuung'}))

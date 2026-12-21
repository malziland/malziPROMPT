"""Religion: buddhistisch, orthodox (alt), orientalisch-orthodox, Freikirchen, islamisch, neuapostolisch, alevitisch u. a. (zu gen_religion.py)."""
import re
from religion_lesen import STOP
from religion_ziele import ziel_schulstufe, ziel_klasse, ziel_jahrgang, ziel_kolleg, ziel_fest
from religion_kern import erfassen, nicht_erfasst, KATH, ORTH


# Buddhistisch (20005883)
BUDDH = 'buddhistisch'
erfassen('20005883', BUDDH, 'Anlage 1', dict(start=r'^Anwendungsbereiche$', ziel=ziel_schulstufe()))
erfassen('20005883', BUDDH, 'Anlage 2', dict(start=r'^Anwendungsbereiche$', ziel=ziel_schulstufe()))
erfassen('20005883', BUDDH, 'Anlage 3', dict(start=r'^Anwendungsbereiche$', ziel=ziel_schulstufe()))

# Griechisch-orientalisch: Pflichtschulen/AHS (20006870) und Volksschule (20005887), Gliederung LEITMOTIV – ZIELE – INHALTE
ORTH_ALT = dict(start=r'INHALTE ?/ ?KERNBEREICH', marke_stop=r'LEITMOTIV', stop=STOP + r'|^LEITMOTIV')
erfassen('20006870', ORTH, 'Anlage', dict(ORTH_ALT, extra_marken=[(r'^POLYTECHNISCHE SCHULE', {'schulstufe': [9]})],
                                          ziel=ziel_schulstufe(sek2='Polytechnische Schule', klasse_ab9=True)))
erfassen('20005887', ORTH, 'Anlage', dict(ORTH_ALT, ziel=ziel_schulstufe()))


# Orientalisch-orthodoxe Kirchen (20003341): je Anlage ein Bekenntnis
OO = 'Lehrplan der orientalisch-orthodoxen Kirchen in Österreich (Bekanntmachung mit vier Anlagen).'
for lab, bek in (('Anlage 1', 'armenisch-apostolisch'), ('Anlage 2', 'syrisch-orthodox'), ('Anlage 3', 'koptisch-orthodox')):
    erfassen('20003341', bek, lab, dict(ziel=ziel_schulstufe(), modus='saetze', hinweis=OO))
erfassen('20003341', 'koptisch-orthodox', 'Anlage 4', dict(ziel=ziel_kolleg('Bildungsanstalt für Elementarpädagogik', 'Lehrgang'),
                                                          hinweis=OO))

# Freikirchen in Österreich (20008912)
FREI = 'Freikirchen in Österreich'
erfassen('20008912', FREI, 'Anlage 1', dict(marke_aktiviert=True, stop=r'^KOMPETENZEN$', ziel=ziel_schulstufe(),
                                            themen_filter=lambda t: not t.startswith('Lernvers')))
erfassen('20008912', FREI, 'Anlage 2', dict(marke_aktiviert=True, stop=r'^KOMPETENZEN$', ziel=ziel_schulstufe(),
                                            themen_filter=lambda t: not t.startswith('Zum Auswendiglernen')))
_frei_sek2 = ziel_schulstufe()


def _frei_ziel(st):
    # Lehrstoff der 13. Schulstufe steht nur für BAfEP und BASOP (Abschnitte 3.12 und 3.13 des Lehrplans)
    z = _frei_sek2(st)
    if z and z[1] == 13:
        return ('Bildungsanstalt für Elementarpädagogik bzw. Bildungsanstalt für Sozialpädagogik', 13, 5, z[3])
    return z


erfassen('20008912', FREI, 'Anlage 3', dict(ziel=_frei_ziel, hinweis=(
    'Laut Lehrplan gilt für Polytechnische Schulen und die 9. Stufe der Sonderschule (Berufsvorbereitungsjahr) der Lehrstoff '
    'der neunten Schulstufe; in der 13. Schulstufe können Themen nach Wahl unterrichtet werden.')))


# Islamisch (20007378): Themen stehen als Überschriften; Koran- und Hadith-Stellen sind keine Themen
ISLAM = 'islamisch'
ISL = dict(marke_aktiviert=True, stop=r'^$', themen_filter=lambda t: not re.search(r'\b\d+/\d+|^Hadith|^„', t))
nicht_erfasst('20007378 Anlage 1', 'Allgemeine Bestimmungen der Lehrpläne für den islamischen Religionsunterricht '
              '(Bildungsziel, didaktische Grundsätze), kein Lehrstoff einer Stufe.')
erfassen('20007378', ISLAM, 'Anlage 2', dict(ISL, ziel=ziel_schulstufe()))
erfassen('20007378', ISLAM, 'Anlage 3', dict(ISL, ziel=ziel_schulstufe()))
erfassen('20007378', ISLAM, 'Anlage 4', dict(ISL, ziel=ziel_schulstufe(sek2='Polytechnische Schule', klasse_ab9=True)))
erfassen('20007378', ISLAM, 'Anlage 5', dict(ISL, ziel=ziel_schulstufe(schulart='Sonderschule'), hinweis=(
    'Für die 5. bis 9. Schulstufe der Sonderschule verweist der Lehrplan auf den Lehrplan für die Hauptschule (Anlage 3) '
    'und zur Orientierung auf die Lehrpläne für BMHS und AHS.')))
erfassen('20007378', ISLAM, 'Anlage 6', dict(ISL, ziel=ziel_schulstufe(sek2='Berufsbildende mittlere und höhere Schule'), hinweis=(
    'Laut Lehrplan gelten für dreijährige BMS die Lehrstoffe der 9. bis 11. Schulstufe, für zweijährige BMS die der 9. und '
    '10. Schulstufe; die 13. Schulstufe dient der Vertiefung.')))
erfassen('20007378', ISLAM, 'Anlage 7', dict(ISL, ziel=lambda st: (
    ('AHS', st['schulstufe'][0], st['schulstufe'][0] - 4, {}) if st.get('schulstufe') and len(st['schulstufe']) == 1 else None)))
nicht_erfasst('20007378 Anlage 8', 'Anhang mit Koran- und Hadith-Zitaten zu den Lehrplänen (Rezitationsprogramm), kein eigener '
              'Lehrstoff einer Stufe.')


# Neuapostolisch (20009528)
erfassen('20009528', 'neuapostolisch', 'Anlage', dict(
    start=r'AUFTEILUNG DES LEHRSTOFFES', marke_aktiviert=True, ziel=ziel_schulstufe(),
    extra_marken=[(r'^9\. Schulstufe \(1\. und 2\. Semester der Oberstufe\):?', {'schulstufe': [8, 9]}),
                  (r'^12\. Schulstufe \(7\. und 8\. Semester der Oberstufe\).*Kompetenzmodul 8$', {'schulstufe': [12]}),
                  (r'^13\. Schulstufe \(9\. und 10\. Semester der Oberstufe.*Kompetenzmodul 9$', {'schulstufe': [13]})],
    hinweis='Die Inhalte der 8. und 9. Schulstufe werden laut Lehrplan als Konfirmandenunterricht schulstufenübergreifend '
            'unterrichtet; die Semesterangaben zählen die Semester der Oberstufe.'))


# Alevitisch (20008767)
ALEV = 'alevitisch'
ALEV_VS = dict(start=r'^Themen:$', stop=r'^(Kompetenz \d+|Menschen und ihre Lebensorientierung|Gelehrte und gelebte Bezugsreligion|'
                                         r'Religiöse und weltanschauliche Vielfalt)')
erfassen('20008767', ALEV, 'Anlage 1', dict(ALEV_VS, ziel=ziel_schulstufe()))
erfassen('20008767', ALEV, 'Anlage 2', dict(ALEV_VS, ziel=ziel_schulstufe()))
erfassen('20008767', ALEV, 'Anlage 3', dict(ziel=ziel_klasse('AHS', 4), hinweis=(
    'Die Semester zählt der Lehrplan ab der 1. Klasse (5. Klasse = 9. und 10. Semester).')))
erfassen('20008767', ALEV, 'Anlage 4', dict(ziel=ziel_jahrgang('Fachschule')))
erfassen('20008767', ALEV, 'Anlage 5', dict(ziel=ziel_jahrgang('Berufsbildende höhere Schule')))


# Katholisch, Sonderschule für Kinder mit erhöhtem Förderbedarf (20009935): ohne Stufen, Handlungsfelder als Lehrstoff
erfassen('20009935', KATH, 'Anlage', dict(start=r'^C\. HANDLUNGSFELDER', ziel=ziel_fest('Sonderschule', None, None),
    themen_filter=lambda t: not re.match(r'^(Vorbemerkungen|Die als „|Handlungsfelder und Lerninhalte)', t), hinweis=(
    'Lehrplan ohne Aufteilung auf Schulstufen; die Handlungsfelder sind nach den Schwerpunkten I–III, Aspekten und '
    'Aneignungsebenen gegliedert.')))


# Evangelisch, Hauptschule und AHS-Unterstufe 1993 (10009874): im RIS ohne Außerkrafttretensdatum, inhaltlich ersetzt
nicht_erfasst('10009874', 'Lehrplan für den evangelischen Religionsunterricht an Hauptschulen und der AHS-Unterstufe '
              '(BGBl. Nr. 492/1993). Im RIS ohne Außerkrafttretensdatum; für denselben Geltungsbereich gibt es die '
              'Bekanntmachung BGBl. II Nr. 201/2002 (Gesetzesnummer 20001986) und seit 2020 BGBl. II Nr. 395/2019 Anlage 2 '
              '(20010867), auf die der AHS-Lehrplan verweist; eine ausdrückliche Aufhebung von 492/1993 habe ich nicht '
              'gefunden. Hauptschulen bestehen nicht mehr. Entscheidung offen.')

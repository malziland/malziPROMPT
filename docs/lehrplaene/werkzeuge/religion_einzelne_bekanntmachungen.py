"""Religion: einzelne katholische Bekanntmachungen, Kirche Jesu Christi, orthodoxer Lehrplan AHS-Oberstufe/BMS (zu gen_religion.py)."""
import basis_ergaenzung as B
from religion_lesen import STOP
from religion_ziele import ziel_schulstufe, ziel_klasse, ziel_jahrgang, ziel_kolleg, ziel_fest
from religion_kern import erfassen, KATH, ORTH


# --- 20001606: katholisch, Berufsvorbereitungsjahr an Sonderschulen (Tabelle Schwerpunkte/Lernziele/Bibelstellen)
erfassen('20001606', KATH, 'Anlage', dict(
    start=r'^Lehrstoff – inhaltliche Schwerpunkte', ziel=ziel_fest('Berufsvorbereitungsjahr', None)))

# --- 20009655: katholisch, Lehrgänge für Inklusive Elementarpädagogik (ohne Semester)
erfassen('20009655', KATH, 'Anlage', dict(
    start=r'Kompetenzen und ihnen zugeordnete Einzelthemen',
    ziel=ziel_fest('Bildungsanstalt für Elementarpädagogik', None, sonderform='Lehrgang'),
    hinweis='Lehrstoff ohne Aufteilung auf Semester.'))

# --- 10009666: Kirche Jesu Christi der Heiligen der Letzten Tage, Pflichtschulen, mittlere und höhere Schulen
erfassen('10009666', 'Kirche Jesu Christi der Heiligen der Letzten Tage', 'Anlage', dict(
    start=r'^Lehrstoff$', modus='saetze', ziel=ziel_schulstufe(),
    gilt_fuer='Pflichtschulen, mittlere und höhere Schulen'))

# --- 20011124: katholisch, Kollegs BHS (ausgenommen Kollegs der Bildungsanstalten)
erfassen('20011124', KATH, 'Anlage', dict(
    start=r'Themenbereiche und an Kompetenzen orientierte Einzelthemen',
    ziel=ziel_kolleg('Berufsbildende höhere Schule', 'Kolleg')))

# --- 20009666 / 20009669: katholisch, Kollegs für Elementar- bzw. Sozialpädagogik (Semester 1–4)
erfassen('20009666', KATH, 'Anlage', dict(
    start=r'Kompetenzen und ihnen zugeordnete Einzelthemen',
    ziel=ziel_kolleg('Bildungsanstalt für Elementarpädagogik', 'Kolleg')))
erfassen('20009669', KATH, 'Anlage', dict(
    start=r'Kompetenzen und ihnen zugeordnete Einzelthemen',
    ziel=ziel_kolleg('Bildungsanstalt für Sozialpädagogik', 'Kolleg')))

# --- 20009665 / 20009664: katholisch, Bildungsanstalten für Elementar- bzw. Sozialpädagogik (I.–V. Jahrgang, Semester)
erfassen('20009665', KATH, 'Anlage', dict(
    start=r'Themenbereiche und an Kompetenzen orientierte Einzelthemen',
    ziel=ziel_jahrgang('Bildungsanstalt für Elementarpädagogik')))
erfassen('20009664', KATH, 'Anlage', dict(
    start=r'Themenbereiche und an Kompetenzen orientierte Einzelthemen',
    ziel=ziel_jahrgang('Bildungsanstalt für Sozialpädagogik')))

# --- 20009936: katholisch, Polytechnische Schule (Kern- und Erweiterungsbereich)
erfassen('20009936', KATH, 'Anlage', dict(
    start=r'^Lehrstoff für den Kernbereich', ziel=ziel_fest('Polytechnische Schule', 9, 1),
    teil='Kernbereich', extra={'bereich': 'Kernbereich'}))
erfassen('20009936', KATH, 'Anlage', dict(
    start=r'^Lehrstoff für den Erweiterungsbereich', ziel=ziel_fest('Polytechnische Schule', 9, 1),
    teil='Erweiterungsbereich', extra={'bereich': 'Erweiterungsbereich'}))

# --- 20009503: katholisch, AHS-Oberstufe (Anlage 1); Lehrplanzusatz Musik (5-jährig); Anlage 2 ohne eigenen Lehrstoff
erfassen('20009503', KATH, 'Anlage 1', dict(
    start=r'^Schulstufenspezifische inhaltsbezogene Kompetenzen', bis_zeile=r'Lehrplanzusatz für die fünfjährige',
    modus='saetze', ziel=ziel_klasse('AHS', 4), teil='Pflichtgegenstand'))
erfassen('20009503', KATH, 'Anlage 1', dict(
    von=r'Lehrplanzusatz für die fünfjährige', bis_zeile=r'Wahlpflichtfachgegenstand', aktiv=True, marke_aktiviert=True,
    nur_mit_marke=True, modus='saetze', ziel=ziel_klasse('AHS', 4), kategorie='Pflichtgegenstand (Lehrplanzusatz)',
    teil='Lehrplanzusatz Musik',
    extra={'lehrplanzusatz': 'Fünfjährige Oberstufe der AHS unter besonderer Berücksichtigung der musischen Ausbildung '
                             'für Studierende der Musik'}))
B.LOG.append('20009503 Anlage 1, Wahlpflichtgegenstand katholische Religion: kein eigener Lehrstoff („Grundlage ist der '
             'Lehrplan des Pflichtgegenstandes Religion im betreffenden Semester“) – nicht erfasst.')
B.LOG.append('20009503 Anlage 2 (einjährige Übergangsstufe AHS): kein eigener Lehrstoff („Es gelten die Ziele, die '
             'Grundanliegen sowie die Kompetenzen, die im Lehrplan der Unterstufe … enthalten sind“) – nicht erfasst.')

# --- 20009533: orthodox, AHS-Oberstufe (Anlage 1) und berufsbildende mittlere Schulen (Anlage 2)
ORTH_SEM = dict(start=r'^THEMENBEREICH', start_ganz=True, stop=STOP + r'|^LEITMOTIV|^KOMPETENZLISTE',
                marke_stop=r'LEITMOTIV|ZIELE')
erfassen('20009533', ORTH, 'Anlage 1', dict(ORTH_SEM, ziel=ziel_klasse('AHS', 4)))
erfassen('20009533', ORTH, 'Anlage 2', dict(ORTH_SEM, ziel=ziel_schulstufe(
    schulart='Berufsbildende mittlere und höhere Schule', klasse_ab9=True),
    hinweis='Laut Lehrplan entsprechen die 9. bis 13. Schulstufe dem I. bis V. Jahrgang der berufsbildenden höheren Schule; '
            'in zwei- bis vierjährigen berufsbildenden mittleren Schulen werden geeignete Themen ausgewählt.'))

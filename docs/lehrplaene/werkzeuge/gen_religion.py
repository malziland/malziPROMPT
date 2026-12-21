"""Erzeugt religion.json aus den im RIS (Bundesrecht konsolidiert) kundgemachten Lehrplänen für den
Religionsunterricht (Bekanntmachungen gemäß § 2 Abs. 2 Religionsunterrichtsgesetz), Stand 08.12.2026.
Kopf und Fassung (quelle.bgbl, quelle.fassung) setzt ris_pruefen.py --quelle-setzen.

Aufruf: python3 -I werkzeuge/gen_religion.py QUELLEN AUSGABEORDNER
(QUELLEN/gf/gf_<Gesetzesnummer>.txt wie in basis_ergaenzung.py beschrieben.)

Verfahren (für alle Verordnungen gleich, Einstellungen je Anlage in ANLAGEN):
- Jede Anlage (bzw. jeder eigene Lehrplan-Abschnitt in einer Anlage) wird für sich gelesen.
- Lehrstoff-Bereich: beginnt an einer Zeile, die `start` trifft (z. B. „Lehrstoff“, „Themenbereiche und an Kompetenzen
  orientierte Einzelthemen“, „INHALTE / KERNBEREICH“); endet an einer Überschrift, die `stop` trifft (Bildungs- und
  Lehraufgabe, Didaktische Grundsätze, Ziele, Kompetenzmodell …). Eine Stufenmarke im Lehrstoff-Bereich setzt die Stufe.
- Stufenmarken: „n. Schulstufe“, „n. Klasse“, „I. Jahrgang“, „n. Semester“/„Semester n“ (auch „1. und 2. …“,
  „5. bis 8. …“), „Vorschulstufe“. Klasse/Jahrgang/Schulstufe setzen ein laufendes Semester zurück.
- Themen: Listenpunkte, inhaltliche Zwischenüberschriften und kurze Zeilen (Modus „kurz“); im Modus „saetze“ zusätzlich
  die Sätze längerer Absätze (für Lehrpläne, deren Lehrstoff nur als Fließtext oder als Kompetenzsätze vorliegt).
  Entfernt werden nur Gliederungsnummern am Anfang, Verweise auf Kompetenznummern am Ende („(K 1 – TK 5)“,
  „(Kompetenz 2, Kompetenz 3)“) und Gliederungswörter („Lernschwerpunkt:“, „THEMENBEREICH 1:“); der Rest bleibt
  wortgleich, damit ris_pruefen.py jedes Thema im geltenden RIS-Text findet. Lange Themen kürzt common.kuerzen mit „…“.

Felder (README „Datenaufbau“) und Regeln:
- fach = „Religion (<Bekenntnis>)“, dazu `bekenntnis` (Bezeichnung des Religionsunterrichts laut Titel der Bekanntmachung).
- `gilt_fuer`: Wortlaut des Geltungsbereichs laut Titel der Anlage bzw. der Bekanntmachung.
- schulart (einheitliche Regel): Gilt ein Lehrplan(abschnitt) für genau eine Schulart, steht deren in den anderen
  Dateien übliche Bezeichnung („Volksschule“, „Mittelschule“, „AHS“, „Polytechnische Schule“, „Sonderschule“,
  „Berufsvorbereitungsjahr“, „Berufsschule“, „Fachschule“ für berufsbildende mittlere Schulen, „Höhere Lehranstalt
  (humanberuflich)“, „Bildungsanstalt für Elementarpädagogik“, „Bildungsanstalt für Sozialpädagogik“); für alle
  berufsbildenden höheren Schulen gemeinsam „Berufsbildende höhere Schule“, für Lehrgänge außerhalb des Schulwesens die
  Bezeichnung laut Titel. Gilt er für mehrere Schularten, steht die Leit-Schulart der jeweiligen Stufe: Vorschulstufe
  und 1.–4. Schulstufe „Volksschule“, 5.–8. Schulstufe „Mittelschule“ (AHS-Unterstufe, Sonderschule usw. stehen dann in
  gilt_fuer), 9. Schulstufe „Polytechnische Schule“, wenn der Lehrplan sie als Schulart nennt; ab der 9. Schulstufe
  sonst eine Sammelbezeichnung nach dem Titel: „Berufsbildende mittlere und höhere Schule“ (BMHS gemeinsam, auch wenn
  Polytechnische Schule und Berufsschule mitgenannt sind) bzw. „Schulen der Sekundarstufe II“ (Lehrpläne für alle
  Schulen nach Schulstufen). Fasst ein Eintrag Stufen beider Bereiche zusammen (8. und 9. Schulstufe), stehen beide
  Bezeichnungen mit „bzw.“. Die Sammelbezeichnungen gibt es nur in dieser Datei.
- Stufen: Schulstufe n → schulstufe n (Volksschule klasse n, Sekundarstufe I klasse n-4, ab der 9. Schulstufe klasse
  null, weil die Klasse von der Schulart abhängt; Ausnahme: der Lehrplan ordnet die Schulstufen selbst Jahrgängen zu);
  MS/AHS-Unterstufe Klasse n → schulstufe n+4; AHS-Oberstufe Klasse 5–9 → schulstufe 9–13; BHS/BMS Jahrgang bzw.
  Klasse n → schulstufe n+8, klasse n; Berufsschule Klasse n → klasse n, schulstufe null (hängt vom Bildungsweg ab);
  ein Semester innerhalb eines Jahrgangs bzw. einer Klasse steht zusätzlich in `semester` (mehrere: `semester_spanne`),
  in der Zählung des Lehrplans. Bei Lehrplänen, die ihre Stufen nur in Semestern zählen, wird das Semester s dem
  Jahrgang (s+1)//2 zugeordnet. Kollegs, Lehrgänge und Aufbaulehrgänge: schulstufe null, `semester` und `sonderform`.
  Fasst ein Lehrplan mehrere Stufen ohne Aufteilung zusammen, ist schulstufe null und `schulstufen` die Liste;
  Lehrpläne ganz ohne Stufen haben schulstufe und klasse null.
- kategorie: Pflichtgegenstand, außer der Lehrplan sagt anderes (Wahlpflichtgegenstand, Lehrplanzusatz).
- hinweis: Geltung, Übergang, Gleichlaut mit einer anderen Bekanntmachung; `gleichlautend_mit` nennt die Bekanntmachung
  und Anlage mit wortgleichem Lehrplantext (ältere Bekanntmachungen, die im RIS weiter ohne Außerkrafttreten stehen).
- Doppelte werden nur innerhalb derselben Anlage entfernt (gleichlautende Bekanntmachungen bleiben je für sich erfasst).

Nicht erfasste Verordnungen und Anlagen stehen mit Grund im Protokoll (protokoll/log_religion.txt).
"""
import os, re, sys, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import basis_ergaenzung as B
from common import clean, kuerzen, dedupe, titel_fach, LEER_AUFZ

Q, OUT = sys.argv[1], sys.argv[2]
import religion_einzelne_bekanntmachungen  # noqa: F401  (die Module laufen beim Einlesen, in dieser Reihenfolge)
import religion_evangelisch  # noqa: F401
import religion_katholisch_alle_schularten  # noqa: F401
import religion_weitere_bekenntnisse  # noqa: F401
import religion_abschnitte  # noqa: F401
from religion_kern import ERGEBNIS, STATISTIK


# ================================================================================================ Ausgabe
def ausgeben():
    # Doppelte nur innerhalb derselben Anlage entfernen: gleichlautende Lehrpläne verschiedener Bekanntmachungen bleiben
    # (B.dedupe_eintraege vergleicht ohne Quelle und würde sie zusammenlegen).
    alle, gesehen = [], set()
    for e in ERGEBNIS:
        k = json.dumps([e['quelle']['url'], e['quelle']['anlage'], e['schulart'], e['schulstufe'], e['klasse'],
                        e.get('semester'), e.get('semester_spanne'), e.get('schulstufen'), e.get('sonderform'), e['themen']],
                       ensure_ascii=False)
        if k in gesehen:
            B.LOG.append('doppelter Eintrag entfernt: %s %s' % (e['quelle']['url'][-8:], e['quelle']['anlage'][:40]))
            continue
        gesehen.add(k)
        alle.append(e)
    B.schreiben(os.path.join(OUT, 'religion.json'), alle)
    B.LOG.append('')
    B.LOG.append('Übersicht (Gesetzesnummer, Anlage, Teil, Einträge, Themen):')
    for z in STATISTIK:
        B.LOG.append('  %s | %s | %s | %d | %d' % z)
    B.log_schreiben('log_religion.txt')
    print('\n'.join(B.LOG[-len(STATISTIK) - 2:]))


if os.environ.get('RELIGION_PROBE'):
    with open(os.environ['RELIGION_PROBE'], 'w', encoding='utf-8') as h:
        for e in ERGEBNIS:
            h.write('%s | %s | %s %s %s | %s\n' % (e['quelle']['url'][-8:], e['quelle']['anlage'][:50], e['schulart'], e['schulstufe'],
                    {k: v for k, v in e.items() if k in ('klasse', 'semester', 'schulstufen', 'sonderform', 'semester_spanne')}, len(e['themen'])))
            for t in e['themen']:
                h.write('      - %s\n' % t)

ausgeben()

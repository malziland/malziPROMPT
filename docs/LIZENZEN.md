# Lizenzen – was gilt für welchen Teil

Der Code von malziPROMPT steht unter der [MIT-Lizenz](../LICENSE). Nicht alles im Repository ist eigener Code, und nicht alles fällt unter MIT. Diese Übersicht sagt für jeden Teil, was gilt.

Rechteinhaber der eigenen Teile ist malziland – learning | training | consulting e.U., Österreich.

| Bestandteil | Pfad | Lizenz |
|---|---|---|
| Eigener Code | `web/api.php`, `web/seite/`, `web/intern/`, `web/.htaccess`, der Code in `web/*-vorlage.html`, `lib/`, `werkzeuge/`, `tests/` | MIT ([LICENSE](../LICENSE)) |
| Texte der Seite, Anleitungen an die KI, Doku | Texte in `web/*-vorlage.html` und `web/llms.txt`, `prompts/*.txt`, `docs/`, die Markdown-Dateien im Repository | MIT |
| Begleithefte als PDF | `web/dokumente/*.pdf` (Kurzanleitung, Konzept und Belege) | CC BY 4.0, Namensnennung wie in der Fußzeile jeder Seite angegeben; abgebildete Namen, Wortmarken und Logos **nicht** ([TRADEMARK.md](../TRADEMARK.md)); eingebettete Schrift Poppins unter OFL |
| Bildschirmfotos | `docs/bilder/` | MIT wie die Doku; abgebildete Namen, Wortmarken und Logos **nicht** ([TRADEMARK.md](../TRADEMARK.md)) |
| Schrift Poppins (Schnitte 300, 400, 700, latin) | `assets/fonts/poppins-latin-*-normal.woff2`, Lizenztext [`assets/fonts/OFL.txt`](../assets/fonts/OFL.txt) | SIL Open Font License 1.1, The Poppins Project Authors |
| Icons von Lucide | `assets/icons/*.svg`, Lizenztext [`assets/icons/LICENSE-Lucide-ISC.txt`](../assets/icons/LICENSE-Lucide-ISC.txt) | ISC, Lucide Icons and Contributors |
| Name, Wortmarke und Icon von malziPROMPT | `web/icons/` und überall, wo sie vorkommen | **nicht** MIT, alle Rechte vorbehalten ([TRADEMARK.md](../TRADEMARK.md)) |
| Name und Zeichen von malziland | überall, wo sie vorkommen | **nicht** MIT ([TRADEMARK.md](../TRADEMARK.md)) |
| Vorlagen für Impressum und Datenschutzerklärung | `web/impressum-vorlage.html`, `web/datenschutz-vorlage.html` | MIT; die Angaben zum Betreiber sind Platzhalter, die der Paketbau aus einer eigenen Datei füllt ([SELF-HOSTING.md](SELF-HOSTING.md), Abschnitt 2) |
| Lehrplandaten | `docs/lehrplaene/` | Wortlaut aus Verordnungen von Bund und Ländern, veröffentlicht im Rechtsinformationssystem des Bundes (RIS): als amtliche Werke frei (§ 7 UrhG); Aufbereitung und Bauwerkzeuge MIT |

## Eigener Code und Texte – MIT

**Du darfst:** verwenden, ändern, weitergeben, verkaufen, in eigene Projekte einbauen, auch gewerblich, ohne zu fragen.

**Eine Bedingung:** Der Copyright-Hinweis und der Lizenztext gehen mit. Mehr verlangt MIT nicht, aber das ist verbindlich.

## Begleithefte – CC BY 4.0

Die beiden Hefte in `web/dokumente/` dürfen geteilt und bearbeitet werden, auch gewerblich, wenn die Namensnennung aus der Fußzeile mitgeht, ein Hinweis auf die Lizenz dabei ist und Änderungen kenntlich sind. Name, Wortmarke und Logos darin bleiben ausgenommen.

## Schrift Poppins – SIL Open Font License 1.1

Die Schrift wird beim Bauen als Base64 in jede Seite eingebettet (`werkzeuge/seiten_bauen.py`). Die OFL erlaubt das, auch gewerblich. Die Schrift darf **nicht** allein verkauft werden, und eine geänderte Fassung darf **nicht** weiter Poppins heißen. Der Lizenztext muss bei jeder Weitergabe der Schriftdateien mitgehen.

## Icons von Lucide – ISC

Acht Icons liegen als Dateien bei: `arrow-left`, `arrow-right`, `check`, `copy`, `info`, `pencil`, `rotate-ccw`, `square-check-big`. Sie werden beim Bauen in die Seiten eingesetzt (`werkzeuge/seiten_bauen.py`). Die Fußzeile trägt `info`, `file-text` und `book-open` als Pfade direkt im HTML der drei Seiten. Die ISC-Lizenz verlangt wie MIT nur, dass Copyright-Hinweis und Lizenztext mitgehen.

## Marke – nicht von der MIT-Lizenz erfasst

Ausführlich in [TRADEMARK.md](../TRADEMARK.md). Kurz: Der Code ist frei, der Name nicht. Wer den Code betreibt, ersetzt Name, Wortmarke und Icon durch eigene.

## Was die KI schreibt

Die Prompts, die mit malziPROMPT entstehen, gehören nach unserem Verständnis denen, die sie bauen; malziland beansprucht daran keine Rechte. Sie dürfen frei kopiert, verwendet und weitergegeben werden. Ob an KI-Ausgaben überhaupt ein Urheberrecht entsteht und was die Bedingungen des KI-Anbieters dazu sagen, ist eine Rechtsfrage, die diese Übersicht nicht beantwortet.

## Marken Dritter

ChatGPT, Gemini, Claude und Mistral sind Marken ihrer jeweiligen Inhaber. malziPROMPT nennt sie nur, um zu sagen, mit welchen KIs ein Prompt verwendet werden kann und welche KI die Fragen stellt, und ist mit keinem dieser Unternehmen verbunden.

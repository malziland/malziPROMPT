# Getipptes geht nicht verloren: Verlustprüfung, einmal nachfragen, wortgleich einsetzen

## Kontext

Wer sich die Mühe macht, etwas selbst zu tippen, sagt damit meist das Wichtigste: eine Zahl, einen Termin, eine Schwäche, einen Namen, einen Wunsch. Eine KI, die alles ausformuliert, lässt solche Angaben leicht weg oder glättet sie zu etwas Allgemeinem. Ein Prompt, in dem das Getippte fehlt, ist schlechter als der Satz, den die Person ohne Werkzeug geschrieben hätte. Umgekehrt soll der Prompt lang und ausformuliert sein dürfen: Die Regel heißt „nichts verloren“, nicht „nichts dazu“.

## Entscheidung

- **Was die Person tippt, kommt im Prompt an**, umformuliert zählt. Es geht dem Angetippten vor; eine spätere Angabe geht einer früheren vor.
- **Der Server prüft je Teilsatz**, was aus der Idee, den eigenen Antworten, dem getippten Rest der Eckdaten und der Abschlussfrage im Prompt fehlt. Angetippte Vorschläge kennt er aus dem gesiegelten Verlauf; sie dürfen umformuliert werden.
- **Abgestuft nach Gewicht:** Fehlen eine Zahl, ein Termin oder mehrere Inhaltswörter, ist das hart und löst die Nachfrage aus. Fehlt eine ganze Angabe ohne solche Härte oder ein einzelnes Wort mit Inhalt, auch ein Name, fragt der Server ebenfalls nach. Gesprächsreste („egal“, „weiter“), Tastatursalat und Widerrufenes werden nicht eingefordert.
- **Einmal nachfragen.** Die Zuordnung bekommt ihre Fassung und genau die fehlenden Teile zurück und entscheidet, ob etwas schon anders gesagt ist.
- **Rückfall als Zitat.** Fehlt danach noch etwas Hartes und liest es sich als Satz, setzt der Server es wortgleich als Zitat in den Baustein seines Schritts, eingeleitet von `SATZ_SELBST_GESCHRIEBEN`, auch in der Fassung ohne KI. Ein Stichwortfetzen, ein bloßer Name oder ein sehr langer Absatz bleibt Befund statt Fetzen im Prompt.
- **Die Reparatur streicht keinen Satz, der als einziger ein Wort der Person trägt**, auch kein kurzes („don't“, „mA“).
- **Knopf und eigener Text zählen beide.** Bei einer Einzelwahl gilt ein angetippter Knopf mit eigenem Text zusammen, als stünde die Nummer davor. Eine Zahl wählt nur dann einen Knopf, wenn sie als Nummer dasteht; jede andere Zahl ist Inhalt.
- **Namen** von Personen und Betrieben bleiben, wie sie getippt sind.
- **Fehlendes Getipptes ist nie ein Grund, eine Fassung zu verwerfen.** Es wird nachgefragt oder eingesetzt.

## Folgen

- Zahlen, Termine und die eigenen Wörter der Person stehen im Prompt, auch wenn die KI sie weglässt.
- Ein Zitatsatz liest sich weniger glatt als ein ausformulierter Satz; er ist der Rückfall, nicht der Normalfall.
- Ein Wort, das die Zuordnung mit anderem Stamm umschreibt, kann eine unnötige Nachfrage auslösen.

## Verworfene Wege

- **Jedes Inhaltswort jedes Teilsatzes verlangen:** meldete viele Fehlalarme und brachte Gesprächsreste als Rohtext in den Prompt.
- **Getipptes immer anhängen („Außerdem habe ich geschrieben: …“):** doppelt, wenn es schon umformuliert dasteht.
- **Eine Nummernwahl am Anfang der Eingabe immer gelten lassen:** brach echte Eingaben wie „1,5 Stunden“ oder „1, nö“.
- **Signalwörter für Knopf und Text („und“, „mit“):** eine Wortregel.

## Wo im Code geprüft

- Fehlendes und Einsetzen: `getippt_fehlende()`, `zuordnung_getippt_wort()`, `getippt_einsetzen()` in [`lib/regeln/getipptes/fehlt.php`](../../lib/regeln/getipptes/fehlt.php); Teilsätze in [`lib/regeln/getipptes/teilsaetze.php`](../../lib/regeln/getipptes/teilsaetze.php); `SATZ_SELBST_GESCHRIEBEN` in [`lib/regeln/getipptes/angaben.php`](../../lib/regeln/getipptes/angaben.php).
- Verlorene Hauptwörter: `zuordnung_getippt_verloren()` in [`lib/regeln/zuordnung/verschwunden.php`](../../lib/regeln/zuordnung/verschwunden.php).
- Reparatur ohne Verlust: `zuordnung_reparieren()` in [`lib/regeln/zuordnung/reparieren.php`](../../lib/regeln/zuordnung/reparieren.php).
- Zahl als Nummer: `deuten_inhalt_schuetzen()` in [`lib/regeln/deutung/zahlen.php`](../../lib/regeln/deutung/zahlen.php); Knopf und Text auf der Seite in [`web/seite/programm/eingabe.js`](../../web/seite/programm/eingabe.js).
- Tests: [`tests/server/43_getipptes_kommt_an.php`](../../tests/server/43_getipptes_kommt_an.php), [`25_spannen_und_verlust.php`](../../tests/server/25_spannen_und_verlust.php), [`37_uebersehen_und_einheit.php`](../../tests/server/37_uebersehen_und_einheit.php), [`55_fragen_ohne_verlust.php`](../../tests/server/55_fragen_ohne_verlust.php).

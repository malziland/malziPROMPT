<?php
// EINSTELLUNGEN von malziPROMPT.
// So geht's: Diese Datei kopieren, die Kopie "einstellungen.php" nennen (gleicher Ordner) und dort ändern.
// Fehlt einstellungen.php, gelten die Werte aus dieser Vorlage.
// Bei einem Update wird nur die Vorlage ersetzt, deine einstellungen.php bleibt, wie sie ist.

return [
    // Variante A: false = offen für alle mit Tagesdeckel. Variante B: true = nur mit gültigem Workshop-Code.
    'code_pflicht' => false,

    // Welche KI antwortet: 'claude' (Vorgabe; Modell und Aufwand unten, Schlüssel in schluessel.php)
    // oder 'mistral' (Rückfall; Mistral Large, Schlüssel in schluessel_mistral.php).
    // Die Datenschutzerklärung nennt Claude Haiku (Entscheidung ki-anbieter). Wer umstellt, muss sie mit ändern.
    'anbieter' => 'claude',
    // Nur bei Claude: welches Modell. Preise je Modell in CLAUDE_PREISE_USD in claude.php; ein dort unbekanntes Modell
    // rechnet mit dem teuersten bekannten Preis.
    // Vorgabe Haiku 5.5 (Entscheidung ki-anbieter); Sonnet 5.5 ('claude-sonnet-5-5') ist der Rückfall, kostet je Prompt etwa das Zehnfache.
    'claude_modell' => 'claude-haiku-5-5',
    // Nur bei Claude: wie gründlich das Modell nachdenkt (output_config.effort): 'low', 'medium' oder 'high'.
    // Das Denken zählt in die Ausgabe-Grenzen jeder Anfrage mit. Jeder andere Wert gilt als 'low'.
    'claude_aufwand' => 'low',
    // Nur bei Claude: Schritte, bei denen es gründlicher nachdenkt, weil dort die Knöpfe messbar besser werden (Entscheidung fragen).
    // Feld der Antwort => Aufwand: 'inhalte' (was drankommt), 'umfang' (Umfang und FORM; das Feld form hat auch die Zuordnung). Leer ([]): überall 'claude_aufwand'.
    'claude_aufwand_schritte' => ['inhalte' => 'medium', 'umfang' => 'medium'],
    // Nur bei Claude: Kennung des Arbeitsbereichs (wrkspc_…), nur nötig, wenn der Schlüssel der ganzen Organisation gehört.
    // Leer lassen bei einem Schlüssel, der zu einem Arbeitsbereich gehört.
    'claude_arbeitsbereich' => '',
    // Nur bei Mistral: true = Endpunkt für die EU, api.eu.mistral.ai (teurer, Aufschlag MISTRAL_EU_AUFSCHLAG in mistral.php).
    'mistral_eu' => true,
    // Nur bei Mistral: welches Modell. Mistral Large 3 antwortet in Sekunden; Large 4 ('mistral-large-latest') denkt immer
    // und brauchte 30 bis 135 s je Anfrage (Entscheidung ki-anbieter).
    // Large 3 schaltet Mistral laut Modellseite am 30.04.2027 ab; vorher umstellen und neu messen.
    'mistral_modell' => 'mistral-large-2512',
    // Nur bei Mistral: wie lange das Modell vor jeder Antwort nachdenkt. Leer bei Large 3 (jede Angabe ergibt Fehler 400);
    // bei Large 4 ist 'low' die kürzeste zulässige Stufe.
    'mistral_denken' => '',

    // Selbst getippte Antworten von der KI deuten lassen (kurze Zusatzanfrage, Bruchteile eines Cents, Entscheidung ablauf).
    // false = aus: Die Seite liest Eingaben dann nur nach ihren festen Mustern. Fehlt die Zeile, ist die Deutung an.
    'deuten' => true,

    // Tagesdeckel: so viele Aufrufe mit KI pro Kalendertag (Zeitzone unten), für alle zusammen. Gezählt wird jeder Aufruf von api.php,
    // der die KI fragt, einmal, auch wenn er mehrere KI-Anfragen enthält (zweiter Versuch, Nachfrage, Zuordnung); Deutungen zählen mit.
    // Der Aufruf, der den Wert erreicht, geht noch; der nächste bekommt die Meldung.
    'tagesdeckel_antworten' => 3000,

    // Zusätzliche Sicherung in Euro pro Kalendertag, gerechnet aus den Token, die die KI meldet.
    // Ist der Betrag erreicht, kommt dieselbe Meldung wie beim Tagesdeckel. 0 = ausgeschaltet.
    'tageslimit_eur' => 20,

    // Begrenzung je Absender (gleiche IP-Adresse; gespeichert wird nur ein pseudonymer Kurzwert, den die erste Anfrage an die KI an einem späteren Tag löscht).
    // Ohne Workshop-Code: höchstens so viele Euro pro Tag von einer Herkunft. Eine Schulklasse braucht etwa 1 Euro.
    'herkunft_tageslimit_eur' => 5,
    // Ohne Workshop-Code: höchstens so viele Aufrufe pro Tag von einer Herkunft, damit ein einzelner Absender den Tagesdeckel nie allein
    // aufbraucht. Ein Prompt braucht etwa 6 bis 10 Aufrufe; die Hälfte des Tagesdeckels reicht einer Schule für mehrere Klassen. 0 = aus.
    'herkunft_je_tag' => 1500,
    // Höchstens so viele Aufrufe pro Minute von einer Herkunft (eine Klasse schafft etwa 60). 0 = aus.
    'herkunft_je_minute' => 120,

    // Workshop-Codes (nur wichtig, wenn code_pflicht true ist). Groß- und Kleinschreibung beim Eintippen ist egal.
    // gueltig_bis: letzter Tag, an dem der Code geht (bis 23:59). max_bauten: so viele Prompt-Bauten insgesamt.
    'codes' => [
        // 'BEISPIEL1' => ['gueltig_bis' => '2027-06-30', 'max_bauten' => 150],
    ],

    // Frist je Aufruf in Sekunden: So lange darf api.php für alle KI-Anfragen eines Schritts zusammen brauchen (erster Versuch,
    // zweiter Versuch nach einem Fehler, Nachfrage, beim fertigen Prompt bis zu zwei Zuordnungen). Danach kommt „Versuch es nochmal“.
    // Die Seite wartet etwas länger (SEITE_LUFT_S in frage.php) und übernimmt den Wert beim Bauen des Pakets aus dieser Vorlage.
    // In einstellungen.php darf er darum nur kleiner sein; ein größerer Wert gilt nicht.
    // Der Webspace muss einen Aufruf mindestens so lange laufen lassen (Prüfpunkt nach dem Hochladen: docs/RUNBOOK.md).
    'ki_frist_s' => 38,
    // Frist für den Aufruf, der den fertigen Prompt schreibt (bis zu zwei Zuordnungen, je höchstens ZUORDNEN_ZEIT_S in lib/regeln/,
    // Entscheidung ki-anbieter). Gleiche Regeln wie ki_frist_s: die Seite übernimmt den Wert beim Bauen, in einstellungen.php nur kleiner.
    'ki_frist_schluss_s' => 62,

    // Zähler fertiger Prompts im Kästchen über den Kacheln der Startseite: Ab so vielen fertigen Prompts (diese Zahl eingeschlossen)
    // zeigt die Seite die echte Zahl, darunter den festen Satz ZAEHLER_SATZ_FEST (lib/regeln/). Die Zahl darunter verlässt den Server nie.
    'zaehler_schwelle' => 500,

    'zeitzone' => 'Europe/Vienna',

    // Nur für Tests am eigenen Rechner: feste Antworten ohne KI und ohne Kosten. Auf dem Webspace immer false.
    'schein_ki' => false,
];

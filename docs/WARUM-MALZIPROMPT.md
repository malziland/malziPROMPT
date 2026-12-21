# Warum es malziPROMPT gibt

Kanonische Stelle für den Grund des Werkzeugs und seine Belege. Andere Dokumente verweisen hierher und schreiben die Zahlen nicht ab.

## Was Studien belegen

**1. Jugendliche schreiben kurze Aufträge in einem Satz und bessern kaum nach.**

| Quelle | Wer | Befund |
|---|---|---|
| Bodora, Decker, Fuhlrott, Nolden, Steinhoff (2025): *Wie schreiben Schüler:innen in der 8. Klasse mit ChatGPT?* Leseräume 12 (11), S. 1–4. [Volltext](https://ejournals.bib.uni-wuppertal.de/leseraeume/de/article/view/1630) | 8. Klasse, Olpe (Deutschland), 20 Chatprotokolle, 87 Aufträge | Meist werden ganze Texte eingefordert („Ghostwriter“). Fast jeder Auftrag besteht aus einem Prompt und einer Antwort; die Schülerinnen und Schüler haken fast nie nach (S. 3). |
| Barton, Katter (2025): *„Wo liegt mein Fehler?“* Beiträge zum Mathematikunterricht, S. 550–553. [Volltext](https://eldorado.tu-dortmund.de/server/api/core/bitstreams/c2932851-c553-4f9d-87f9-af2822c25511/content) | 10. Klasse Gymnasium, 25 Schülerinnen und Schüler | Eingegeben werden meist nur Aufgabe und falsche Lösung, ohne Lösungsweg; ohne Vorbereitung machen Schüler oft ungenaue oder unzureichende Eingaben (S. 552–553). |
| Abdelghani u. a. (2025): *The Illusion of Understanding.* [arXiv 2505.01106](https://arxiv.org/abs/2505.01106) | 63 Jugendliche, 14–15 Jahre, Frankreich | Nur 14 von 63 stellen überhaupt eine Folgefrage. Auch nach einer als schlecht erkannten Antwort fragen sie nur in 31,8 % der Fälle nach (S. 7–8). |
| Woo, Guo, Susanto (2023): *Cases of EFL Secondary Students' Prompt Engineering Pathways.* [arXiv 2307.05493](https://arxiv.org/abs/2307.05493) | 4 Jugendliche, 12–13 Jahre, Hongkong | Prompts meist ein Satz, oft Suchmaschinen-Stil; nachgebessert wird durch Austauschen einzelner Wörter (Abschnitt 4). |
| Jin u. a. (2026): *ThoughtTrace.* [arXiv 2605.20087](https://arxiv.org/abs/2605.20087) | 1.058 Erwachsene | Nutzerprompts haben im Median 13 Tokens (Anhang B.3). Für Jugendliche gibt es keine gemessene Wortzahl im Volltext. |

**2. Gängige KIs fragen bei einem vagen Auftrag kaum von selbst nach.** In echten Gesprächsprotokollen (WildChat, Bing Chat) klären KI-Modelle die Anweisung der Person in etwa 2 % der Fälle; wo eine Rückfrage nötig wäre, ergreifen sie nur in 2,22 % der Fälle die Initiative (Shaikh u. a. 2025, [arXiv 2503.13975](https://arxiv.org/abs/2503.13975), Abschnitt 5.1, Tab. 7).

**3. KI ist für Jugendliche in Österreich Schulalltag.** 73,1 % der 11- bis 17-Jährigen nutzen KI-Chatbots für Schule und Hausaufgaben; 39,6 % prüfen die Antworten selten oder nie (Saferinternet.at / jugendkultur.at, Safer Internet Day 2026, 500 Befragte, [Präsentation](https://www.saferinternet.at/fileadmin/redakteure/Footer/Presse/SID2026/Praesentation_PK_Safer_Internet_Day_2026.pdf), Folien 13 und 24).

## Was daraus folgt

Eine KI bekommt von Jugendlichen einen Satz wie „präsentation über fast fashion“ und antwortet, ohne nach Klasse, Umfang, Zweck oder Vorwissen zu fragen; die Jugendlichen bessern danach kaum nach. malziPROMPT holt genau diese Angaben vor dem Absenden ein: Es fragt Schritt für Schritt nach und baut daraus einen Prompt in sieben Bausteinen.

## Was malziPROMPT zeigen muss

Die Studien belegen das Problem. Dass malziPROMPT es löst, also dass der fertige Prompt bei echten KIs zu brauchbareren Antworten führt als der Satz, den Jugendliche sonst eintippen, muss das Werkzeug selbst zeigen. Wie gemessen wird und warum so, steht in der Entscheidung [Wirkung messen](entscheidungen/wirkung-messen.md).

### Messung des Betreibers

Der Betreiber von malziprompt.at hat das an 20 erfundenen Schulfällen aus verschiedenen Schulstufen gemessen. Jeder Fall ging zweimal an jede Ziel-KI: einmal als kurzer Satz, wie ihn Jugendliche laut den Studien oben eintippen („Schülersatz“), einmal als fertiger Prompt aus malziPROMPT. Die Ziel-KIs liefen in ihrer Gratisfassung ohne Anmeldung und ohne Hinweis, dass sie nachfragen dürfen; jede Sendung in einem neuen Chat, eine Sendung je Fall und KI.

Jede Antwort bewerteten drei Bewerter blind, ohne Wissen, aus welchem Auftrag sie stammt, in vier Stufen von A bis D. Je Antwort zählt der Median der drei. **Brauchbar** heißt Stufe A oder B.

**Messung vom 12.12.2026** (Baukasten-KI Claude Sonnet, Aufwand low)

| Ziel-KI | Auftrag | brauchbar (A/B) | mit Lücke (C) | daneben (D) | 95-%-Bereich brauchbar (Wilson) |
|---|---|---|---|---|---|
| ChatGPT (ohne Anmeldung) | Schülersatz | 5 von 20 | 13 | 2 | 11–47 % |
| ChatGPT (ohne Anmeldung) | malziPROMPT | 17 von 20 | 3 | 0 | 64–95 % |
| Gemini (temporärer Chat) | Schülersatz | 3 von 20 | 13 | 4 | 5–36 % |
| Gemini (temporärer Chat) | malziPROMPT | 15 von 20 | 4 | 1 | 53–89 % |

Die drei Bewerter waren sich bei 36 von 40 Antworten einig, ob sie brauchbar ist (Fleiss-Kappa für brauchbar 0,78, für die Stufe 0,73).

**Messung vom 19.12.2026** (Baukasten-KI Claude Haiku, Aufwand low, wie in der Vorgabe)

| Ziel-KI (ohne Anmeldung) | Schülersatz | malziPROMPT |
|---|---|---|
| ChatGPT | 5 von 20 | 19 von 20 |
| Gemini | 3 von 20 | 15 von 20 |

Die Antworten auf den Schülersatz stammen aus derselben Fallsammlung und wurden früher bewertet, mit einer älteren Fassung des Bewertungsauftrags.

### Grenzen der Messung

- 20 Fälle sind wenig; die Bereiche in der ersten Tabelle zeigen, wie weit der wahre Anteil streuen kann.
- Die Bewerter sind KI-Agenten von Anthropic, und Claude hat beim Entwickeln von malziPROMPT mitgeholfen. Die Bewertung ist blind, der Interessenkonflikt bleibt trotzdem.
- Die Ziel-KIs im Browser haben keine feste Modellversion; eine Wiederholung kann anders ausgehen.
- Gemessen hat der Betreiber selbst, nicht eine unabhängige Stelle. Die Messwerkzeuge sind nicht Teil dieses Repositorys; wer nachmessen will, braucht einen eigenen Aufbau nach der Entscheidung [Wirkung messen](entscheidungen/wirkung-messen.md).
- Gemessen wurden Fassungen vor 1.0.0. Jede Änderung an den Anleitungen in `prompts/` kann das Ergebnis verschieben.

## Grenzen der Studien

- Die Schülerstudien sind klein (4 bis 63 Personen) und kommen aus Deutschland, Frankreich und Hongkong; zu Österreich gibt es nur Nutzungszahlen, keine Prompt-Auswertung.
- Wie Jugendliche auf eine Rückfrage der KI antworten, ist nicht untersucht; dazu wurde keine Studie gefunden.
- Stand der Recherche: 29.11.2026. Eine Studie zu einer 8. Klasse in Stolberg (ResearchGate) und eine ZDM-Studie 2026 zum Mathematik-Modellieren waren nicht im Volltext erreichbar und sind darum nicht verwendet.

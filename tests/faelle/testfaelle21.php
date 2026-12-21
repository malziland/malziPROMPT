<?php
// Satz 21: Schule, Alltag, Entscheidungen, Bewerbung und Nachrichten; 21 gewöhnliche Fälle und 3 Störfälle
// (sehr knapp, Tippfehler, Meinung geändert). Eigenes Material steht am Ende des Steckbriefs nach der Zeile „MATERIAL:“.
// Alle Angaben sind erfunden. Felder: 'steckbrief' (nur das weiß die gespielte Person), 'fix' (feste Antworten je Schritt),
// 'sonderauftrag' (Störungen, die die Person selbst einbaut). Aufruf: PB_FAELLE=<Satz> php tests/lauf.php

return [
    // Schule: Lernen, mit eigener Mitschrift
    1 => ['titel' => 'Lernzettel aus Bio-Mitschrift', 'art' => 'standard', 'anliegen_art' => 'Lernen', 'erste_eingabe' => 'lernzettel aus meiner mitschrift bio',
        'steckbrief' => '6. Klasse AHS, Biologie und Umweltbildung. Du bist 16. Am Donnerstag ist eine Stundenwiederholung über das Nervensystem. Du hast nur deine eigene Mitschrift aus dem Unterricht und willst daraus einen übersichtlichen Lernzettel auf einer Seite, mit den wichtigsten Begriffen und ein paar Fragen zum Selbst-Abfragen. Deine Mitschrift ist ziemlich durcheinander. Unten steht dein Material (deine Mitschrift, so wie sie im Heft steht).

MATERIAL:
Nervensystem 12.11. – ZNS = Gehirn + Rückenmark, PNS = alle Nerven außerhalb. Nervenzelle = Neuron: Zellkörper, Dendriten (nehmen Signal auf), Axon (leitet weiter), Myelinscheide = Isolierung, macht schneller, Schnürringe dazwischen -> Signal springt (saltatorisch). Synapse = Verbindung zw. 2 Neuronen, Signal elektrisch -> chemisch (Transmitter, z. B. Acetylcholin) -> wieder elektrisch. Ruhepotenzial ca. -70 mV, Aktionspotenzial = kurze Umkehr, alles oder nichts! Reflex: Kniesehnenreflex, geht nur übers Rückenmark, Gehirn nicht beteiligt -> schneller. Vegetatives NS: Sympathikus = Stress, Herz schneller, Pupillen weit; Parasympathikus = Ruhe, Verdauung. Gehirn: Großhirn (Denken, Sprache), Kleinhirn (Gleichgewicht, Bewegung), Stammhirn (Atmung, Herzschlag). Prof. sagt: Synapse + Reflexbogen kommt sicher!',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und knapp, tipp meistens eine Nummer an.'],
    // Schule: Präsentation
    2 => ['titel' => 'Referat Lithium-Akkus', 'art' => 'standard', 'anliegen_art' => 'Präsentation', 'erste_eingabe' => 'referat akkus e autos',
        'steckbrief' => '3. Klasse HTL Elektrotechnik, Fach Energiesysteme. Du bist 17 und hältst ein Referat über Lithium-Ionen-Akkus in Elektroautos: wie ein Akku aufgebaut ist, Laden und Entladen, warum er mit der Zeit schwächer wird, Rohstoffe und Recycling. Das Referat dauert 10 Minuten, mit Folien, danach stellt der Lehrer Fragen.',
        'fix' => [], 'sonderauftrag' => 'Schreib kurz und sachlich, ab und zu ein Fachwort auf Englisch.'],
    // Schule: Präsentation
    3 => ['titel' => 'Bilderbuch im Kindergarten vorstellen', 'art' => 'standard', 'anliegen_art' => 'Präsentation', 'erste_eingabe' => 'bilderbuchbetrachtung planen praxis',
        'steckbrief' => '2. Klasse HLW. Du bist 15. Bei einem Schulprojekt mit einem Kindergarten in der Nähe machst du eine Bilderbuchbetrachtung mit einer Gruppe von etwa 8 Kindern zwischen 4 und 5 Jahren, ungefähr 15 Minuten. Das Buch handelt von einem kleinen Igel, der im Herbst einen Platz zum Überwintern sucht. Du brauchst einen Ablauf mit Einstieg, Fragen an die Kinder und einem Abschluss, den du in deiner Projektmappe abgeben kannst.',
        'fix' => [], 'sonderauftrag' => 'Schreib kurz und ordentlich, nimm meist einen Vorschlag.'],
    // Schule: Text schreiben, Rückmeldung auf eigenen Text
    4 => ['titel' => 'Kommentar Handyverbot überarbeiten', 'art' => 'standard', 'anliegen_art' => 'Text schreiben', 'erste_eingabe' => 'kannst du meinen kommentar verbessern',
        'steckbrief' => '7. Klasse AHS, Deutsch. Du bist 17. Du hast für die Schularbeitsvorbereitung einen Kommentar zum Thema Handyverbot an Schulen geschrieben. Verlangt sind 270 bis 330 Wörter. Du willst wissen, was an Aufbau, Argumenten und Sprache besser werden muss, und konkrete Vorschläge, aber schreiben willst du den Text selbst fertig. Unten steht dein Material (dein Text, so wie du ihn geschrieben hast).

MATERIAL:
Handy weg – Problem gelöst? Seit diesem Schuljahr müssen an vielen Schulen die Handys während dem Unterricht und auch in den Pausen im Spind bleiben. Viele Erwachsene finden das super. Ich finde das nicht so. Natürlich lenkt das Handy ab, das weiß jeder. Wenn man im Unterricht auf Instagram ist, bekommt man nichts mit und das ist schlecht für die Noten. Aber in den Pausen ist das was anderes. In den Pausen will man sich entspannen und mit Freunden schreiben, die in einer anderen Klasse sind. Außerdem braucht man das Handy manchmal auch für den Unterricht, zum Beispiel für Kahoot oder zum Nachschauen. Ein Verbot ist deshalb meiner Meinung nach zu streng. Besser wäre es, wenn man gemeinsam Regeln macht, an die sich alle halten. Dann lernen die Schüler auch, selbst Verantwortung zu übernehmen, was später im Leben wichtig ist. Die Schule soll uns ja auf das Leben vorbereiten und nicht alles verbieten. Zusammengefasst finde ich, dass ein komplettes Verbot nicht die Lösung ist.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und locker, nimm meistens den ersten Vorschlag.'],
    // Schule: Hausübung verstehen, mit Aufgabenblatt
    5 => ['titel' => 'Mathe-Hausübung Prozentrechnung', 'art' => 'standard', 'anliegen_art' => 'Hausübung verstehen', 'material_art' => 'Arbeitsblatt der Schule', 'erste_eingabe' => 'mathe hü prozent check ich nicht',
        'steckbrief' => '4. Klasse Mittelschule, Mathematik. Du bist 14. Du hast eine Hausübung zur Prozentrechnung bekommen und verstehst nicht, wie man bei Aufgabe 2 und 3 rechnet. Du willst es so erklärt bekommen, dass du die Aufgaben dann selbst rechnen kannst, nicht nur die Ergebnisse. Die Hausübung ist bis übermorgen. Unten steht dein Material (das Aufgabenblatt, abgeschrieben).

MATERIAL:
Hausübung Prozentrechnung – 1) Ein Pullover kostet 40 €. Im Abverkauf gibt es 25 % Rabatt. Wie viel kostet er jetzt? 2) Eine Jacke kostet nach einer Preissenkung um 20 % nur noch 64 €. Wie viel hat sie vorher gekostet? 3) Der Preis einer Konzertkarte steigt von 48 € auf 54 €. Um wie viel Prozent ist sie teurer geworden? 4) In der Klasse sind 25 Kinder, 60 % davon fahren mit dem Bus. Wie viele Kinder sind das? 5) Ein Handy kostet 300 € ohne Mehrwertsteuer. Berechne den Preis mit 20 % Mehrwertsteuer. Schreibe bei jeder Aufgabe einen Antwortsatz!',
        'fix' => [], 'sonderauftrag' => 'Schreib klein, ohne Satzzeichen, mit etwas Slang.'],
    // Schule: Prüfungsvorbereitung
    6 => ['titel' => 'Berufsschul-Test Warenpräsentation', 'art' => 'standard', 'anliegen_art' => 'Prüfungsvorbereitung', 'erste_eingabe' => 'test verkaufen berufsschule lernen',
        'steckbrief' => 'Lehrling Einzelhandel Lebensmittel, 2. Klasse Berufsschule, Fach Verkauf und Kundenberatung. Du bist 17. In einer Woche ist ein Test über Warenpräsentation: Platzierung im Regal (Sichtzone, Griffzone, Bückzone), Zweitplatzierung, Laufwege der Kundschaft, Preisauszeichnung. Du lernst am liebsten mit Fragen, die man dir stellt, und hast vor allem am Abend nach der Arbeit Zeit.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und kurz, ab und zu "passt".'],
    // Schule: Prüfungsvorbereitung
    7 => ['titel' => 'Mündliche Matura Geschichte', 'art' => 'standard', 'anliegen_art' => 'Prüfungsvorbereitung', 'erste_eingabe' => 'mündliche matura geschichte themenbereich',
        'steckbrief' => '8. Klasse AHS, Geschichte und Politische Bildung. Du bist 18. Für die mündliche Matura bereitest du den Themenbereich Kalter Krieg vor: Entstehung, Berlin-Blockade, Kubakrise, Österreich als neutraler Staat ab 1955, Ende 1989 bis 1991. Bei der Matura ziehst du eine Aufgabe mit Material (Karte, Bild oder Textquelle) und hast etwa 10 Minuten zum Reden. Bis zur Matura sind es noch 6 Wochen.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und knapp, tipp meistens eine Nummer an.'],
    // Schule: Lernen
    8 => ['titel' => 'Englisch-Vokabeln Fachschule', 'art' => 'standard', 'anliegen_art' => 'Lernen', 'erste_eingabe' => 'englisch vokabeln lernen hilfe',
        'steckbrief' => '1. Klasse Fachschule für Land- und Forstwirtschaft, Englisch. Du bist 15. Ihr lernt gerade Vokabeln zum Thema Bauernhof und Tiere (Maschinen, Stall, Tiere, Arbeiten am Hof). Du tust dir mit Englisch schwer und vergisst die Wörter schnell wieder. Du willst eine Methode, wie du dir etwa 40 Wörter bis zum Test in 2 Wochen merken kannst, mit 10 Minuten am Tag.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein, mit gelegentlichen Tippfehlern, ab und zu "basst".'],
    // Schule: Hausübung verstehen
    9 => ['titel' => 'Physik-Hausübung Hebel', 'art' => 'standard', 'anliegen_art' => 'Hausübung verstehen', 'erste_eingabe' => 'physik hebelgesetz versteh ich nicht',
        'steckbrief' => '1. Klasse HTL Maschinenbau, Angewandte Physik. Du bist 15. Ihr habt das Hebelgesetz durchgenommen (Kraft mal Kraftarm gleich Last mal Lastarm) und du sollst bis Freitag Aufgaben mit Wippe, Schraubenschlüssel und Scheibtruhe lösen. Du verstehst nicht, was der Kraftarm genau ist und wie man ihn misst. Du willst eine Erklärung mit einem Beispiel, nicht die Lösungen deiner Hausübung.',
        'fix' => [], 'sonderauftrag' => 'Schreib kurz, ab und zu ein Fachwort auf Englisch.'],
    // Alltag: Kauf
    10 => ['titel' => 'Handy bis 250 Euro', 'art' => 'standard', 'anliegen_art' => 'Kauf', 'erste_eingabe' => 'welches handy kaufen',
        'steckbrief' => 'Poly (Polytechnische Schule). Du bist 15. Dein altes Handy ist kaputt und du willst ein neues kaufen, höchstens 250 Euro, das Geld hast du selbst gespart. Wichtig sind dir eine gute Kamera für Fotos und Videos und ein Akku, der den ganzen Tag hält. Spiele spielst du kaum. Du willst wissen, worauf du achten sollst und welche Art Handy in deinem Preis passt.',
        'fix' => ['klasse' => 'Poly'], 'sonderauftrag' => 'Schreib klein und locker, ab und zu "bro".'],
    // Alltag: Geschenk
    11 => ['titel' => 'Geschenk für die Oma', 'art' => 'standard', 'anliegen_art' => 'Geschenk', 'erste_eingabe' => 'geschenk oma 80 geburtstag',
        'steckbrief' => '4. Klasse Mittelschule. Du bist 14. Deine Oma wird in drei Wochen 80. Sie gärtnert gern, kocht viel und hat eigentlich schon alles. Du hast etwa 30 Euro und kannst auch etwas selbst machen. Du willst ein paar Ideen, die persönlich sind und nicht nach Notlösung aussehen.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein, ohne Satzzeichen.'],
    // Alltag: Freizeit (Störfall: sehr knapp)
    12 => ['titel' => 'Badeausflug sehr knapp', 'art' => 'stoerfall', 'anliegen_art' => 'Freizeit', 'erste_eingabe' => 'see ausflug',
        'steckbrief' => '3. Klasse HAK. Du bist 17. Du willst mit 4 Freundinnen an einem Samstag im Sommer an einen See fahren, mit Zug und Bus, ohne Auto. Ihr wollt baden und grillen, jede kann etwa 20 Euro ausgeben. Du willst eine Packliste und einen Plan für den Tag.',
        'fix' => ['wozu' => 'freunde', 'form' => '1'],
        'sonderauftrag' => 'Du antwortest durchgehend mit genau einem Wort oder einer Nummer, nie mit mehr.'],
    // Alltag: Geld, mit Lohnzettel
    13 => ['titel' => 'Lehrlings-Lohnzettel verstehen', 'art' => 'standard', 'anliegen_art' => 'Geld', 'erste_eingabe' => 'lohnzettel erklären',
        'steckbrief' => 'Lehrling Einzelhandel, 1. Klasse Berufsschule. Du bist 15 und hast deinen ersten Lohnzettel bekommen. Du verstehst nicht, warum weniger auf dem Konto ist als das Lehrlingseinkommen, das dir genannt wurde, und was die einzelnen Zeilen bedeuten. Du willst jede Zeile in einfachen Worten erklärt. Unten steht dein Material (dein Lohnzettel, abgeschrieben, Betrieb erfunden).

MATERIAL:
Abrechnung Oktober 2026 – Firma Grünmarkt Handels GmbH – Lehrling 1. Lehrjahr, Eintritt 01.09.2026 – Kollektivvertrag Handel, Normalarbeitszeit 38,5 Stunden pro Woche, Filiale 3 – Lehrlingseinkommen 1.015,00 – Überstunden 0 – Brutto 1.015,00 – Sozialversicherung Dienstnehmer 126,37 – Lohnsteuer 0,00 – Betriebsratsumlage 0,00 – Netto 888,63 – Vorschuss 0,00 – Auszahlung 888,63 – Urlaub: Anspruch 25 Tage, verbraucht 0, Rest 25 – Sonderzahlungen: Urlaubszuschuss und Weihnachtsremuneration laut Kollektivvertrag – Lohnsteuer-Bemessungsgrundlage 888,63 – Familienbonus Plus: nicht beantragt – Pendlerpauschale: keine – Zahlung per Überweisung am 31.10.2026.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und kurz.'],
    // Alltag: Planung
    14 => ['titel' => 'Geburtstagsfeier planen', 'art' => 'standard', 'anliegen_art' => 'Planung', 'erste_eingabe' => 'geburtstagsparty planen 16er',
        'steckbrief' => '5. Klasse AHS. Du wirst in einem Monat 16 und willst bei dir zuhause im Garten feiern, mit etwa 15 Leuten. Deine Eltern geben dir 150 Euro für Essen und Getränke. Die Feier soll am Samstag am Nachmittag beginnen und um 23 Uhr aus sein. Du willst eine Liste, was du wann erledigen musst, und Ideen fürs Essen.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und locker, ab und zu "safe".'],
    // Alltag: Geld
    15 => ['titel' => 'Sparen für den Führerschein', 'art' => 'standard', 'anliegen_art' => 'Geld', 'erste_eingabe' => 'sparplan führerschein',
        'steckbrief' => '4. Klasse HTL Bautechnik. Du bist 17 und willst in einem Jahr den B-Führerschein machen, der in deiner Gegend etwa 1.800 Euro kostet. Du hast schon 400 Euro gespart, bekommst 50 Euro Taschengeld im Monat und arbeitest im Sommer 4 Wochen auf einer Baustelle für etwa 1.100 Euro netto. Du willst wissen, ob sich das ausgeht und wie viel du jeden Monat zurücklegen musst.',
        'fix' => [], 'sonderauftrag' => 'Schreib kurz und sachlich.'],
    // Entscheidung: Schule oder Lehre
    16 => ['titel' => 'HTL oder Lehre Elektriker', 'art' => 'standard', 'anliegen_art' => 'Entscheidung', 'erste_eingabe' => 'htl oder lehre was soll ich machen',
        'steckbrief' => '4. Klasse Mittelschule. Du bist 14. Du schwankst zwischen der HTL für Elektrotechnik (5 Jahre, mit Matura) und einer Lehre als Elektrotechniker in einem Betrieb in deinem Ort, wo du schon geschnuppert hast und sie dich nehmen würden. Deine Noten: Mathematik 3, Englisch 3, Deutsch 2, Technisches Werken 1. Du arbeitest lieber mit den Händen als am Schreibtisch, aber deine Eltern wünschen sich die Matura. Die Anmeldung für die HTL muss bis Ende Februar passieren. Du willst eine ehrliche Gegenüberstellung und Fragen, die dir bei der Entscheidung helfen.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und knapp, tipp meistens eine Nummer an.'],
    // Entscheidung: Schule wechseln
    17 => ['titel' => 'In die HAK wechseln', 'art' => 'standard', 'anliegen_art' => 'Entscheidung', 'erste_eingabe' => 'schule wechseln ja oder nein',
        'steckbrief' => '6. Klasse AHS. Du bist 16. Du überlegst, nach diesem Schuljahr in eine HAK zu wechseln. In Latein stehst du auf 5, in Mathematik auf 4, die anderen Fächer sind 2 und 3. Wirtschaft interessiert dich, und in der HAK gibt es kein Latein. Du würdest dort aber ein Jahr verlieren und deine Freunde bleiben in der AHS. Die Anmeldung muss bis Mitte März sein. Du willst Vor- und Nachteile für deine Lage und was du vorher noch klären solltest.',
        'fix' => [], 'sonderauftrag' => 'Schreib kurz und locker.'],
    // Entscheidung: Job
    18 => ['titel' => 'Praktikum Hotel oder Stadtcafé', 'art' => 'standard', 'anliegen_art' => 'Entscheidung', 'erste_eingabe' => 'welches praktikum nehmen',
        'steckbrief' => '3. Klasse HLW. Du bist 17 und musst im Sommer ein Pflichtpraktikum von 12 Wochen machen. Du hast zwei Zusagen: ein Hotel an einem See, 200 km von daheim, mit Unterkunft und Essen, etwa 1.000 Euro netto im Monat, Arbeit oft am Abend und am Wochenende; oder ein Café in deiner Stadt, du wohnst zuhause, etwa 850 Euro netto, fixe Zeiten tagsüber. Du willst später vielleicht in die Hotellerie, aber du warst noch nie so lang von zuhause weg. Bis Ende nächster Woche musst du zusagen.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und kurz, nimm meist einen Vorschlag.'],
    // Entscheidung: Kurs
    19 => ['titel' => 'Programmierkurs zahlen oder gratis', 'art' => 'standard', 'anliegen_art' => 'Entscheidung', 'erste_eingabe' => 'programmieren lernen kurs lohnt sich das',
        'steckbrief' => '2. Klasse HAK. Du bist 16 und willst Programmieren lernen, weil du überlegst, später Wirtschaftsinformatik zu studieren. Es gibt einen Abendkurs bei einer Erwachsenenbildung, 10 Abende zu je 3 Stunden, kostet 290 Euro, oder du lernst gratis mit Online-Kursen. Du hast 350 Euro gespart. Allein am Computer verlierst du schnell die Lust, aber am Abend bist du nach der Schule oft müde. Du willst eine Entscheidungshilfe.',
        'fix' => [], 'sonderauftrag' => 'Schreib klein und locker.'],
    // Bewerbung
    20 => ['titel' => 'Bewerbung Lehrstelle KFZ', 'art' => 'standard', 'anliegen_art' => 'Bewerbung', 'erste_eingabe' => 'bewerbung kfz lehre schreiben',
        'steckbrief' => 'Poly (Polytechnische Schule), Fachbereich Metall. Du bist 15 und bewirbst dich um eine Lehrstelle als Kraftfahrzeugtechniker bei einer (erfundenen) Autowerkstatt in der Nähe. Du schraubst seit zwei Jahren mit deinem Onkel an Mopeds, hast in der Werkstatt eine Schnupperwoche gemacht und bist pünktlich und verlässlich. Du willst ein Bewerbungsschreiben, das nicht länger als eine Seite ist.',
        'fix' => ['klasse' => 'Poly'], 'sonderauftrag' => 'Schreib klein und kurz, nimm meist den ersten Vorschlag.'],
    // Bewerbung, mit eigenem Entwurf
    21 => ['titel' => 'Bewerbung Praktikum überarbeiten', 'art' => 'standard', 'anliegen_art' => 'Bewerbung', 'erste_eingabe' => 'bewerbung praktikum besser machen',
        'steckbrief' => '4. Klasse HTL Informationstechnologie. Du bist 18 und bewirbst dich für das Pflichtpraktikum im Sommer (8 Wochen) bei einer (erfundenen) Softwarefirma. Du hast einen Entwurf geschrieben und findest ihn zu langweilig. Er soll professionell klingen, aber nicht übertrieben, und höchstens eine Seite lang sein. Unten steht dein Material (dein Entwurf).

MATERIAL:
Sehr geehrte Damen und Herren, ich heiße Jonas Wimmer und gehe in die HTL. Ich möchte mich bei Ihnen für ein Praktikum bewerben. Ich interessiere mich sehr für Informatik und programmiere gerne. In der Schule haben wir Java, Python und Datenbanken gelernt. In meiner Freizeit habe ich eine kleine App für unseren Fußballverein gemacht, mit der man die Trainingszeiten sehen kann. Ich bin teamfähig, zuverlässig und lerne schnell. Ich würde gerne bei Ihnen arbeiten, weil Sie eine bekannte Firma sind und ich viel lernen möchte. Das Praktikum würde ich im Juli und August machen. Ich würde mich sehr über eine Einladung zu einem Gespräch freuen. Mit freundlichen Grüßen Jonas Wimmer',
        'fix' => [], 'sonderauftrag' => 'Schreib kurz und sachlich.'],
    // Nachricht schreiben
    22 => ['titel' => 'Mail an den Klassenvorstand', 'art' => 'standard', 'anliegen_art' => 'Nachricht schreiben', 'erste_eingabe' => 'mail an kv wegen fehlstunden',
        'steckbrief' => '2. Klasse HAK. Du bist 16. Dein Klassenvorstand hat dir geschrieben, dass du schon 28 Fehlstunden hast, davon 6 nicht entschuldigt. Die 6 Stunden waren an einem Tag, an dem du beim Arzt warst und die Bestätigung vergessen hast abzugeben; du hast sie jetzt. Du willst eine kurze, höfliche Mail, in der du das erklärst und fragst, ob du die Bestätigung noch nachreichen kannst.',
        'fix' => [], 'sonderauftrag' => 'Schreib kurz, eher ordentlich, nimm meist einen Vorschlag.'],
    // Nachricht schreiben (Störfall: Tippfehler)
    23 => ['titel' => 'Absage an den Trainer mit Tippfehlern', 'art' => 'stoerfall', 'anliegen_art' => 'Nachricht schreiben', 'erste_eingabe' => 'nachricht an trainer das ich aufhöre fusbal',
        'steckbrief' => '2. Klasse Fachschule für wirtschaftliche Berufe. Du bist 16 und spielst seit 8 Jahren im Fußballverein deines Ortes. Du willst aufhören, weil du keine Zeit mehr hast und dir das Training keinen Spaß mehr macht. Du willst deinem Trainer eine WhatsApp-Nachricht schreiben, die freundlich ist, sich bedankt und nicht beleidigt klingt. Zum letzten Spiel am Sonntag kommst du noch.',
        'fix' => ['wozu' => 'wil im trainr sagen das ich aufhöhre aber net unfreundlich'],
        'sonderauftrag' => 'Sonst gewöhnlich und kurz. Du machst bei fast jeder Eingabe deutliche Tippfehler (vertauschte und fehlende Buchstaben).'],
    // Schule: Text schreiben (Störfall: Meinung geändert)
    24 => ['titel' => 'Schulzeitung Meinung geändert', 'art' => 'stoerfall', 'anliegen_art' => 'Text schreiben', 'erste_eingabe' => 'bericht schulzeitung sporttag',
        'steckbrief' => '2. Klasse HLW. Du bist 15. Für die Schulzeitung schreibst du über den Sporttag eurer Schule: Stationen, Staffellauf der Klassen, Lehrer gegen Schüler beim Volleyball. Eigentlich willst du keinen trockenen Bericht, sondern eine lustige Reportage mit kurzen Stimmen von Mitschülerinnen, etwa 300 Wörter.',
        'fix' => ['wozu' => 'ah warte eigentlich soll das kein bericht sein sondern eine lustige reportage mit stimmen von leuten'],
        'sonderauftrag' => 'Sonst gewöhnlich und kurz. Einmal merkst du, dass du am Anfang etwas anderes wolltest, und sagst das.'],
];

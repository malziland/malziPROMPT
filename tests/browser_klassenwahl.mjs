// Browser-Test der Klassenwahl (Entscheidung klassenwahl-und-lehrplan) und des ganzen Ablaufs auf der echten Seite, mit Schein-KI: Chrome headless, Handybreite 390. Die
// Klassenwahl ist der Startbildschirm: Schule und Klasse antippen (Maus und Tastatur), dann Idee und AUFGABE mit dem Ring ab 1/7, dann alle
// Schritte mit „Weiter“ (Entscheidung fragen) bis zum fertigen Prompt. Dieser Einstieg ruft die Teile in tests/browser/ der Reihe nach; jeder
// Abschnitt beginnt dort, wo der vorige aufgehört hat, die Reihenfolge ist also Teil der Prüfung.
// Aufruf: node tests/browser_klassenwahl.mjs <url> [<ordner für Bildschirmfotos>]   (rauchtest.sh startet den Server)
// Braucht nur node (ab 22, eingebautes WebSocket) und Chrome; CHROME=… setzt den Pfad.
import { startbildschirm, infoteil, schulenAntippen, klasseMitTastatur, ideeBildschirm } from './browser/klassenwahl.mjs';
import {
  aufgabeAntippen, eckdatenAntippen, inhalteUndHilfe, wozuUndZurueck,
  formAusAnfrage3, passtWennUndVorbild, abschlussfrageUndPrompt,
} from './browser/schritte.mjs';
import { zurueckVomPrompt, eckdatumAendern, schlussUndCode, codeAufgebraucht, umfangUndAusgabe, bauenAbbrechen } from './browser/zurueck.mjs';
import { eckdatenOhneKnoepfe, eigeneAufgabe } from './browser/eckdaten.mjs';
import { ohneBewegung, praesentation, weissIchNochNicht, lernen, bewerbung, eigeneAufgabeMitStichwort } from './browser/beispiele.mjs';
import { poly, klasseOhneBewegung, ideeBehalten, ideeAbbrechen, anfrage2Abbrechen } from './browser/abbruch.mjs';
import {
  zurueckBeimWarten, deutungAbbrechen, dochEinVorschlag, fotoUndFehlermeldung, neuladenBeimWarten,
  neuerPrompt, eindeutigeIdee, maskierung, infoteilVomImpressum,
} from './browser/seitenablauf.mjs';
import {
  abgelehntBehaeltAlles, hinweisBehaeltEingabe, eingebautOhneNein, infoteilFokus, schmalUndGross,
} from './browser/meldungen.mjs';
import { bisFertig, promptKopieren, nichtVergessen, bauenSendetAlles, klicksperre, wartegrenze, ton } from './browser/fertig.mjs';
import { abschliessen, chromeStarten, pruefe, skriptfehler } from './browser/chrome.mjs';

const [url, bilder] = process.argv.slice(2);
await chromeStarten(process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', url, bilder);

await startbildschirm();
await infoteil();
await schulenAntippen();
await klasseMitTastatur();
await ideeBildschirm();

await aufgabeAntippen();
await eckdatenAntippen();
await inhalteUndHilfe();
await wozuUndZurueck();
await formAusAnfrage3();
await passtWennUndVorbild();
await abschlussfrageUndPrompt();

await zurueckVomPrompt();
await eckdatumAendern();

await eckdatenOhneKnoepfe();
await eigeneAufgabe();

await schlussUndCode();
await codeAufgebraucht();
await umfangUndAusgabe();
await bauenAbbrechen();

await ohneBewegung();
await praesentation();
await weissIchNochNicht();
await lernen();
await bewerbung();
await eigeneAufgabeMitStichwort();

await poly();
await klasseOhneBewegung();
await ideeBehalten();
await ideeAbbrechen();
await anfrage2Abbrechen();

await zurueckBeimWarten();
await deutungAbbrechen();
await dochEinVorschlag();
await fotoUndFehlermeldung();
await neuladenBeimWarten();
await neuerPrompt();
await eindeutigeIdee();
await maskierung();
await infoteilVomImpressum();

await abgelehntBehaeltAlles();
await hinweisBehaeltEingabe();
await eingebautOhneNein();
await infoteilFokus();
await schmalUndGross();

await bisFertig();
await promptKopieren();
await nichtVergessen();
await bauenSendetAlles();
await klicksperre();
await wartegrenze();
await ton();

pruefe('keine Skriptfehler auf der Seite', skriptfehler.length === 0, skriptfehler.join(' | '));
abschliessen();

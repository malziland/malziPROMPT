// Die drei Beispiele des gewählten Entwurfs (Entscheidung ablauf: Präsentation, Lernen, Text) mit Bildschirmfotos gebaut-*.png: nach
// der AUFGABE das offene Stichwort (mit „Weiß ich noch nicht“), dann Eckdaten, Inhalte, Hilfe-Frage, WOZU nur wenn offen.
import { foto, js, klick, pruefe, s, warte } from './chrome.mjs';
import {
  aufgabeDa, eckAn, eckDa, eckKnoepfe, eckZeilen, formDa3, h2, knoepfe, markiert, prompt, ringIst, schluss, stand, stichDa, wartet,
  weiterAus, zustand,
} from './ausdruecke.mjs';
import { beispiel, bremse, eckTipp, tippFeld, tippIdee, zurueckBis } from './handgriffe.mjs';

export async function ohneBewegung() {
  await s('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
}

// a) Präsentation: Stichwort, Eckdaten, Inhalte, WOZU mit offener Frage, Anfrage 3
export async function praesentation() {
  await beispiel(1, 4, 'präsentation über einen lehrberuf für berufsorientierung');
  pruefe('Präsentation: „Welcher Beruf?“ mit Ring 1/7 „danach: noch AUFGABE“, zwei Beispiele und „Weiß ich noch nicht“, Schreibfeld offen, Weiter gesperrt',
    await warte(stichDa('Welcher Beruf?', 'danach: noch AUFGABE'))
    && JSON.stringify(await js(knoepfe)) === '["Tischler/in","Friseur/in","Weiß ich noch nicht"]'
   && await js(`document.querySelector('h2 em')?.textContent==='Beruf?'&&document.querySelector('#grossfeld').placeholder==='Schreib hier, welcher Beruf es ist …'&&!document.querySelector('[data-selbst]')`)
    && await js(weiterAus) === true);
  await klick('.opt[data-i="0"]');
  const tippErsetzt = JSON.stringify(await js(markiert));
  await tippFeld('Elektrotechniker');
  pruefe('Stichwort: Antippen markiert, Tippen hebt die Markierung auf, Weiter frei', tippErsetzt === '["true","false","false"]'
      && JSON.stringify(await js(markiert)) === '["false","false","false"]' && await js(weiterAus) === false);
  await foto('gebaut-praesentation-1-stichwort.png');
  await klick('[data-weiter]');
  pruefe('Präsentation: Eckdaten mit „Eingebaut: Elektrotechniker“, Anfrage 2 läuft schon', await warte(eckDa('Noch zwei kurze Fragen'))
      && await js(`document.querySelector('.ki')?.textContent.trim()==='Eingebaut: Elektrotechniker'`));
  await eckTipp(0, 1); await eckTipp(1, 0);
  await foto('gebaut-praesentation-2-eckdaten.png');
  await klick('[data-weiter]');
  await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000);
  for (const i of [0, 1, 2, 4, 5]) await klick(`.opt[data-i="${i}"]`);
  await foto('gebaut-praesentation-3-inhalte.png');
  await klick('[data-weiter]'); await warte(`/Hilfe\\?$/.test(${h2})`, 10000); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  pruefe('Präsentation: WOZU fragt nur das Offene („Warum gerade dieser Beruf?“)', await warte(ringIst('3/7', 'danach: FORM'))
      && (await js(h2)) === 'Warum gerade dieser Beruf?');
  await bremse(true); await klick('.opt[data-i="0"]'); await klick('[data-weiter]'); await warte(wartet);
  await foto('gebaut-praesentation-4-warten.png');
  await bremse(false);
  await warte(formDa3, 10000); await klick('.opt[data-i="0"]'); await klick('.opt[data-i="1"]');
  await foto('gebaut-praesentation-5-form.png');
  await klick('[data-weiter]');
  await warte(ringIst('6/7', 'danach: ERST FRAGEN, ist fix'));
  await klick('.opt[data-i="0"]');
  await klick('.opt[data-i="1"]');
  await klick('[data-weiter]');
  await warte(`${h2}==='Hast du ein Blatt dazu?'`);
  await klick('.opt[data-i="0"]');
  await klick('[data-weiter]');
  await warte(schluss);
  await klick('[data-weiter]');
  pruefe('Präsentation: fertiger Prompt mit Stichwort in der AUFGABE und den Eckdaten in FORM',
    await warte(`!!document.querySelector('#kopieren')&&!!(${prompt})`, 10000)
   && await js(`(()=>{const p=${prompt};return /^AUFGABE: .*Elektrotechniker/m.test(p)&&/^FORM: Die Präsentation dauert 5 Minuten\\. /m.test(p)&&/^HINTERGRUND: .*Ich halte die Präsentation allein\\./m.test(p)})()`), await js(prompt));
  await foto('gebaut-praesentation-6-fertig.png');
  pruefe('Präsentation: Anfrage 2 kannte AUFGABE und Stichwort',
    await js(`${stand}.verlauf[2]?.content.includes('STICHWORT (Antwort auf „Welcher Beruf?“): Elektrotechniker')`), await js(`${stand}.verlauf[2]?.content`));
}

// „Weiß ich noch nicht“: zurück zum Stichwort, AUFGABE bleibt allgemein, ERST FRAGEN bleibt der fixe Satz (Entscheidung sieben-bausteine)
export async function weissIchNochNicht() {
  await zurueckBis(`${h2}==='Welcher Beruf?'`, 12);
  pruefe('zurück zum Stichwort: der getippte Text steht wieder im Feld', await warte(stichDa('Welcher Beruf?', 'danach: noch AUFGABE'))
      && await js(`document.querySelector('#grossfeld').value==='Elektrotechniker'`), await js(zustand));
  await klick('.opt[data-i="2"]'); await klick('[data-weiter]');
  pruefe('„Weiß ich noch nicht“: Eckdaten behalten ihre Wahl (keine Frage zweimal), Anfrage 2 kommt neu', await warte(eckDa('Noch zwei kurze Fragen'))
      && JSON.stringify(await js(eckAn)) === '["010","100"]'
    && await js(`(()=>{const st=${stand};return st.wahl.stichwort===''&&!('inhalte' in st.wahl)&&st.verlauf.length===2})()`), await js(zustand));
  await klick('[data-weiter]');
  await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000);
  await klick('[data-weiter]'); await warte(`/Hilfe\\?$/.test(${h2})`, 10000); await klick('[data-weiter]');
  await warte(ringIst('3/7', 'danach: FORM')); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(formDa3, 10000); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(ringIst('6/7', 'danach: ERST FRAGEN, ist fix')); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  // das Vorbild von vorher ist noch markiert
  await warte(`${h2}==='Hast du ein Blatt dazu?'`);
  await klick('[data-weiter]');
  await warte(schluss);
  await klick('[data-weiter]');
  pruefe('„Weiß ich noch nicht“ und leere Inhalte: ERST FRAGEN ist der fixe Satz, keine offene Frage des Ablaufs im Prompt (Entscheidung sieben-bausteine), kein Beruf in der AUFGABE, kein Stoff-Satz im HINTERGRUND, Eckdaten je im Baustein ihres Zwecks',
    await warte(`!!document.querySelector('#kopieren')&&!!(${prompt})`, 10000)
    && await js(`${stand}.verlauf[2]?.content.includes('STICHWORT (Antwort auf „Welcher Beruf?“): noch offen')`)
   && await js(`(()=>{const p=${prompt};return /^ERST FRAGEN: Wenn dir etwas Wichtiges fehlt, frag mich zuerst\\. Sonst leg los\\.$/m.test(p)&&!/Welcher Beruf|Was soll vorkommen|Frag mich zuerst:/.test(p)&&!/^HINTERGRUND:.*(?:drankommt|Frag mich)/m.test(p)&&!/Elektrotechniker|Gemeint ist/.test(p)&&/^FORM: Die Präsentation dauert 5 Minuten\\. /m.test(p)})()`), await js(prompt) + ' ' + await js(zustand));
}

// b) Lernen: Stichwort aus den Beispielen, zwei Eckdaten mit Umrechnung, WOZU fragt nur nach der Note
export async function lernen() {
  await beispiel(5, 3, 'ich muss für den geschichte test lernen');
  pruefe('Lernen: „Welcher Stoff?“', await warte(stichDa('Welcher Stoff?', 'danach: noch AUFGABE'))
      && JSON.stringify(await js(knoepfe)) === '["Französische Revolution","Erster Weltkrieg","Weiß ich noch nicht"]');
  await klick('.opt[data-i="0"]');
  await foto('gebaut-lernen-1-stichwort.png');
  await klick('[data-weiter]');
  pruefe('Lernen: Eckdaten mit Tagen und Wochen (Server rechnet um) und Minuten pro Tag', await warte(eckDa('Noch zwei kurze Fragen'))
    && JSON.stringify(await js(eckZeilen)) === '["Wie lange hast du noch bis zum Test?","Wie viel Zeit hast du jeden Tag zum Lernen?"]'
    && JSON.stringify(await js(eckKnoepfe)) === JSON.stringify([['3Tage', '1Woche', '2Wochen'], ['15Minuten', '30Minuten', '60Minuten']]));
  await eckTipp(0, 1); await eckTipp(1, 1);
  await foto('gebaut-lernen-2-eckdaten.png');
  await klick('[data-weiter]'); await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000);
  for (const i of [0, 1, 2, 3, 4]) await klick(`.opt[data-i="${i}"]`);
  await foto('gebaut-lernen-3-inhalte.png');
  await klick('[data-weiter]');
  pruefe('Lernen: „Wobei brauchst du beim Lernen am meisten Hilfe?“ mit „danach: WOZU“', await warte(ringIst('2/7', 'danach: WOZU'), 10000)
      && (await js(h2)) === 'Wobei brauchst du beim Lernen am meisten Hilfe?', await js(zustand));
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  pruefe('Lernen: WOZU fragt nur das Offene („Wird der Test benotet?“)', await warte(ringIst('3/7', 'danach: FORM'))
      && (await js(h2)) === 'Wird der Test benotet?', await js(zustand));
  await klick('.opt[data-i="0"]'); await bremse(true); await klick('[data-weiter]'); await warte(wartet);
  pruefe('Lernen: Wartekarte mit Woche und Minuten',
    await js(`document.querySelector('.wartekarte .klein')?.textContent==='Gleich kommen Vorschläge, die zu 1 Woche bis zum Test und 30 Minuten pro Tag passen.'`));
  await foto('gebaut-lernen-4-warten.png');
  await bremse(false);
  await warte(formDa3, 10000); await klick('.opt[data-i="0"]'); await klick('.opt[data-i="1"]');
  await foto('gebaut-lernen-5-form.png');
  await klick('[data-weiter]');
  await warte(ringIst('6/7', 'danach: ERST FRAGEN, ist fix'));
  await klick('.opt[data-i="0"]');
  await klick('.opt[data-i="1"]');
  await klick('[data-weiter]');
  await warte(`${h2}==='Hast du ein Blatt dazu?'`);
  await klick('.opt[data-i="0"]');
  await klick('[data-weiter]');
  await warte(schluss);
  await klick('[data-weiter]');
  pruefe('Lernen: fertiger Prompt mit „Der Test ist in 1 Woche. Ich habe pro Tag 30 Minuten zum Lernen.“ und dem Zweck',
    await warte(`!!document.querySelector('#kopieren')&&!!(${prompt})`, 10000)
   && await js(`(()=>{const p=${prompt};return /^HINTERGRUND: .*Der Test ist in 1 Woche\\. Ich habe pro Tag 30 Minuten zum Lernen\\./m.test(p)&&!/^FORM: .*(?:Woche|pro Tag)/m.test(p)&&/^WOZU: Der Test zählt für die Note, und ich will eine gute Note schaffen\\.$/m.test(p)&&/Französische Revolution/.test(p)})()`), await js(prompt));
  await foto('gebaut-lernen-6-fertig.png');
}

// c) Text (Bewerbung): Stichwort ohne Beispiele, zwei Werte in zwei Spalten, WOZU entfällt
export async function bewerbung() {
  await beispiel(2, 0, 'bewerbung für eine lehrstelle als kfz-techniker, ich hab schon geschnuppert');
  pruefe('Text: „Bei welchem Betrieb?“ nur mit „Weiß ich noch nicht“', await warte(stichDa('Bei welchem Betrieb?', 'danach: noch AUFGABE'))
      && JSON.stringify(await js(knoepfe)) === '["Weiß ich noch nicht"]');
  await tippFeld('Autowerkstatt Lindner');
  await foto('gebaut-text-1-stichwort.png');
  await klick('[data-weiter]');
  pruefe('Text: Länge mit zwei gleich breiten Knöpfen (½ und 1 Seite), Versand mit drei', await warte(eckDa('Noch zwei kurze Fragen'))
    && JSON.stringify(await js(eckKnoepfe)) === JSON.stringify([['½Seite', '1Seite'], ['per E-Mail', 'per Post', 'persönlich']])
   && await js(`(()=>{const r=document.querySelectorAll('.reihe');return getComputedStyle(r[0]).gridTemplateColumns.split(' ').length===2&&new Set([...r[0].querySelectorAll('.chip')].map(b=>Math.round(b.getBoundingClientRect().width))).size===1})()`));
  await eckTipp(0, 1); await eckTipp(1, 0);
  await foto('gebaut-text-2-eckdaten.png');
  await klick('[data-weiter]'); await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000);
  for (const i of [0, 1, 2, 3]) await klick(`.opt[data-i="${i}"]`);
  await foto('gebaut-text-3-inhalte.png');
  await warte(`!!${stand}?.k2?.haengt`, 10000); // die Frage zur Person ist da, bevor die Bremse die nächste Anfrage hält
  await bremse(true); await klick('[data-weiter]'); await warte(wartet, 10000);
  pruefe('Text: bei einer Bewerbung keine Frage zur Person (Entscheidung fragen), nach den Inhalten kommt gleich FORM',
    await js(`!${stand}.k2.haengt.frage&&${stand}.k2.haengt.art==='nachricht'`), await js(zustand));
  pruefe('Text: WOZU entfällt (der Zweck steht schon in der Idee)',
    await js(`${stand}.wahl.wozu==='Ich bewerbe mich um diese Lehrstelle.'&&${stand}.zeig.wozu===''`), await js(zustand));
  pruefe('Text: Wartekarte nach den Inhalten mit „1 Seite“',
    await js(`document.querySelector('.wartekarte .klein')?.textContent==='Gleich kommen Vorschläge, die zu 1 Seite passen.'`));
  await foto('gebaut-text-4-warten.png');
  await bremse(false);
  await warte(formDa3, 10000); await klick('.opt[data-i="0"]'); await klick('.opt[data-i="1"]');
  await foto('gebaut-text-5-form.png');
  await klick('[data-weiter]');
  await warte(ringIst('6/7', 'danach: ERST FRAGEN, ist fix'));
  await klick('.opt[data-i="0"]');
  await klick('.opt[data-i="1"]');
  await klick('[data-weiter]');
  await warte(`${h2}==='Hast du ein Blatt dazu?'`);
  await klick('.opt[data-i="0"]');
  await klick('[data-weiter]');
  await warte(schluss);
  await klick('[data-weiter]');
  pruefe('Text: fertiger Prompt mit Betrieb; die Länge steht einmal (die gewählte FORM sagt sie schon, G3), der Versand im HINTERGRUND (G4)',
    await warte(`!!document.querySelector('#kopieren')&&!!(${prompt})`, 10000)
   && await js(`(()=>{const p=${prompt};return /^AUFGABE: .*Autowerkstatt Lindner/m.test(p)&&(p.match(/1 Seite/g)||[]).length===1&&/^FORM: .*1 Seite/m.test(p)&&/^HINTERGRUND: .*Ich schicke es per E-Mail\\./m.test(p)&&/^WOZU: Ich bewerbe mich um diese Lehrstelle\\.$/m.test(p)})()`), await js(prompt));
  await foto('gebaut-text-6-fertig.png');
}

// d) Eigene AUFGABE (Entscheidung ablauf): Stichwort und Eckdaten kommen trotzdem, aus Anfrage 2; ein getippter Wert wird ein fester Satz
export async function eigeneAufgabeMitStichwort() {
  await beispiel(5, 3, 'ich muss für den geschichte test lernen');
  await warte(stichDa('Welcher Stoff?', 'danach: noch AUFGABE'));
  await klick('[data-zurueck]'); await warte(aufgabeDa, 10000);
  await tippIdee('karteikarten zu den wichtigsten begriffen');
  pruefe('Eigene AUFGABE: „Welcher Stoff?“ kommt trotzdem (Lücke aus Anfrage 2, Teil „inhalte“ mit fakten)',
    await warte(`${h2}==='Welcher Stoff?'`, 10000)
    && JSON.stringify(await js(knoepfe)) === '["Französische Revolution","Erster Weltkrieg","Weiß ich noch nicht"]'
   && await js(`(()=>{const st=${stand};return st.aufgabeNr===-1&&st.wahl.aufgabe==='karteikarten zu den wichtigsten begriffen'&&!!st.k2&&!!st.k2.eckdaten})()`), await js(zustand));
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  pruefe('Eigene AUFGABE: dieselbe Eckdaten-Seite wie beim Vorschlag', await warte(eckDa('Noch zwei kurze Fragen'))
    && JSON.stringify(await js(eckKnoepfe)) === JSON.stringify([['3Tage', '1Woche', '2Wochen'], ['15Minuten', '30Minuten', '60Minuten']]));
  await eckTipp(1, 1); await klick('[data-selbst]'); await tippFeld('5 Tage');
  await foto('gebaut-getippt-eckdaten.png');
  await klick('#grossweiter'); await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000);
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]'); await warte(`/Hilfe\\?$/.test(${h2})`, 10000); await klick('[data-weiter]');
  await warte(ringIst('3/7', 'danach: FORM')); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(formDa3, 10000); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(ringIst('6/7', 'danach: ERST FRAGEN, ist fix')); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(`${h2}==='Hast du ein Blatt dazu?'`);
  await klick('.opt[data-i="0"]');
  await klick('[data-weiter]');
  await warte(schluss);
  await klick('[data-weiter]');
  pruefe('Eigene AUFGABE: getippte „5 Tage“ werden ein Wert wie ein Knopf (Satz im HINTERGRUND), die Lernzeit als Angabe im HINTERGRUND (der Prüfpunkt mit derselben Zahl ersetzt sie nicht), das Stichwort steht in „lage“, in Anfrage 3 und in der AUFGABE',
    await warte(`!!document.querySelector('#kopieren')&&!!(${prompt})`, 10000)
   && await js(`(()=>{const p=${prompt};return /^HINTERGRUND: .*Ich habe pro Tag 30 Minuten zum Lernen\\. Der Test ist in 5 Tagen\\./m.test(p)&&!/^FORM: .*30 Minuten/m.test(p)&&/^AUFGABE: .*Französische Revolution/m.test(p)})()`)
   && await js(`(()=>{const st=${stand};return st.verlauf[2].content.includes('STICHWORT (Antwort auf „Welcher Stoff?“): Französische Revolution')&&st.verlauf[4].content.includes('STICHWORT (Antwort auf „Welcher Stoff?“): Französische Revolution')})()`),
    await js(prompt) + ' ' + await js(zustand));
}

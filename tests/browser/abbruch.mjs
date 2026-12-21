// Poly, Klassenwahl ohne Bewegung, und zurück oder Logo während einer KI-Anfrage (Antwort künstlich zurückgehalten, bremse()): die späte
// Antwort zählt nicht. Idee → zurück führt zur frischen Klassenwahl.
import { js, klick, pause, pruefe, warte } from './chrome.mjs';
import { abz, anfragen, aufgabeDa, eckDa, gedrueckt, idee, ringIst, stand, wartet, zurueckDa, zustand } from './ausdruecke.mjs';
import { bremse, eckTipp, frisch, neuStart, tippIdee } from './handgriffe.mjs';

// Poly: Antippen der Schule wählt sofort
export async function poly() {
  pruefe('Poly: wieder bei der Klassenwahl', await neuStart());
  await klick('[data-schule="2"]');
  pruefe('Poly: Schule antippen wählt sofort „Polytechnische Schule“ und zeigt die Idee', await warte(idee)
    && await js(`JSON.parse(sessionStorage.getItem('pb_klasse'))==='Polytechnische Schule'`) && (await js(abz)) === 'Poly');
  await klick('[data-zurueck]');
  pruefe('Poly: Idee → zurück zur Klassenwahl, nichts markiert, keine Klassen, nichts gewählt',
    await warte(`!!document.querySelector('[data-schule]')&&!document.querySelector('.ring')`)
   && JSON.stringify(await js(gedrueckt)) === '[]'
    && await js(`document.querySelector('#klassen').innerHTML===''&&sessionStorage.getItem('pb_klasse')===null`) && (await js(abz)) === '');
}

// ohne Bewegung: sofortiger Wechsel, keine Flug-Animation
export async function klasseOhneBewegung() {
  pruefe('ohne Bewegung: wieder bei der Klassenwahl', await neuStart());
  await klick('[data-schule="7"]');
  pruefe('ohne Bewegung: Klasse antippen zeigt die Idee sofort, ohne Flieger, Abzeichen „HAK · 3.“',
    await js(`(()=>{document.querySelector('[data-zahl="3"]').click();
    return !!document.querySelector('[data-idee]')&&!document.querySelector('.flieg')&&document.querySelector('#inhalt .kopf .abz')?.textContent==='HAK · 3.'})()`));
}

// zurück auf der AUFGABE: nach einem Beispiel-Knopf ist die Idee leer, eine getippte Idee steht wieder im Schreibfeld
export async function ideeBehalten() {
  await klick('[data-idee]');
  await warte(aufgabeDa);
  await klick('[data-zurueck]');
  pruefe('Knopf-Idee → AUFGABE → zurück: Idee leer, Klasse bleibt', await warte(`!!document.querySelector('[data-idee]')`)
    && await js(`!document.querySelector('#grossfeld')&&!!document.querySelector('[data-selbst]')&&!document.querySelector('.gedrueckt,.opt.an')`)
    && await js(`document.querySelector('#inhalt .kopf .abz')?.textContent==='HAK · 3.'`) && await js(zurueckDa));
  const ideeText = 'Lernplan für Mathe Bruchrechnen';
  await tippIdee(ideeText);
  await warte(aufgabeDa);
  await klick('[data-zurueck]');
  pruefe('getippte Idee → AUFGABE → zurück: ihr Text steht im Schreibfeld',
    await warte(`!!document.querySelector('[data-idee]')&&document.querySelector('#grossfeld')?.value===${JSON.stringify(ideeText)}`));
  pruefe('Textfeld: Fokus sichtbar, gelber Ring statt des blauen Rands (WCAG 2.4.7)',
    await js(`(()=>{const g=document.querySelector('#grossfeld');g.blur();const ohne=getComputedStyle(g).boxShadow;
    g.focus();const mit=getComputedStyle(g).boxShadow;return g.matches(':focus-visible')&&ohne.startsWith('rgb(31, 163, 207) 0px 0px 0px 2px')&&mit.startsWith('rgb(242, 225, 75) 0px 0px 0px 3px')})()`));
  const nIdee = await js(anfragen);
  await klick('[data-zurueck]');
  pruefe('Idee → zurück: Klassenwahl frisch, keine Anfrage', await frisch() && await js(anfragen) === nIdee);
}

// Erste Anfrage läuft: zurück behält Klasse und getippte Idee, das Logo beginnt bei der Klassenwahl; die späte Antwort zählt nie
export async function ideeAbbrechen() {
  await klick('[data-schule="7"]'); await klick('[data-zahl="3"]'); await warte(idee);
  await bremse(true); await klick('[data-idee]');
  pruefe('Idee: Wartekarte mit zurück', await warte(wartet) && await js(zurueckDa));
  await klick('[data-zurueck]');
  const ideeLeer = `${idee}&&!document.querySelector('#grossfeld')&&document.querySelector('#inhalt .kopf .abz')?.textContent==='HAK · 3.'&&!sessionStorage.getItem('pb_stand8')`;
  pruefe('Knopf-Idee wartet → zurück: Idee leer, Klasse bleibt', await warte(ideeLeer));
  await bremse(false); await pause(1200);
  pruefe('späte Antwort zur Idee verworfen', await js(ideeLeer));
  await bremse(true); await tippIdee('Referat über Vulkane'); await warte(wartet);
  await klick('[data-zurueck]');
  const ideeText = `${idee}&&document.querySelector('#grossfeld')?.value==='Referat über Vulkane'&&!sessionStorage.getItem('pb_stand8')`;
  pruefe('getippte Idee wartet → zurück: ihr Text steht wieder im Feld', await warte(ideeText));
  await bremse(false); await pause(1200);
  pruefe('späte Antwort zur getippten Idee verworfen', await js(ideeText));
  await bremse(true); await klick('[data-idee]'); await warte(wartet);
  await js(`(()=>{document.querySelector('.kopf .wm').click();return true})()`);
  pruefe('Idee wartet → Logo: Klassenwahl frisch', await frisch());
  await bremse(false); await pause(1200);
  pruefe('späte Antwort nach Logo verworfen', await frisch());
}

// zurück während auf Anfrage 2 gewartet wird: Eckdaten mit ihrer Markierung; der Teil „inhalte“ läuft weiter und zählt, „lage“ zu den
// zurückgenommenen Eckdaten nicht (Entscheidung fragen)
export async function anfrage2Abbrechen() {
  await klick('[data-schule="7"]'); await klick('[data-zahl="3"]'); await warte(idee);
  await bremse(true); await klick('[data-idee]'); await bremse(false);
  await warte(aufgabeDa, 10000);
  await bremse(true);
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(eckDa('Noch zwei kurze Fragen')); await eckTipp(0, 0);
  const vorInhalte = await js(`sessionStorage.getItem('pb_stand8')`);
  await klick('[data-weiter]');
  pruefe('Eckdaten → Weiter: Wartekarte (Anfrage 2 läuft noch) mit zurück', await warte(wartet) && await js(zurueckDa));
  await klick('[data-zurueck]');
  pruefe('wartet auf Anfrage 2 → zurück: Eckdaten ohne neue Wahl, Verlauf und Siegel wie vorher', await warte(eckDa('Noch zwei kurze Fragen'))
   && await js(`(()=>{const a=JSON.parse(${JSON.stringify(vorInhalte)}),b=${stand};return b.schritt===2&&!('eckdaten' in b.wahl)&&JSON.stringify(a.siegel)===JSON.stringify(b.siegel)&&b.k2Nr===a.k2Nr})()`), await js(zustand));
  await bremse(false);
  pruefe('Anfrage 2 lief weiter: „inhalte“ zählt (gleiche AUFGABE), „lage“ zu zurückgenommenen Eckdaten nicht', await warte(`!!${stand}?.k2?.inhalte&&${stand}.siegel.length===1`, 5000), await js(zustand));
  const nVorK2 = await js(anfragen);
  await klick('[data-weiter]');
  pruefe('Weiter: Inhalte ohne neue Anfrage 2', await warte(ringIst('2/7', 'danach: noch HINTERGRUND'))
      && await js(anfragen) === nVorK2, await js(zustand) + ' ' + nVorK2 + '/' + await js(anfragen));
}

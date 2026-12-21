// Eckdaten-Seite ohne Knöpfe, getippte Eckdaten und eine selbst geschriebene AUFGABE (London, weiter vom ersten Durchlauf).
import { js, klick, pruefe, warte } from './chrome.mjs';
import { aufgabeDa, eckAn, eckDa, ringIst, stand, zustand } from './ausdruecke.mjs';
import { tippWeiter, zurueckBis } from './handgriffe.mjs';

// Ohne Eckdaten-Frage entfällt die Seite nicht (Entscheidung eckdaten-und-form, N4): die feste Frage nach Zahlen mit Schreibfeld (dritter London-Vorschlag)
export async function eckdatenOhneKnoepfe() {
  await zurueckBis(aufgabeDa, 8);
  await klick('.opt[data-i="2"]'); await klick('[data-weiter]');
  pruefe('N4: ohne Eckdaten-Frage die feste Frage nach Zahlen, keine Knöpfe, Weiter frei',
    await warte(eckDa('Gibt es Zahlen, die die KI wissen muss?'))
    && await js(`!document.querySelector('.reihe')&&!document.querySelector('#eck-weitere')&&document.querySelector('[data-weiter]').disabled===false&&/Wenn nicht, einfach weiter/.test(document.querySelector('.sticker')?.textContent||'')`), await js(zustand));
  // Fällt die Wertprüfung des Servers durch, bleibt nur die Frage mit dem Schreibfeld (zweiter London-Vorschlag: zweimal 5 Folien)
  await zurueckBis(aufgabeDa, 8);
  await klick('.opt[data-i="1"]'); await klick('[data-weiter]');
  pruefe('Prüfung durchgefallen: die Frage als Überschrift, keine Knöpfe, nur „Anders, ich schreib\'s selbst“ und Weiter; die alte Wahl ist weg',
    await warte(eckDa('Wie viele Folien sollen es sein?'))
    && await js(`!document.querySelector('.reihe')&&!document.querySelector('.zw[id^="zw-eck-"]')&&document.querySelector('[data-weiter]').disabled===false`)
    && await js(`(()=>{const st=${stand};return st.aufgabeNr===1&&!('eckdaten' in st.wahl)&&!('form' in st.wahl)&&st.verlauf.length===2})()`));
  await klick('[data-selbst]');
  await tippWeiter('8 Folien');
  pruefe('getippte Eckdaten: Inhalte mit „Eingebaut: 8 Folien“, im Stand als eigener Text',
    await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000)
    && await js(`document.querySelector('.ki')?.textContent.trim()==='Eingebaut: 8 Folien'&&${stand}.wahl.eckdaten.eigen==='8 Folien'`));
}

// Einzelwahl: ein angetippter Knopf und Getipptes zählen beide (Entscheidung nichts-geht-verloren), wie „1, und ein Quiz dazu“ getippt
export async function eigeneAufgabe() {
  await zurueckBis(aufgabeDa, 4);
  await klick('.opt[data-i="1"]'); await klick('.opt[data-i="0"]'); await klick('[data-selbst]');
  await tippWeiter('und ein Quiz dazu');
  pruefe('Einzelwahl: angetippter Knopf und getippter Zusatz stehen beide in der AUFGABE',
    await warte(`(()=>{const st=${stand};const k=String(st?.k1?.aufgabe?.vorschlaege?.[0]?.satz||'').replace(/[.!?]$/,'');return !!k&&String(st.wahl.aufgabe||'').startsWith(k)&&/Quiz dazu/.test(st.wahl.aufgabe)})()`, 10000), await js(zustand));
  // eigener AUFGABE-Text (Entscheidung ablauf): die Eckdaten-Seite kommt trotzdem, aus Anfrage 2; London hat keine Lücke, also kein Stichwort
  await zurueckBis(aufgabeDa, 4);
  await klick('[data-selbst]');
  await tippWeiter('Erstell mir ein Quiz über London');
  pruefe('eigene AUFGABE: ohne Stichwort, aber mit der Eckdaten-Seite aus Anfrage 2 (frühere Wahl verworfen)',
    await warte(eckDa('Noch zwei kurze Fragen'), 10000)
   && await js(`(()=>{const st=${stand};return st.aufgabeNr===-1&&st.wahl.stichwort===''&&!('eckdaten' in st.wahl)&&!!st.k2?.eckdaten})()`)
    && JSON.stringify(await js(eckAn)) === '["000","000"]', await js(zustand));
  await klick('[data-weiter]');
  pruefe('eigene AUFGABE: Weiter ohne Wahl führt zu den Inhalten', await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000)
    && await js(`JSON.stringify(${stand}.wahl.eckdaten.werte)==='[]'`));
}

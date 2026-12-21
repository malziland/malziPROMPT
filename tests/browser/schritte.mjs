// Erster ganzer Durchlauf (Präsentation über London): alle Schritte mit „Weiter“ (Entscheidung fragen). Antippen markiert nur; nach der AUFGABE die
// Eckdaten-Seite aus Anfrage 1 (Entscheidung ablauf), „Wobei brauchst du am meisten Hilfe?“ (Entscheidung fragen) im HINTERGRUND, FORM mehrfach, „Vorbild?“
// ohne EMPFOHLEN, Abschlussfrage, fertiger Prompt. Mehrfachauswahl: eckige Kästchen und
// „Mehrere möglich“ nur bei Schritten mit mehreren.
import { js, klick, pause, pruefe, s, taste, warte } from './chrome.mjs';
import {
  abz, anfragen, eckAn, eckDa, eckKnoepfe, eckZeilen, formDa3, h2, markiert, prompt, ringIst, schluss, stand, wartet, weiterAus,
  zurueckDa, zurueckUeberRing, zustand,
} from './ausdruecke.mjs';
import { bremse, eckTipp, tippFeld } from './handgriffe.mjs';

export async function aufgabeAntippen() {
  pruefe('Idee: AUFGABE kommt, Ring 1/7, Weiter gesperrt, nichts markiert, zurück da, runde Markierung ohne „Mehrere möglich“', await warte(zurueckDa)
      && await js(`!document.querySelector('.mehr-hinweis')&&!document.querySelector('.opt .n.q')`)
      && await warte(`!!document.querySelector('.opt[data-i="0"]')&&document.querySelector('.ring .z')?.textContent==='1/7'`)
    && await js(weiterAus) === true && JSON.stringify(await js(markiert)) === '["false","false","false"]');
  await klick('.opt[data-i="0"]');
  pruefe('AUFGABE: Antippen markiert nur (aria-pressed), bleibt auf 1/7, Weiter frei', JSON.stringify(await js(markiert)) === '["true","false","false"]'
    && await js(`document.querySelector('.ring .z').textContent==='1/7'`) && await js(weiterAus) === false);
  await klick('.opt[data-i="1"]');
  pruefe('AUFGABE: neues Antippen ersetzt die Markierung (Einzelauswahl)', JSON.stringify(await js(markiert)) === '["false","true","false"]');
  await js(`document.querySelector('.opt[data-i="2"]').focus()`);
  await taste('Enter', 'Enter', '\r');
  pruefe('Tastatur: Enter markiert den Vorschlag mit Fokus und ersetzt die Markierung',
    JSON.stringify(await js(markiert)) === '["false","false","true"]');
  await taste(' ', 'Space', ' ');
  pruefe('Tastatur: Leertaste nimmt die Markierung wieder weg, Weiter gesperrt', JSON.stringify(await js(markiert)) === '["false","false","false"]'
      && await js(weiterAus) === true);
}

// Fakten zuerst (Entscheidung ablauf): London nennt kein offenes Stichwort, also gleich die Eckdaten-Seite aus Anfrage 1
export async function eckdatenAntippen() {
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  const nEck0 = await js(anfragen);
  pruefe('Eckdaten: ohne Stichwort gleich nach der AUFGABE, „Noch zwei kurze Fragen“ (Fragen betont), Ring 1/7 „danach: HINTERGRUND“ (Fortschritt zählt nur vorwärts), Warum aus Anfrage 1',
    await warte(eckDa('Noch zwei kurze Fragen'))
    && await js(`document.querySelector('h2 em')?.textContent==='Fragen'&&document.querySelector('.sticker')?.textContent==='Warum? Dann weiß die KI, wie viele Folien passen.'`)
   && await js(`(()=>{const st=${stand};return st.schritt===2&&document.querySelector('.ki')?.textContent.trim()==='Eingebaut: '+st.zeig.aufgabe})()`));
  pruefe('Eckdaten (Entscheidung fragen): unter den Reihen die offene Frage nach weiteren Zahlen und Terminen als eigene Zeile, vor „Anders, ich schreib\'s selbst“',
    await js(`(()=>{const z=document.querySelector('#eck-weitere'),s=document.querySelector('[data-selbst]');return z?.textContent==='Gibt es noch andere Zahlen oder Termine, die die KI wissen muss?'&&z.classList.contains('zw')&&!!s&&!!(z.compareDocumentPosition(s)&Node.DOCUMENT_POSITION_FOLLOWING)&&[...document.querySelectorAll('.reihe')].every(r=>!!(r.compareDocumentPosition(z)&Node.DOCUMENT_POSITION_FOLLOWING))})()`));
  pruefe('Eckdaten: je Reihe die ganze Frage darüber, drei gleich breite Knöpfe nebeneinander, Zahl groß und Einheit klein, nichts markiert, Weiter frei',
    JSON.stringify(await js(eckZeilen)) === '["Wie lange dauert deine Präsentation?","Präsentierst du allein oder mit anderen?"]'
    && JSON.stringify(await js(eckKnoepfe)) === JSON.stringify([['3Minuten', '5Minuten', '10Minuten'], ['allein', 'zu zweit', 'Gruppe']])
   && await js(`[...document.querySelectorAll('.reihe')].every(r=>getComputedStyle(r).gridTemplateColumns.split(' ').length===3&&new Set([...r.querySelectorAll('.chip')].map(b=>Math.round(b.getBoundingClientRect().width))).size===1&&new Set([...r.querySelectorAll('.chip')].map(b=>b.getBoundingClientRect().top)).size===1)
      &&document.querySelector('.reihe').getAttribute('role')==='group'&&document.querySelector('.chip.sp').getAttribute('aria-label')==='3 Minuten'&&getComputedStyle(document.querySelector('.chip.sp small')).fontSize==='11.5px'`)
    && JSON.stringify(await js(eckAn)) === '["000","000"]' && await js(weiterAus) === false
   && await js(`document.querySelector('[data-selbst]')?.textContent.includes("Anders, ich schreib's selbst")&&document.querySelector('[data-selbst]').compareDocumentPosition(document.querySelector('[data-weiter]'))===Node.DOCUMENT_POSITION_FOLLOWING`));
  await eckTipp(0, 0); await eckTipp(0, 1);
  const eckErsetzt = JSON.stringify(await js(eckAn));
  await eckTipp(0, 1);
  const eckAuf = JSON.stringify(await js(eckAn));
  await eckTipp(0, 1); await eckTipp(1, 1);
  pruefe('Eckdaten: je Reihe einer, neues Antippen ersetzt, nochmal antippen hebt auf, die andere Reihe bleibt', eckErsetzt === '["010","000"]'
      && eckAuf === '["000","000"]'
    && JSON.stringify(await js(eckAn)) === '["010","010"]', `${eckErsetzt} ${eckAuf} ${JSON.stringify(await js(eckAn))}`);
  pruefe('Eckdaten: die Seite und das Antippen kosten keine Anfrage', await js(anfragen) === nEck0);
  await klick('[data-weiter]');
}

export async function inhalteUndHilfe() {
  pruefe('Inhalte: Ring 2/7, Eingebaut „5 Minuten, zu zweit“, sechs Begriffe, mehrere wählbar, Werte im Stand',
    await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000)
    && await js(`document.querySelector('.ki')?.textContent.trim()==='Eingebaut: 5 Minuten, zu zweit'`)
    && await js(`document.querySelectorAll('.opt[data-i]').length===6&&!!document.querySelector('.mehr-hinweis')`)
   && await js(`JSON.stringify(${stand}.wahl.eckdaten.werte)===${JSON.stringify(JSON.stringify([{ art: 'redezeit', zahl: '5', einheit: 'minute', bezug: 'antwort' }, { art: 'wer_praesentiert', knopf: 'zu zweit', bezug: 'lage' }]))}`));
  pruefe('Abzeichen bleibt auf den weiteren Bildschirmen', (await js(abz)) === 'HTL · 2.');
  await s('Page.reload', {});
  pruefe('Neu laden: der Stand mit Klasse bleibt, Abzeichen auch', await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 10000)
      && (await js(abz)) === 'HTL · 2.');
  await klick('.opt[data-i="0"]'); await klick('.opt[data-i="3"]'); await klick('[data-weiter]');
  pruefe('Frage zur Person (Entscheidung fragen): bei einer Präsentation „Wie hältst du deine Präsentation?“, Ring 2/7 „danach: WOZU“, keine Antwort EMPFOHLEN, keiner gewählt geht auch',
    await warte(`/Präsentation\\?$/.test(${h2})`, 10000) && await warte(ringIst('2/7', 'danach: WOZU')) && await js(`!document.querySelector('.opt.top')`)
    && await js(weiterAus) === false
    && await js(`document.querySelector('.sticker')?.textContent.trim()==='Warum? Dann passt alles zu deinem Vortrag.'`), await js(zustand));
  pruefe('Frage zur Person: drei Vorschläge ohne „von vorn“, mehrere wählbar (Kästchen)',
    JSON.stringify(await js(`[...document.querySelectorAll('.opt[data-i]')].map(b=>b.querySelector('.t')?.textContent??b.textContent)`)) === JSON.stringify(['Ich spreche frei mit Stichwortkarten', 'Ich lese einen fertigen Text vor', 'Ein paar aus meiner Klasse waren schon in London'])
    && await js(`!!document.querySelector('.mehr-hinweis')&&document.querySelectorAll('.opt .n.q').length===3`));
  await klick('.opt[data-i="0"]'); await klick('.opt[data-i="2"]');
  pruefe('Frage zur Person: zwei markiert', JSON.stringify(await js(markiert)) === '["true","false","true"]');
  await klick('[data-weiter]');
}

export async function wozuUndZurueck() {
  pruefe('WOZU kommt (Ring 3/7 „danach: FORM“), Weiter erst nach Antippen, Einzelauswahl rund', await warte(ringIst('3/7', 'danach: FORM'))
      && await js(weiterAus) === true
    && await js(`!document.querySelector('.mehr-hinweis')&&!document.querySelector('.opt .n.q')`));
  pruefe('WOZU: „← zurück“ über dem Ring, Knopf mit aria-label, Abstand zum Ring 6px',
    await js(`(()=>{const z=document.querySelector('[data-zurueck]');if(!z)return false;
    const r=z.getBoundingClientRect(),ring=document.querySelector('.ring');return z.tagName==='BUTTON'&&z.getAttribute('aria-label')==='Einen Schritt zurück'&&z.textContent.trim()==='zurück'
      &&z.nextElementSibling===ring&&r.height>=32&&getComputedStyle(z).fontSize==='13.5px'&&getComputedStyle(z).color==='rgb(159, 216, 234)'&&getComputedStyle(ring).marginTop==='6px'
      &&!!z.querySelector('svg')&&z.querySelector('svg').getBoundingClientRect().width===16})()`));
  // zurück bis zu den Inhalten: frühere Wahl wieder markiert, keine neue Anfrage
  const n0 = await js(anfragen), st0 = await js(`sessionStorage.getItem('pb_stand8')`);
  await js(`document.querySelector('[data-zurueck]').focus()`);
  await taste('Enter', 'Enter', '\r');
  pruefe('zurück per Tastatur: die Frage zur Person mit beiden früheren Markierungen, Eingebaut zeigt die Inhalte', await warte(`/Präsentation\\?$/.test(${h2})`)
   && JSON.stringify(await js(markiert)) === '["true","false","true"]'
    && await js(`document.querySelector('.ki')?.textContent.trim()==='Eingebaut: '+${stand}.zeig.inhalte`));
  await klick('[data-zurueck]');
  pruefe('nochmal zurück: Inhalte mit beiden früheren Markierungen in Kästchen', await warte(ringIst('2/7', 'danach: noch HINTERGRUND'))
      && !(await js(`/Präsentation\\?$/.test(${h2})`))
   && JSON.stringify(await js(markiert)) === '["true","false","false","true","false","false"]'
    && await js(`document.querySelectorAll('.opt.an .n.q svg').length===2`));
  for (let i = 0; i < 2; i++) { await klick('[data-weiter]'); await pause(150); }
  pruefe('zweimal Weiter: wieder bei WOZU, ohne neue KI-Anfrage, Verlauf und Siegel unverändert', await warte(ringIst('3/7', 'danach: FORM'))
   && await js(anfragen) === n0
    && await js(`(()=>{const a=JSON.parse(${JSON.stringify(st0)}),b=${stand};return JSON.stringify(a.siegel)===JSON.stringify(b.siegel)&&JSON.stringify(a.verlauf)===JSON.stringify(b.verlauf)})()`));
}

// Anfrage 3 (Entscheidung ablauf): nach WOZU sichtbar, die Wartekarte nennt die gewählten Eckdaten
export async function formAusAnfrage3() {
  await bremse(true);
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  pruefe('WOZU → Weiter: Wartekarte „Gleich kommen Vorschläge, die zu 5 Minuten Redezeit passen.“ unter der eigenen Wahl', await warte(wartet)
   && await js(`document.querySelector('.wartekarte .klein')?.textContent==='Gleich kommen Vorschläge, die zu 5 Minuten Redezeit passen.'&&!!document.querySelector('.du')`));
  await bremse(false);
  pruefe('FORM aus Anfrage 3: Verlauf mit sechs Nachrichten, drei Siegel, die Eckdaten-Zeile in der Nachricht', await warte(formDa3, 10000)
   && await js(`(()=>{const st=${stand};return st.verlauf.length===6&&st.siegel.length===3&&st.verlauf[4].content.includes('ECKDATEN: Die Präsentation dauert 5 Minuten. Wir präsentieren zu zweit.')&&!!st.k3.form&&!st.k3.passt_wenn})()`));
  pruefe('FORM: Warum, dann die Ausgabe-Reihe mit Text im Chat vorgewählt (Entscheidung eckdaten-und-form), „Mehrere möglich“ direkt über den Kästchen; keine Umfang-Reihe, weil die Eckdaten-Seite schon die Redezeit gefragt hat (Entscheidung fragen), Kästchen eckig, keine Antwort EMPFOHLEN',
    await js(`(()=>{const m=document.querySelector('.mehr-hinweis'),a=document.querySelector('.reihe[aria-labelledby="zw-ausgabe"]');if(!m||!a)return false;
    const c=[...a.querySelectorAll('.chip[data-a]')];
    return m.textContent.trim()==='Mehrere möglich'&&m.previousElementSibling===a&&a.previousElementSibling.id==='zw-ausgabe'&&a.previousElementSibling.previousElementSibling.classList.contains('sticker')
      &&c.length===4&&c[0].getAttribute('aria-pressed')==='true'&&c.slice(1).every(x=>x.getAttribute('aria-pressed')==='false')
      &&!document.querySelector('.reihe[aria-labelledby="zw-umfang"]')&&!!${stand}.k3.umfang?.frage
      &&[...document.querySelectorAll('.opt[data-i] .n')].every(n=>n.classList.contains('q')&&getComputedStyle(n).borderRadius==='7px')&&!document.querySelector('.opt.top')})()`));
  await klick('.opt[data-i="0"]'); await klick('.opt[data-i="2"]');
  pruefe('FORM: mehrere wählbar, zwei markiert, Weiter frei', JSON.stringify(await js(markiert)) === '["true","false","true"]'
      && await js(weiterAus) === false);
}

export async function passtWennUndVorbild() {
  await klick('[data-weiter]');
  pruefe('PASST WENN kommt (Ring 6/7) aus Anfrage 4 zur gewählten FORM (G7): acht Nachrichten, vier Siegel',
    await warte(ringIst('6/7', 'danach: ERST FRAGEN, ist fix'), 10000)
   && await js(`(()=>{const st=${stand};return st.verlauf.length===8&&st.siegel.length===4&&st.verlauf[6].content.startsWith('Gewählt:\\nFORM: ')&&st.verlauf[6].content===st.k4Text&&!!st.k4.passt_wenn})()`));
  // Entscheidung fragen: liefert Anfrage 4 die PASST-WENN-Frage leer, entfällt der Schritt (nichts gewählt, die Zuordnung schreibt die Prüfpunkte)
  pruefe('PASST WENN: entfaellt() ist wahr bei leerer Frage, falsch bei gestellter Frage und vor Anfrage 4',
    await js(`(()=>{const alt=s.k4,sch=SCHRITTE[IDX.passt_wenn];
    const gestellt=entfaellt(sch);s.k4={passt_wenn:{frage:'',betont:'',warum:'',vorschlaege:[],empfohlen:false}};const leer=entfaellt(sch);s.k4=null;const vorher=entfaellt(sch);s.k4=alt;
    return gestellt===false&&leer===true&&vorher===false&&entfaellt(sch)===false})()`));
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  pruefe('Vorbild: Frage da, keine Antwort EMPFOHLEN', await warte(`${h2}==='Hast du ein Blatt dazu?'`)
      && await js(`!document.querySelector('.opt.top')&&!document.querySelector('#inhalt').textContent.includes('EMPFOHLEN')`));
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
}

export async function abschlussfrageUndPrompt() {
  pruefe('Abschlussfrage (Entwurf sonderwunsch-9): Ring 7/7 ZUM SCHLUSS, Feld offen und leer, ein Knopf „Prompt fertigstellen“, keine Vorschläge',
    await warte(schluss)
    && await js(`document.querySelector('.ring .z')?.textContent==='7/7'&&document.querySelector('.ring .wo')?.textContent==='ZUM SCHLUSS'&&document.querySelector('.ring .noch')?.textContent==='danach: dein fertiger Prompt'`)
   && await js(`(()=>{const g=document.querySelector('#grossfeld'),k=[...document.querySelectorAll('#inhalt button.kopier')];return !!g&&g.value===''&&g.placeholder.startsWith('Zum Beispiel: „Skonto')
      &&k.length===1&&k[0].textContent.trim()==='Prompt fertigstellen'&&!k[0].disabled&&!document.querySelector('.opt')&&document.querySelector('.sticker b:last-child').textContent.startsWith('Fällt dir nichts ein?')})()`), await js(zustand));
  await tippFeld('Die Tower Bridge soll vorkommen'); await klick('[data-weiter]');
  pruefe('Fertiger Prompt: jede Eckdate im Baustein ihres Zwecks (Dauer in FORM, wer präsentiert im HINTERGRUND), Inhalte und die Hilfe-Antwort im HINTERGRUND, ohne Umfang',
    await warte(`!!(${prompt})`, 10000)
    && await js(`(()=>{const st=${stand},p=st.prompt,h=p.split('\\n\\n').find(a=>a.startsWith('HINTERGRUND: '))||'';
      return /^FORM: Die Präsentation dauert 5 Minuten\\. /m.test(p)&&/^HINTERGRUND: .*Wir präsentieren zu zweit\\./m.test(p)&&!/^FORM: .*zu zweit/m.test(p)&&st.wahl.haengt.length===2&&st.wahl.haengt.every(x=>h.includes(x))&&h.includes('Big Ben')&&!/Folien\\./.test(p.split('\\n\\n').find(a=>a.startsWith('FORM: '))||'')&&!('umfang' in st.wahl)})()`), await js(prompt));
  pruefe('Abschlussfrage: der Text steht im fertigen Prompt', await js(`(${prompt}).includes('Die Tower Bridge soll vorkommen')`), await js(prompt));
  pruefe('Fertig: zurück über dem Ring', await warte(`!!document.querySelector('#kopieren')`) && await js(zurueckUeberRing));
}

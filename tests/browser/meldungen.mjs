// Meldungen und Hinweise verlieren nichts: abgelehnte und gesperrte Anfragen, Hinweise zur Eingabe, „Eingebaut:“, Fokus im Infoteil,
// schmale Handys und große Schrift.
import { js, klick, pause, pruefe, s, warte } from './chrome.mjs';
import { idee, stand, zustand } from './ausdruecke.mjs';
import { neuStart, tippIdee, tippWeiter, zurAufgabe } from './handgriffe.mjs';

/** Die nächste Anfrage an api.php bekommt diese Antwort, danach geht wieder alles an den Server. */
const antworte = (status, koerper) => js(`(()=>{const f=window.fetch;window.fetch=()=>{window.fetch=f;
  return Promise.resolve(new Response(${JSON.stringify(JSON.stringify(koerper))},{status:${status}}))};return true})()`);
const text = `document.querySelector('#inhalt').textContent`;

export async function abgelehntBehaeltAlles() {
  for (const [status, fehler] of [[422, 'abgelehnt'], [413, 'zu_lang']]) {
    await neuStart(); await klick('[data-schule="7"]'); await klick('[data-zahl="3"]'); await warte(idee);
    await antworte(status, { ok: false, fehler, meldung: 'Das geht so nicht.' });
    await tippIdee('Referat über Vulkane');
    pruefe(`Idee ${fehler}: Meldung, Text und Klasse bleiben, kein „Nochmal versuchen“`,
      await warte(`${idee}&&${text}.includes('Das geht so nicht.')&&document.querySelector('#grossfeld')?.value==='Referat über Vulkane'
        &&document.querySelector('.abz')?.textContent==='HAK · 3.'&&!document.querySelector('#nochmal-ki')`, 4000), await js(zustand));
  }
  await zurAufgabe();
  await antworte(422, { ok: false, fehler: 'abgelehnt', meldung: 'Das geht so nicht.' });
  await js(`(async()=>{s.wahl.aufgabe='X';s.zeig.aufgabe='X';s.schritt=1;merken();await frageKI(s.verlauf,s.siegel,'X',()=>{});return true})()`);
  pruefe('Mitten im Ablauf abgelehnt: Schritt davor mit Meldung, Antworten bleiben',
    await js(`(()=>{const st=${stand};return st?.schritt===0&&st.wahl.aufgabe==='X'&&st.verlauf.length===2&&${text}.includes('Das geht so nicht.')&&!document.querySelector('#nochmal-ki')})()`), await js(zustand));
  await antworte(429, { ok: false, fehler: 'herkunft', meldung: 'Für heute genug.' });
  await js(`(async()=>{s.schritt=1;merken();await frageKI(s.verlauf,s.siegel,'X',()=>{});return true})()`);
  pruefe('Tagesgrenze der Herkunft: „Für heute ist Schluss.“ statt „Nochmal versuchen“',
    await js(`document.querySelector('h2')?.textContent==='Für heute ist Schluss.'&&!document.querySelector('#nochmal-ki')`));
}

export async function hinweisBehaeltEingabe() {
  await zurAufgabe();
  await klick('[data-selbst]');
  await tippWeiter('ein Foto vom Heft');
  pruefe('Hinweis zur Eingabe: der getippte Text steht wieder im Feld',
    await warte(`!!document.querySelector('#hinweis')&&document.querySelector('#grossfeld')?.value==='ein Foto vom Heft'`, 3000), await js(zustand));
  pruefe('… und der Hinweis wird mit der Frage angesagt',
    await warte(`document.querySelector('#ansage').textContent.startsWith('Fotos und Buchseiten kann ich nicht nehmen.')`, 2000));
  pruefe('Angetippte Vorschläge und die Ausgabe werden für „zurück“ und Hinweise gemerkt', await js(`(()=>{
    inhalt.insertAdjacentHTML('beforeend','<button class="chip" data-a="word" aria-pressed="true"></button><button class="opt" data-i="1" aria-pressed="true"></button>');
    const a=angetippt();return a.includes('.chip[data-a="word"]')&&a.includes('.opt[data-i="1"]')&&a.every(q=>document.querySelector(q))})()`));
}

export async function eingebautOhneNein() {
  await zurAufgabe();
  pruefe('„Eingebaut:“ nennt kein „Nein, nichts dazu“', await js(`(()=>{s.wahl.passt_wenn=['A'];s.zeig.passt_wenn='Punkt A';s.wahl.beispiel='';s.zeig.beispiel='Nein, nichts dazu';s.k1.angabe='die Angabe';
    s.schritt=IDX.ergaenzung;s.hinweis='';const h=schrittKopf(ERGAENZUNG);return !h.includes('Nein, nichts dazu')&&h.includes('Eingebaut: ')})()`));
}

export async function infoteilFokus() {
  await klick('#fuss-ueber');
  pruefe('Infoteil auf: der Fokus geht mit', await js(`document.activeElement?.id==='ueber'`));
  await klick('#ueber-zu');
  pruefe('Infoteil zu: der Fokus steht wieder auf der Frage', await js(`document.activeElement?.tagName==='H2'`));
}

export async function schmalUndGross() {
  const breite = async w => { await s('Emulation.setDeviceMetricsOverride', { width: w, height: 800, deviceScaleFactor: 1, mobile: true }); await pause(150); };
  const passt = `document.documentElement.scrollWidth<=window.innerWidth`;
  await neuStart(); await breite(320);
  const zuBreit = await js(`(()=>{const raus=[];for(const [,z,f] of SCHULEN){klasse=z.length?z[z.length-1]+'. Klasse '+f:f;ideeBildschirm();if(!(${passt}))raus.push(klasse)}return raus})()`);
  pruefe('320 px breit: das Abzeichen jeder Schule passt', zuBreit.length === 0, zuBreit.join(', '));
  await neuStart();
  // doppelte Schrift: jede Schriftgröße in px verdoppelt, wie „Text vergrößern“ im Browser
  await js(`(()=>{const alle=[...document.querySelectorAll('body *')].map(e=>[e,parseFloat(getComputedStyle(e).fontSize)]);alle.forEach(([e,g])=>e.style.fontSize=2*g+'px');return true})()`);
  pruefe('Schrift 200 %, 320 px breit: nichts ragt über den Rand, keine abgeschnittenen Knöpfe oder Kacheln',
    await js(`${passt}&&[...document.querySelectorAll('.chip,.kachel')].every(b=>b.scrollWidth<=b.clientWidth+1)`),
    await js(`[...document.querySelectorAll('.chip,.kachel')].filter(b=>b.scrollWidth>b.clientWidth+1).map(b=>b.textContent.trim()).join(', ')+' / '+document.documentElement.scrollWidth`));
  await breite(390);
}

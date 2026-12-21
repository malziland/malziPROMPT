// Prüfung des Seitenablaufs: „zurück“ beim Warten, Schreibfeld und Knopf, Foto-Muster, Neuladen; dazu „Neuen Prompt
// bauen“, eindeutige Idee (Entscheidung fragen), Maskierung und der Infoteil vom Impressum aus.
import { js, klick, pause, pruefe, s, url, warte } from './chrome.mjs';
import { h2, idee, stand, wartet, zustand } from './ausdruecke.mjs';
import { beispiel, bremse, neuStart, tippFeld, tippIdee, zurAufgabe } from './handgriffe.mjs';

export async function zurueckBeimWarten() {
  await zurAufgabe();
  await klick('[data-selbst]'); await tippFeld('Quiz zu Vulkanen auf Island');
  await bremse(true); await klick('#grossweiter');
  const k2Wartet = await warte(wartet, 4000);
  await klick('[data-zurueck]'); await warte(`!!document.querySelector('.opt[data-i="0"]')`, 4000);
  await bremse(false); await pause(1500); // die Teile von Anfrage 2 zur getippten AUFGABE treffen jetzt ein
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  for (let i = 0; i < 4
      && (await js(stand))?.schritt < 3; i++) { await pause(450); await klick('[data-weiter]'); await warte(`!document.querySelector('.wartekarte')`, 8000); }
  pruefe('„zurück“ beim Warten auf Anfrage 2: Die getippte AUFGABE gilt nicht mehr, Anfrage 2 kommt neu zum gewählten Vorschlag',
    k2Wartet
    && await warte(`(()=>{const st=${stand};return !!st&&(st.verlauf||[]).length>2&&st.verlauf[2].content.includes(st.wahl.aufgabe)&&!st.verlauf[2].content.includes('Vulkan')})()`, 10000),
    await js(zustand));
}

// „zurück“ während einer Deutung: derselbe Schritt, der getippte Text steht wieder im Feld (Erkundung Deutung, P3)
export async function deutungAbbrechen() {
  const schrittVorDeutung = await js(`${stand}.schritt`);
  await bremse(true);
  await js(`(()=>{document.querySelectorAll('.opt[data-i="0"],.opt[data-i="1"]').forEach(x=>{if(x.getAttribute('aria-pressed')!=='true')x.click()});const b=document.querySelector('[data-selbst]');if(b&&!document.querySelector('#grossfeld'))b.click();const g=document.querySelector('#grossfeld');g.value='1, aber ohne Stress';g.dispatchEvent(new Event('input'));document.querySelector('#grossweiter').click();return true})()`);
  const deutungWartet = await warte(wartet, 3000);
  await klick('[data-zurueck]'); await bremse(false);
  pruefe('„zurück“ während der Deutung: derselbe Schritt, Text wieder im Feld, angetippte Vorschläge noch markiert (Review P3)',
    deutungWartet
    && await warte(`!document.querySelector('.wartekarte')&&(${stand}).schritt===${schrittVorDeutung}&&document.querySelector('#grossfeld')?.value==='1, aber ohne Stress'&&document.querySelectorAll('.opt.an').length===2`, 3000), await js(zustand));
  // Neuladen während einer Deutung: derselbe Schritt, Text und angetippte Vorschläge kommen wieder (Übergabe Nachtlauf, offen bis 0dc8150)
  await bremse(true);
  await js(`(()=>{document.querySelector('#grossweiter').click();return true})()`);
  const deutungWartet2 = await warte(wartet, 3000);
  await s('Page.reload', {});
  pruefe('Neuladen während der Deutung: derselbe Schritt, Text wieder im Feld, angetippte Vorschläge markiert, nichts übrig gemerkt',
    deutungWartet2
    && await warte(`!document.querySelector('.wartekarte')&&(${stand})?.schritt===${schrittVorDeutung}&&document.querySelector('#grossfeld')?.value==='1, aber ohne Stress'&&document.querySelectorAll('.opt.an').length===2&&!sessionStorage.getItem('pb_deuten')`, 8000), await js(zustand));
  // Rücknahme der AUFGABE per Deutung: alles, was an ihr hängt, fällt weg, die Schritte kommen wieder (Erkundung Deutung, P2)
  pruefe('Rücknahme der AUFGABE: Wahl aus Anfrage 2 und Eckdaten weg, kein Überspringen, zurück zur AUFGABE',
    await js(`(()=>{s.wahl.eckdaten={werte:[{art:'redezeit',zahl:'3',einheit:'minute',bezug:'antwort'}],saetze:['3 Minuten'],warten:[],eigen:''};s.wahl.inhalte=['X'];
      deutungAnwenden(SCHRITTE[s.schritt],{vorschlaege:[]},{wahl:[],zusatz:'',zurueck:['aufgabe'],frage:false,baustein:''},[]);
      return s.schritt===0&&!s.rueck&&!('aufgabe' in s.wahl)&&!('eckdaten' in s.wahl)&&!('inhalte' in s.wahl)&&!s.k2})()`), await js(zustand));
}

export async function dochEinVorschlag() {
  await zurAufgabe();
  await klick('[data-selbst]'); await klick('.opt[data-i="1"]');
  pruefe('„ich schreib\'s selbst“, dann doch ein Vorschlag: das normale Weiter ist wieder da und frei',
    await js(`(()=>{const w=document.querySelector('[data-weiter]');return !!w&&!w.hidden&&!w.disabled&&document.querySelector('#grossweiter').hidden})()`));
  await klick('[data-weiter]');
  pruefe('… und führt mit dem Vorschlag weiter', await warte(`(${stand})?.schritt>=1&&(${stand}).aufgabeNr===1`, 8000), await js(zustand));
}

export async function fotoUndFehlermeldung() {
  pruefe('Foto-Muster der Seite: „Fotosynthese“ und „Fotovoltaik“ sind kein Foto, „ein Foto vom Heft“ schon',
    await js(`!MUSTER.foto.test('Lernzettel zur Fotosynthese')&&!MUSTER.foto.test('Fotovoltaik')&&MUSTER.foto.test('ein Foto vom Heft')&&MUSTER.foto.test('Screenshot')`));
  await js(`(()=>{const st=${stand};st.hinweis='Die KI antwortet gerade nicht.';st.fehlerHinweis=st.hinweis;sessionStorage.setItem('pb_stand8',JSON.stringify(st));return true})()`);
  await s('Page.reload', {});
  await warte(`!!document.querySelector('h2')&&!document.querySelector('.wartekarte')`, 8000); await pause(300);
  pruefe('Fehlermeldung von vor dem Neuladen steht nicht ohne ihr „Nochmal versuchen“ da',
    await js(`!document.querySelector('#inhalt').textContent.includes('Die KI antwortet gerade nicht')`), await js(zustand));
}

// Getippte Idee übersteht ein Neuladen während des Wartens auf Anfrage 1
export async function neuladenBeimWarten() {
  await neuStart(); await klick('[data-schule="5"]'); await klick('[data-zahl="6"]'); await warte(idee, 3000);
  await bremse(true); await tippIdee('Referat über Vulkane auf Island'); const ideeWartet = await warte(wartet, 4000);
  await s('Page.reload', {});
  pruefe('Neuladen beim Warten auf Anfrage 1: die getippte Idee steht wieder im Feld',
    ideeWartet && await warte(`document.querySelector('#grossfeld')?.value==='Referat über Vulkane auf Island'`, 8000), await js(zustand));
  pruefe('Länge: Schreibfeld und Kappung kommen aus lib/regeln/ und lib/server/ (kein Platzhalter übrig)',
    await js(`document.querySelector('#grossfeld').maxLength===1000&&NACHRICHT_MAX===1500&&BAU_FELD_MAX>1000&&kappe('x'.repeat(BAU_FELD_MAX+5)).length===BAU_FELD_MAX`));
}

// „Neuen Prompt bauen“ behält die Klasse und führt zur Idee; das Logo beginnt bei der Klassenwahl
export async function neuerPrompt() {
  await beispiel(5, 6, 'referat über vulkane auf island');
  for (let i = 0; i < 14 && !(await js(`!!document.querySelector('#nochmal')`)); i++) {
    await js(`(()=>{const o=document.querySelector('.opt[data-i="0"]');if(o&&o.getAttribute('aria-pressed')!=='true')o.click();return true})()`);
    await pause(450); await klick('[data-weiter]'); await warte(`!document.querySelector('.wartekarte')`, 10000);
  }
  await klick('#nochmal');
  pruefe('„Neuen Prompt bauen“: Idee mit derselben Klasse, alter Stand weg',
    await warte(`${idee}&&document.querySelector('.abz')?.textContent==='AHS · 6.'&&!sessionStorage.getItem('pb_stand8')`, 4000), await js(zustand));
}

// Eindeutige Idee (Entscheidung fragen): keine AUFGABE-Frage; der eine Vorschlag ist eingebaut, die Eckdaten-Seite mit freiem Feld kommt, „zurück“ führt zur Idee
export async function eindeutigeIdee() {
  await neuStart();
  await klick('[data-schule="5"]');
  await klick('[data-zahl="6"]');
  await warte(idee, 3000);
  await warte(`!document.querySelector('.rein-b')`, 2000);
  await tippIdee('mach mir vokabelkarten zu englisch');
  pruefe('Eindeutige Idee: keine AUFGABE-Frage, gleich die Eckdaten-Seite mit freiem Feld, „Eingebaut:“ nennt die übernommene AUFGABE',
    await warte(`${h2}==='Wie viele Vokabelkarten brauchst du?'&&!!document.querySelector('[data-selbst]')&&!document.querySelector('.wartekarte')`, 10000)
   && await js(`(()=>{const st=${stand};return st.schritt===2&&st.aufgabeNr===0&&st.wahl.aufgabe==='Erstell mir Vokabelkarten zum Stoff.'&&document.querySelector('.ki')?.textContent.trim()==='Eingebaut: Vokabelkarten zum Stoff'})()`), await js(zustand));
  await klick('[data-zurueck]');
  pruefe('Eindeutige Idee → zurück: die Idee mit ihrem Text im Feld, kein AUFGABE-Bildschirm',
    await warte(`${idee}&&document.querySelector('#grossfeld')?.value==='mach mir vokabelkarten zu englisch'`, 4000), await js(zustand));
}

// Maskierung: esc() macht aus jedem Sonderzeichen Text; eine Zeile mit HTML erscheint als Text, nicht als Element
export async function maskierung() {
  const roh = '<b x="1">&\'</b>', html = '<img src=x><b>fett</b>';
  pruefe('esc() maskiert &, <, >, " und \' (eine Zeile mit HTML bleibt Text)',
    await js(`esc(${JSON.stringify(roh)})==='&lt;b x=&quot;1&quot;&gt;&amp;&#39;&lt;/b&gt;'
    &&(()=>{const d=document.createElement('div');d.innerHTML=zeile('',${JSON.stringify(html)});return !d.querySelector('img,b')&&d.textContent.includes(${JSON.stringify(html)})})()`));
}

export async function infoteilVomImpressum() {
  await s('Emulation.setEmulatedMedia', { features: [] });
  await s('Page.navigate', { url: url.replace(/#.*$/, '') + 'impressum.html' });
  await warte(`!!document.querySelector('#fuss-ueber')`);
  await klick('#fuss-ueber');
  pruefe('Impressum: Kachel „Was ist malziPROMPT?“ (./#ueber) öffnet die Hauptseite mit offenem Infoteil im Blick',
    await warte(`getComputedStyle(document.querySelector('#ueber')).display==='block'&&!!document.querySelector('#inhalt h2')`)
    && await warte(`Math.abs(document.querySelector('#ueber').getBoundingClientRect().top)<40`, 3000));
}

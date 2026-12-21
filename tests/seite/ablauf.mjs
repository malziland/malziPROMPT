// Ablauf der Seite ohne Browser: die echten Dateien aus web/seite/programm/ laufen in node, Oberfläche und api() sind Attrappen. Jede
// KI-Antwort kommt von Hand, so lassen sich Reihenfolgen prüfen, die der Rauchtest nicht trifft (späte Antworten, „zurück“ im Warten,
// geänderte Eckdaten; Entscheidung fragen). Zu jeder Anfrage prüft die Attrappe wie der Server, ob die Siegel den Verlauf decken.
// Aufruf: node tests/seite/ablauf.mjs (läuft auch in tests/server/42). Ausgabe je Fall „ok“ oder „FEHLER“, Ende 1 bei einem Fehler.
import fs from 'node:fs';
import vm from 'node:vm';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ORT = join(dirname(fileURLToPath(import.meta.url)), '../../web/seite/programm');
const quelle = f => fs.readFileSync(join(ORT, f + '.js'), 'utf8').replace(/\{\{INHALTE_MAX\}\}/g, '8').replace(/\{\{[A-Z_]+\}\}/g, '3');

const ATTRAPPE = `let inhalt={querySelector:()=>null,querySelectorAll:()=>[],addEventListener(){}},document={addEventListener(){}},warteUhr=null,nochmalLos=null,vorwaerts=false;
const $=()=>null,window={sessionStorage:{getItem(){return null},setItem(){},removeItem(){}}};
const ANFRAGE3_ECKDATEN='ECKDATEN:',ANFRAGE3_OFFEN='OFFEN:',ANFRAGE3_HILFE='WAS:',WEISS_NICHT='Weiß ich noch nicht',ECKDATEN_BEZUEGE={},WARTEN={eckdaten:'',sonst:''},AUSGABE=[['text','Text']],NACHRICHT_MAX=1500,KI_WARTEN_SCHLUSS_MS=1,SATZ_ZEIT='Zeit',SATZ_NEU='neu';
const GEZEIGT=[],OFFEN=[];function ladeAnzeige(){}function codeBildschirm(){}function schlussBildschirm(){}function zurVorFehler(){return ()=>{}}
function kappe(x){return x}function start(){}function ideeBildschirm(){}function fertig(){}
function api(k,stopp){return new Promise(r=>{const e={k,r,teil:k.teil||(k.bauen?'bauen':k.nachrichten.length)};OFFEN.push(e);stopp.addEventListener('abort',()=>{e.ab=true;r({status:0,antwort:null,zeit:false})})})}
function zeigeSchritt(){GEZEIGT.push(SCHRITTE[s.schritt].id);vorWarten={s,json:JSON.stringify(s)}}
`;
const AUSGANG = ';globalThis.X={GEZEIGT,OFFEN,get s(){return s},set s(v){s=v},set k2Lauf(v){k2Lauf=v},weiter,zurueck,naechster,SCHRITTE,IDX,text3}';

function seite() {
  let a = ['zustand', 'schrittfolge', 'schritte', 'auswahl', 'zurueck', 'anfragen', 'ki_fragen'].map(quelle).join('\n');
  a = a.replace(/let warteUhr=null;/, '').replace(/function ladeAnzeige\(/, 'function ladeAnzeigeEcht(');
  const schluss = quelle('fertig');
  const c = { AbortController, JSON, setTimeout, clearTimeout, console, fetch() {} };
  vm.createContext(c);
  vm.runInContext(ATTRAPPE + a + '\n' + schluss.slice(0, schluss.indexOf('function promptHTML')) + AUSGANG, c);
  return c.X;
}

const drei = n => [1, 2, 3].map(i => ({ knopf: n + i, satz: n + i }));
const frage = n => ({ frage: n + '?', betont: '', warum: '', vorschlaege: drei(n) });
const leer = { frage: '', vorschlaege: [] };
const inhalte = (x = {}) => ({ inhalte: frage('inhalte'), ...x });
const lage = (x = {}) => ({ hinweis: '', haengt: frage('haengt'), wozu: { schon: '', ...frage('wozu') }, ...x });
const zweck = t => ({ ...leer, schon: t });
const form = { form: frage('form'), umfang: leer };
const takt = () => new Promise(r => setTimeout(r, 2));

const siegelDecken = (n, siegel) => siegel.length === (n.length - 1) / 2 && siegel.every((x, j) => x === JSON.stringify(n.slice(0, 2 * j + 2)));
let nr = 0;
// Beantwortet die erste offene Anfrage dieses Teils (Anfrage 3: 5, Anfrage 4: 7 Nachrichten); mit: nur eine, deren Nachricht das enthält
async function antworte(X, teil, daten, mit = '') {
  const e = X.OFFEN.find(x => x.teil === teil && !x.ab && !x.fertig && JSON.stringify(x.k).includes(mit));
  if (!e) throw new Error('keine offene Anfrage ' + teil);
  e.fertig = true;
  if (!siegelDecken(e.k.nachrichten, e.k.siegel)) throw new Error('Siegel deckt den Verlauf nicht: ' + teil);
  const inhalt = [{ type: 'text', text: JSON.stringify(daten) + (++nr) }];
  e.r({ status: 200, antwort: { ok: true, antwort: daten, inhalt, siegel: JSON.stringify([...e.k.nachrichten, { role: 'assistant', content: inhalt }]) } });
  await takt();
}
async function waehle(X, wert) {
  const sch = X.SCHRITTE[X.s.schritt];
  X.weiter(sch, sch.id === 'eckdaten' ? { werte: [], saetze: [], warten: [], eigen: wert } : wert, String(wert), '');
  await takt();
}
async function zurueck(X, mal = 1) { while (mal--) { X.zurueck(); await takt(); } }
const hier = X => X.SCHRITTE[X.s.schritt]?.id;
const offen = X => X.OFFEN.filter(e => !e.ab && !e.fertig).map(e => e.teil);
const letzte = X => X.OFFEN.at(-1).k.nachrichten.at(-1).content;

// Bis nach der Eckdaten-Seite; „inhalte“ und „lage“ laufen
async function bisEckdaten(eckdaten) {
  const X = seite();
  const n = [{ role: 'user', content: 'idee' }, { role: 'assistant', content: [{ type: 'text', text: 'k1' }] }];
  const fakten = { luecke: { frage: 'Lücke?', beispiele: ['b'] }, eckdaten: { titel: 'e', fragen: [], frei: 'frei?', frei_art: 'x' } };
  X.s = { schritt: 0, klasse: 'k', idee: 'i', k1: { aufgabe: { frage: 'Aufgabe?', vorschlaege: drei('aufgabe').map(v => ({ ...v, ...fakten })) }, angabe: '' }, aufgabeNr: -1,
    k2: null, k2teile: {}, k3: null, k3Text: '', k4: null, k4Text: '', wahl: {}, zeig: {}, verlauf: n, siegel: [JSON.stringify(n)], schnell: false, hinweis: '' };
  await X.naechster(); await waehle(X, 'aufgabe1'); await waehle(X, 'stoff'); await waehle(X, eckdaten);
  return X;
}
async function bisForm() {
  const X = await bisEckdaten('E1');
  await antworte(X, 'inhalte', inhalte()); await antworte(X, 'lage', lage());
  await waehle(X, ['i']); await waehle(X, ['h']); await waehle(X, 'z'); await antworte(X, 5, form);
  return X;
}
async function bisPasstWenn() {
  const X = await bisForm();
  await waehle(X, ['FORM-Wahl']); await antworte(X, 7, { passt_wenn: frage('passt') });
  return X;
}

const FAELLE = {
  async 'normaler Weg bis FORM: jede Frage einmal, „lage“ kennt die Eckdaten'() {
    const X = await bisForm();
    return X.GEZEIGT.join() === 'aufgabe,stichwort,eckdaten,inhalte,haengt,wozu,form' && X.s.verlauf[2].content.includes('ECKDATEN: E1');
  },
  async 'eingesetzter Zweck mit altem Termin gilt nie für geänderte Eckdaten'() {
    const X = await bisEckdaten('Test in 2 Wochen');
    await antworte(X, 'inhalte', inhalte()); await antworte(X, 'lage', lage({ haengt: leer, wozu: zweck('Für den Test in 2 Wochen.') }));
    await waehle(X, ['i']); await antworte(X, 5, form); await zurueck(X, 2); await waehle(X, 'Test in 3 Tagen');
    await antworte(X, 'lage', lage({ haengt: leer, wozu: zweck('Für den Test in 3 Tagen.') })); await waehle(X, ['i']);
    return letzte(X).includes('Test in 3 Tagen') && !letzte(X).includes('2 Wochen');
  },
  async 'ebenso, wenn die Hilfe-Frage schon beantwortet war'() {
    const X = await bisEckdaten('Test in 2 Wochen');
    await antworte(X, 'inhalte', inhalte()); await antworte(X, 'lage', lage({ wozu: zweck('Für den Test in 2 Wochen.') }));
    await waehle(X, ['i']); await waehle(X, ['h']); await antworte(X, 5, form); await zurueck(X, 3); await waehle(X, 'Test in 3 Tagen');
    return offen(X).join() === 'lage' && !('wozu' in X.s.wahl);
  },
  async 'nichts beantwortet: geänderte Eckdaten holen „lage“ neu'() {
    const X = await bisEckdaten('E1');
    await antworte(X, 'inhalte', inhalte()); await antworte(X, 'lage', lage({ haengt: leer }));
    await waehle(X, ['i']); await zurueck(X, 2); await waehle(X, 'E2');
    return hier(X) === 'inhalte' && offen(X).join() === 'lage' && letzte(X).includes('E2');
  },
  async 'beantwortete Fragen bleiben bei geänderten Eckdaten'() {
    const X = await bisForm();
    await zurueck(X, 4); await waehle(X, 'E2');
    return hier(X) === 'inhalte' && offen(X).length === 0 && X.s.wahl.haengt[0] === 'h' && X.s.wahl.wozu === 'z';
  },
  async 'späte „lage“ zu alten Eckdaten wird verworfen'() {
    const X = await bisEckdaten('E1');
    await antworte(X, 'inhalte', inhalte()); await zurueck(X); await waehle(X, 'E2');
    await antworte(X, 'lage', lage({ wozu: { schon: '', ...frage('alt') } }), 'E1'); await antworte(X, 'lage', lage({ wozu: { schon: '', ...frage('neu') } }), 'E2');
    return X.s.k2.wozu.frage === 'neu?' && X.s.verlauf[2].content.includes('E2');
  },
  async '„zurück“ beim Warten auf FORM mischt keine zwei Stände'() {
    const X = await bisEckdaten('E1');
    await antworte(X, 'inhalte', { inhalte: leer }); await antworte(X, 'lage', lage()); await zurueck(X); await waehle(X, 'E2');
    await antworte(X, 'lage', lage({ haengt: leer, wozu: zweck('Zweck zu E2') })); await zurueck(X); await waehle(X, 'E1');
    return offen(X).join() === 'lage' && !JSON.stringify(X.s.wahl).includes('E2') && X.s.siegel.length === 1;
  },
  async 'WOZU bei PASST WENN zurückgenommen: FORM kommt wieder und geht nicht verloren'() {
    const X = await bisPasstWenn();
    delete X.s.wahl.wozu; X.s.rueck = X.s.schritt; X.s.schritt = X.IDX.wozu; X.naechster(); await takt();
    await waehle(X, 'z2'); await antworte(X, 5, form);
    return hier(X) === 'form';
  },
  async 'Stand einer älteren Fassung neu geladen: FORM kommt wieder'() {
    const X = await bisPasstWenn();
    X.s.k3Text = X.s.k3Text.replace('WAS:', 'ALT:'); X.s = JSON.parse(JSON.stringify(X.s)); X.k2Lauf = null; X.naechster(); await takt();
    await antworte(X, 5, form);
    return hier(X) === 'form';
  },
};

let fehler = 0;
for (const [name, f] of Object.entries(FAELLE)) {
  let gut = false, grund = '';
  try { gut = await f(); } catch (e) { grund = ' (' + e.message + ')'; }
  if (!gut) fehler++;
  console.log((gut ? 'ok ' : 'FEHLER ') + name + grund);
}
process.exit(fehler ? 1 : 0);

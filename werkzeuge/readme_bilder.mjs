// Bildschirmfotos für die README (docs/bilder/01-start.png … 06-infoteil.png): echte Seite aus dem Testpaket (Schein-KI, kostenlos,
// nur Beispieldaten), Handybreite 390 × 844, doppelte Pixeldichte. Chrome headless über das DevTools-Protokoll wie
// tests/browser_klassenwahl.mjs. Die Bilder danach ansehen, bevor sie committet werden.
// Aufruf: python3 -I werkzeuge/paket.py --test; php -S 127.0.0.1:8765 -t dist/malziprompt-test &
//         node werkzeuge/readme_bilder.mjs http://127.0.0.1:8765/ [docs/bilder]
// Braucht nur node (ab 22, eingebautes WebSocket) und Chrome; CHROME=… setzt den Pfad.
import { spawn } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [url, ordner = 'docs/bilder'] = process.argv.slice(2);
if (!url) { console.error('Aufruf: node werkzeuge/readme_bilder.mjs <url> [<ordner>]'); process.exit(2); }
const chrome = process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const profil = mkdtempSync(join(tmpdir(), 'pb-bilder-'));
const prozess = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-sandbox', '--hide-scrollbars', '--remote-debugging-port=0', `--user-data-dir=${profil}`, 'about:blank'],
  { stdio: ['ignore', 'ignore', 'pipe'] });
const ende = code => { try { prozess.kill(); } catch (_) {} try { rmSync(profil, { recursive: true, force: true }); } catch (_) {} process.exit(code); };
setTimeout(() => { console.error('Zeit abgelaufen'); ende(1); }, 120000);

const wsAdresse = await new Promise((gut, schlecht) => {
  let text = '';
  prozess.stderr.on('data', d => { text += d; const m = text.match(/DevTools listening on (ws:\/\/\S+)/); if (m) gut(m[1]); });
  prozess.on('exit', () => schlecht(new Error('Chrome beendet')));
});
const ws = new WebSocket(wsAdresse);
await new Promise(r => ws.addEventListener('open', r));
let nr = 0, letzteFrage = ''; const offen = new Map();
ws.addEventListener('message', e => { const m = JSON.parse(e.data); if (m.id && offen.has(m.id)) { offen.get(m.id)(m); offen.delete(m.id); } });
const cdp = (method, params = {}, sessionId) => new Promise((gut, schlecht) => {
  const id = ++nr; offen.set(id, m => m.error ? schlecht(new Error(method + ': ' + m.error.message)) : gut(m.result));
  ws.send(JSON.stringify({ id, method, params, ...(sessionId ? { sessionId } : {}) }));
});
const { targetId } = await cdp('Target.createTarget', { url: 'about:blank' });
const { sessionId } = await cdp('Target.attachToTarget', { targetId, flatten: true });
const s = (m, p) => cdp(m, p, sessionId);
const BREITE = 390, HOEHE = 844;
await s('Emulation.setDeviceMetricsOverride', { width: BREITE, height: HOEHE, deviceScaleFactor: 2, mobile: true });
await s('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
await s('Page.enable'); await s('Runtime.enable');
const js = async ausdruck => (await s('Runtime.evaluate', { expression: ausdruck, awaitPromise: true, returnByValue: true })).result.value;
const warte = async (ausdruck, ms = 10000) => { for (let t = 0; t < ms; t += 100) { if (await js(ausdruck)) return; await new Promise(r => setTimeout(r, 100)); }
  console.error('Nicht erreicht: ' + ausdruck.slice(0, 160)); ende(1); };
const klick = sel => js(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});if(!e)return false;e.click();return true})()`);
const ruhe = () => new Promise(r => setTimeout(r, 400));
mkdirSync(ordner, { recursive: true });
// genau ein Handybildschirm an der aktuellen Scrollstelle, ohne Textcursor und Fokusring
const foto = async name => {
  await js(`document.activeElement&&document.activeElement.blur()`); await ruhe();
  const y = await js('scrollY');
  const { data } = await s('Page.captureScreenshot', { format: 'png', clip: { x: 0, y, width: BREITE, height: HOEHE, scale: 1 } });
  writeFileSync(join(ordner, name), Buffer.from(data, 'base64'));
  console.log(`Bild: ${join(ordner, name)}`);
};
const h2 = `(document.querySelector('h2')?.textContent||'')`;
const ring = (z, noch) => `document.querySelector('.ring .z')?.textContent==='${z}'&&(${JSON.stringify(noch)}===''||document.querySelector('.ring .noch')?.textContent===${JSON.stringify(noch)})&&!!document.querySelector('.opt[data-i="0"]')&&!document.querySelector('.wartekarte')`;
const tippen = t => js(`(()=>{const g=document.querySelector('#grossfeld');g.value=${JSON.stringify(t)};g.dispatchEvent(new Event('input'));return true})()`);
const schule = knopf => js(`(()=>{const b=[...document.querySelectorAll('[data-schule]')].find(b=>b.textContent===${JSON.stringify(knopf)});if(!b)return false;b.click();return true})()`);

// beantwortet jeden Schritt mit dem ersten Vorschlag, bis die Bedingung gilt: Welche Fragen kommen, hängt von der Art des Ergebnisses ab (Entscheidung fragen)
const weiterBis = async bedingung => {
  for (let n = 0; n < 8; n++) {
    await warte(`(${bedingung})||(${h2}!==${JSON.stringify(letzteFrage)}&&!!document.querySelector('.opt[data-i="0"]')&&!document.querySelector('.wartekarte'))`);
    if (await js(bedingung)) return;
    letzteFrage = await js(h2);
    await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  }
  console.error('Zu viele Schritte bis: ' + bedingung.slice(0, 160)); ende(1);
};

// frischer Start: Klassenwahl, AHS angetippt (zeigt die angebotenen Klassen)
await s('Page.navigate', { url });
await warte(`!!document.querySelector('[data-schule]')`);
await js(`sessionStorage.clear()`); await s('Page.reload', {});
await warte(`!!document.querySelector('[data-schule]')`);
await schule('AHS'); await warte(`!!document.querySelector('.zahl')`);
await foto('05-handy.png');
// Idee nach der Klassenwahl (HAK, 2. Klasse)
await schule('HAK'); await klick('[data-zahl="2"]');
await warte(`!!document.querySelector('[data-idee]')&&!document.querySelector('.rein-b')`);
await foto('01-start.png');
// eigene Idee, dann die AUFGABE mit Vorschlägen
await klick('[data-selbst]'); await tippen('präsentation über einen lehrberuf für berufsorientierung'); await klick('#grossweiter');
await warte(ring('1/7', ''));
await foto('02-frage.png');
await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
await warte(`${h2}==='Welcher Beruf?'`); await tippen('Elektrotechniker'); await klick('[data-weiter]');
await warte(`${h2}==='Noch zwei kurze Fragen'&&!!document.querySelector('.reihe .chip')`);
await klick('.reihe .chip[data-teil="0"][data-k="1"]'); await klick('.reihe .chip[data-teil="1"][data-k="0"]'); await klick('[data-weiter]');
await warte(ring('2/7', '')); for (const i of [0, 1, 2]) await klick(`.opt[data-i="${i}"]`); await klick('[data-weiter]');
// FORM mit Mehrfachauswahl; EHRLICHKEIT setzt der Server fix ein (Ring: „danach: PASST WENN, EHRLICHKEIT ist fix“)
const vorForm = ring('4/7', 'danach: PASST WENN, EHRLICHKEIT ist fix');
await weiterBis(vorForm); await klick('.opt[data-i="0"]'); await klick('.opt[data-i="1"]');
await js(`scrollTo(0,0)`);
await foto('03-fix.png');
await klick('[data-weiter]');
await warte(ring('6/7', '')); await klick('.opt[data-i="0"]'); await klick('.opt[data-i="1"]'); await klick('[data-weiter]');
await weiterBis(`${h2}==='Fehlt noch etwas Wichtiges?'`); await klick('[data-weiter]'); // Abschlussfrage (Entscheidung fragen)
await warte(`!!document.querySelector('#kopieren')`);
await js(`scrollTo(0,0)`);
await foto('04-fertig.png');
// Infoteil unter dem Werkzeug
await klick('#fuss-ueber');
await warte(`Math.abs(document.querySelector('#ueber').getBoundingClientRect().top)<40`, 3000);
await foto('06-infoteil.png');
ende(0);

// Chrome headless über das DevTools-Protokoll: starten, Befehle an die Seite, Skriptfehler und ausgelieferte Dateien (mit SHA-256)
// erfassen, Bildschirmfotos, sauber beenden. Für die Browser-Tests (tests/browser/chrome.mjs) und eigene Läufe über die Seite.
// Nur node (ab 22, eingebautes WebSocket) und Chrome; keine npm-Pakete. CHROME=… setzt den Pfad.
import { spawn } from 'node:child_process';
import { createHash } from 'node:crypto';
import { mkdtempSync, rmSync, writeFileSync, readFileSync, mkdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';

export const sha256 = daten => createHash('sha256').update(daten).digest('hex');
export const jetztUtc = () => new Date().toISOString().replace(/\.\d+Z$/, 'Z');
export const schlaf = ms => new Promise(r => setTimeout(r, ms));
export const leseJson = p => JSON.parse(readFileSync(p, 'utf8'));
export const schreibeJson = (p, d) => { mkdirSync(dirname(p), { recursive: true }); writeFileSync(p, JSON.stringify(d, null, 2) + '\n'); };

export function argumente(liste) {
  const a = {};
  for (let i = 0; i < liste.length; i++) {
    if (!liste[i].startsWith('--')) continue;
    const k = liste[i].slice(2);
    if (i + 1 < liste.length && !liste[i + 1].startsWith('--')) { a[k] = liste[++i]; } else { a[k] = true; }
  }
  return a;
}

// Chrome beenden und erst danach das Profil löschen: Chrome schreibt beim Herunterfahren noch hinein,
// ein sofortiges rmSync nach kill() ließ den Ordner liegen. Erst SIGTERM mit Frist, dann SIGKILL mit Frist, dann löschen
// (mit Wiederholungen, falls ein Hilfsprozess noch kurz schreibt). zu: Promise, das beim exit des Prozesses erfüllt ist.
export const prozessZu = prozess => new Promise(r => { prozess.once('exit', r); prozess.once('error', r); });
const bisZu = (zu, ms) => new Promise(r => { const t = setTimeout(() => r(false), ms); zu.then(() => { clearTimeout(t); r(true); }); });
const laeuft = prozess => prozess.exitCode === null && prozess.signalCode === null && prozess.pid !== undefined;
export async function chromeBeenden(prozess, zu, profil, { fristMs = 5000 } = {}) {
  if (laeuft(prozess)) {
    try { prozess.kill('SIGTERM'); } catch (_) {}
    if (!await bisZu(zu, fristMs)) {
      try { prozess.kill('SIGKILL'); } catch (_) {}
      await bisZu(zu, 2000);
    }
  }
  try { rmSync(profil, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 }); } catch (_) {}
}
// Letzter Ausweg beim Prozessende von node (synchron, ohne Warten): Chrome hart beenden, Profil löschen, soweit es geht.
export function chromeNotaus(prozess, profil) {
  if (laeuft(prozess)) { try { prozess.kill('SIGKILL'); } catch (_) {} }
  try { rmSync(profil, { recursive: true, force: true }); } catch (_) {}
}

// Chrome als Kindprozess mit eigenem Profil; node beendet ihn notfalls selbst (chromeNotaus beim Prozessende).
function chromeProzess(sichtbar) {
  const chrome = process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
  const profil = mkdtempSync(join(tmpdir(), 'pb-chrome-'));
  const prozess = spawn(chrome, [...(sichtbar ? [] : ['--headless=new']), '--disable-gpu', '--no-sandbox', '--remote-debugging-port=0', `--user-data-dir=${profil}`,
    '--no-first-run', '--no-default-browser-check', 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
  const zu = prozessZu(prozess);
  const notaus = () => chromeNotaus(prozess, profil);
  process.once('exit', notaus);
  return { prozess, zu, profil, notaus };
}

// Adresse des DevTools-Websockets aus der Ausgabe von Chrome.
function wsAdresseLesen(prozess) {
  return new Promise((gut, schlecht) => {
    let text = '';
    prozess.stderr.on('data', d => { text += d; const m = text.match(/DevTools listening on (ws:\/\/\S+)/); if (m) gut(m[1]); });
    prozess.on('exit', () => schlecht(new Error('Chrome beendet')));
    prozess.on('error', e => schlecht(new Error('Chrome startet nicht: ' + e.message)));
  });
}

// Befehle an Chrome (cdp) und Ereignisse der Seite: Skriptfehler und die ausgelieferten Dokumente, Skripte und Stile mit SHA-256.
// Die Sitzung der Seite trägt der Aufrufer in zustand.sitzung ein, sobald sie da ist (Network.getResponseBody braucht sie).
function cdpVerbindung(ws) {
  let nr = 0; const offen = new Map(); const skriptfehler = []; const antworten = new Map(); const ressourcen = [];
  const cdp = (method, params = {}, sessionId) => new Promise((gut, schlecht) => {
    const id = ++nr; offen.set(id, m => m.error ? schlecht(new Error(method + ': ' + m.error.message)) : gut(m.result));
    ws.send(JSON.stringify({ id, method, params, ...(sessionId ? { sessionId } : {}) }));
  });
  const zustand = { sitzung: null };
  ws.addEventListener('message', async e => {
    const m = JSON.parse(e.data);
    if (m.id && offen.has(m.id)) { offen.get(m.id)(m); offen.delete(m.id); return; }
    if (m.method === 'Runtime.exceptionThrown') skriptfehler.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
    if (m.method === 'Network.responseReceived' && ['Document', 'Script', 'Stylesheet'].includes(m.params.type)) {
      antworten.set(m.params.requestId, { url: m.params.response.url, typ: m.params.type, status: m.params.response.status });
    }
    if (m.method === 'Network.loadingFinished' && antworten.has(m.params.requestId)) {
      const r = antworten.get(m.params.requestId); antworten.delete(m.params.requestId);
      try {
        const b = await cdp('Network.getResponseBody', { requestId: m.params.requestId }, zustand.sitzung);
        ressourcen.push({ ...r, sha256: sha256(b.base64Encoded ? Buffer.from(b.body, 'base64') : Buffer.from(b.body, 'utf8')), zeit_utc: jetztUtc() });
      } catch (_) { ressourcen.push({ ...r, sha256: null, zeit_utc: jetztUtc() }); }
    }
  });
  return { cdp, zustand, skriptfehler, ressourcen };
}

// Neue Seite öffnen und einrichten: Fenstergröße, Bewegung aus. Gibt s (Befehl an die Seite) und die Browser-Version zurück.
async function seiteOeffnen({ cdp, zustand }, { breite, hoehe, mobil, ohneBewegung }) {
  const { targetId } = await cdp('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp('Target.attachToTarget', { targetId, flatten: true });
  zustand.sitzung = sessionId;
  const s = (m, p) => cdp(m, p, sessionId);
  await s('Page.enable'); await s('Runtime.enable'); await s('Network.enable');
  await s('Emulation.setDeviceMetricsOverride', { width: breite, height: hoehe, deviceScaleFactor: 1, mobile: mobil });
  if (ohneBewegung) await s('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
  const version = await cdp('Browser.getVersion');
  return { s, version };
}

// Skript in der Seite ausführen (js), auf eine Bedingung warten (warte) und die Seite fotografieren (foto, gibt die SHA-256 zurück).
function seitenWerkzeuge(s, breite) {
  const js = async ausdruck => {
    const r = await s('Runtime.evaluate', { expression: ausdruck, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error('Seitenskript: ' + (r.exceptionDetails.exception?.description || r.exceptionDetails.text));
    return r.result.value;
  };
  const warte = async (ausdruck, ms = 8000) => { for (let t = 0; t < ms; t += 100) { if (await js(ausdruck)) return true; await schlaf(100); } return false; };
  const foto = async pfad => {
    const h = await js('Math.max(innerHeight,document.documentElement.scrollHeight)');
    const { data } = await s('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: breite, height: Math.min(h, 6000), scale: 1 } });
    const b = Buffer.from(data, 'base64'); mkdirSync(dirname(pfad), { recursive: true }); writeFileSync(pfad, b);
    return sha256(b);
  };
  return { js, warte, foto };
}

export async function browserStarten({ breite = 390, hoehe = 844, mobil = true, ohneBewegung = true, sichtbar = false } = {}) {
  const { prozess, zu, profil, notaus } = chromeProzess(sichtbar);
  let ws = null;
  const ende = async () => { try { ws?.close(); } catch (_) {} await chromeBeenden(prozess, zu, profil); process.off('exit', notaus); };
  try {
    const wsAdresse = await wsAdresseLesen(prozess);
    ws = new WebSocket(wsAdresse);
    await new Promise(r => ws.addEventListener('open', r));
    const verbindung = cdpVerbindung(ws);
    const { s, version } = await seiteOeffnen(verbindung, { breite, hoehe, mobil, ohneBewegung });
    const { js, warte, foto } = seitenWerkzeuge(s, breite);
    return { s, js, warte, foto, ende, skriptfehler: verbindung.skriptfehler, ressourcen: verbindung.ressourcen,
      browser: { produkt: version.product, protokoll: version.protocolVersion, fenster: `${breite}x${hoehe}`, mobil, ohne_bewegung: ohneBewegung } };
  } catch (e) { // Start gescheitert: Der Aufrufer bekommt kein ende(), darum hier aufräumen
    await ende();
    throw e;
  }
}

// Chrome headless für den Browser-Test, gesteuert über das DevTools-Protokoll, Handybreite 390: starten, Ausdrücke auf der Seite auswerten,
// klicken, tippen, Bildschirmfotos, Prüfzeilen und das Ende samt Aufräumen. Braucht nur node (ab 22, eingebautes WebSocket) und Chrome.
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { prozessZu, chromeBeenden, chromeNotaus } from './cdp.mjs';

// Schutz vor einem Hänger: So lange darf es bis zur nächsten Prüfzeile dauern. Keine Frist für den ganzen Lauf, denn der wächst mit jeder
// Prüfung, ohne dass etwas hängt.
const STILLSTAND_MS = 60000;
let stillstand;
const lebt = () => { clearTimeout(stillstand); stillstand = setTimeout(() => { console.log(`  FEHLER Zeit abgelaufen: ${STILLSTAND_MS / 1000} s ohne Ergebnis`); ende(1); }, STILLSTAND_MS); };

// Der Ton der Seite (tropfen()) läuft mit echten Bausteinen, aber ohne Tongerät: Hängt die Tonausgabe des Rechners, blockiert
// „new AudioContext()“ jede Seite (am je 10 s, auch eine leere), und der Test mäße den Rechner statt der Seite.
const TON_OHNE_GERAET = 'window.AudioContext=class extends OfflineAudioContext{constructor(){super(1,44100,44100)}resume(){return Promise.resolve()}};';

/** Adresse der Startseite. */
export let url = '';
/** Fehler aus Skripten der Seite. */
export const skriptfehler = [];
let bilder; // Ordner für Bildschirmfotos, leer: keine
let fehler = 0;
let sitzung; // Befehl an die Seite: (Methode, Parameter) => Ergebnis
/** Befehl des DevTools-Protokolls an die Seite. */
export const s = (methode, parameter) => sitzung(methode, parameter);

export const pruefe = (name, ok, info = '') => {
  console.log(`  ${ok ? 'ok    ' : 'FEHLER'} ${name}${ok || !info ? '' : ' (' + info + ')'}`);
  if (!ok) fehler = 1;
  lebt();
};

/** Startet Chrome mit leerer Seite; ab hier räumt jedes Ende des Programms Chrome und sein Profil weg. */
export async function chromeStarten(programm, adresse, bilderordner) {
  url = adresse;
  bilder = bilderordner;
  const profil = mkdtempSync(join(tmpdir(), 'pb-chrome-'));
  const prozess = spawn(programm, ['--headless=new', '--disable-gpu', '--no-sandbox', '--remote-debugging-port=0', `--user-data-dir=${profil}`, 'about:blank'],
    { stdio: ['ignore', 'ignore', 'pipe'] });
  aufraeumen(prozess, profil);
  const cdp = await verbinden(await wsAdresse(prozess));
  const { targetId } = await cdp('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await cdp('Target.attachToTarget', { targetId, flatten: true });
  sitzung = (methode, parameter) => cdp(methode, parameter, sessionId);
  await s('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 2, mobile: true });
  await s('Page.enable');
  await s('Runtime.enable');
  await s('Page.addScriptToEvaluateOnNewDocument', { source: TON_OHNE_GERAET });
}

let ende; // beendet Chrome und dann das Programm mit diesem Rückgabewert

// Erst Chrome beenden und auf sein Ende warten, dann das Profil löschen (chromeBeenden()); auch bei Fehler, Zeitablauf und Abbruch.
function aufraeumen(prozess, profil) {
  const zu = prozessZu(prozess);
  let endet = false;
  ende = async code => { if (endet) return; endet = true; await chromeBeenden(prozess, zu, profil); process.exit(code); };
  const abbruch = e => { console.log('  FEHLER ' + (e?.stack || e)); ende(1); };
  process.on('exit', () => chromeNotaus(prozess, profil)); // letzter Ausweg, falls node anders endet
  process.on('uncaughtException', abbruch);
  process.on('unhandledRejection', abbruch);
  for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => ende(1));
  lebt();
}

const wsAdresse = prozess => new Promise((gut, schlecht) => {
  let text = '';
  prozess.stderr.on('data', d => { text += d; const m = text.match(/DevTools listening on (ws:\/\/\S+)/); if (m) gut(m[1]); });
  prozess.on('exit', () => schlecht(new Error('Chrome beendet')));
  prozess.on('error', e => schlecht(new Error('Chrome startet nicht: ' + e.message)));
});

/** Verbindung zu Chrome; Rückgabe: Befehl (Methode, Parameter, Sitzung) => Ergebnis. */
async function verbinden(adresse) {
  const ws = new WebSocket(adresse);
  await new Promise(r => ws.addEventListener('open', r));
  let nr = 0;
  const offen = new Map();
  ws.addEventListener('message', e => {
    const m = JSON.parse(e.data);
    if (m.id && offen.has(m.id)) { offen.get(m.id)(m); offen.delete(m.id); }
    if (m.method === 'Runtime.exceptionThrown') skriptfehler.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
  });
  return (method, params = {}, sessionId) => new Promise((gut, schlecht) => {
    const id = ++nr;
    offen.set(id, m => m.error ? schlecht(new Error(method + ': ' + m.error.message)) : gut(m.result));
    ws.send(JSON.stringify({ id, method, params, ...(sessionId ? { sessionId } : {}) }));
  });
}

/** Schlusszeile und Ende des Programms; rot, sobald eine Prüfung rot war. */
export function abschliessen() {
  console.log(fehler ? 'KLASSENWAHL: fehlgeschlagen' : 'KLASSENWAHL: bestanden');
  ende(fehler);
}

/** Wert eines Ausdrucks auf der Seite. */
export const js = async ausdruck => (await s('Runtime.evaluate', { expression: ausdruck, awaitPromise: true, returnByValue: true })).result.value;
export const pause = ms => new Promise(r => setTimeout(r, ms));

/** Wartet, bis der Ausdruck auf der Seite wahr ist; false nach Ablauf der Zeit. */
export const warte = async (ausdruck, ms = 8000) => {
  for (let t = 0; t < ms; t += 100) {
    if (await js(ausdruck)) return true;
    await pause(100);
  }
  return false;
};

export const klick = sel => js(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});if(!e)return false;e.click();return true})()`);

export const taste = async (key, code, text) => {
  for (const type of ['keyDown', 'keyUp']) await s('Input.dispatchKeyEvent', { type, key, code, ...(type === 'keyDown' && text ? { text } : {}) });
};

const ablegen = (name, data) => {
  writeFileSync(join(bilder, name), Buffer.from(data, 'base64'));
  console.log(`  Bild: ${join(bilder, name)}`);
};

/** Foto des ganzen Bildschirms bis zum Ende des Inhalts. */
export const foto = async name => {
  if (!bilder) return;
  const h = await js(`Math.max(innerHeight,Math.ceil(document.querySelector('#inhalt').getBoundingClientRect().bottom))`);
  const { data } = await s('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: 390, height: h, scale: 1 } });
  ablegen(name, data);
};

/** Foto genau eines Handybildschirms (390x844) an der aktuellen Scrollstelle. */
export const fotoFenster = async name => {
  if (!bilder) return;
  const y = await js('scrollY');
  const { data } = await s('Page.captureScreenshot', { format: 'png', clip: { x: 0, y, width: 390, height: 844, scale: 1 } });
  ablegen(name, data);
};

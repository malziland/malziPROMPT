// Gemeinsame Handgriffe auf der Seite: frisch starten, tippen, KI-Antworten zurückhalten, zur AUFGABE kommen.
import { js, klick, pause, s, url, warte } from './chrome.mjs';
import { abz, aufgabeDa, gedrueckt, idee, zurueckDa } from './ausdruecke.mjs';

/** Frischer Start: leere Sitzung, die Seite beginnt mit der Klassenwahl. */
export async function neuStart() {
  await s('Page.navigate', { url });
  await warte(`!!document.querySelector('[data-schule]')`);
  await js(`sessionStorage.clear()`);
  await s('Page.reload', {});
  return warte(`!!document.querySelector('[data-schule]')`);
}

/**
 * Hält die Antworten von api.php zurück, solange an; das Abbrechen (signal) wird dabei übergangen, damit die Antwort wirklich spät
 * eintrifft und die Seite sie selbst verwerfen muss.
 */
export const bremse = an => js(`(()=>{if(!window.__f){const f=window.fetch;window.__f=f;window.fetch=(u,o={})=>{if(!window.__halt)return f(u,o);
  const {signal,...rest}=o,p=f(u,rest);return new Promise(w=>{const los=()=>window.__halt?setTimeout(los,30):w(p);los()})}}window.__halt=${an};return true})()`);

/** Knopf k der Reihe t auf der Eckdaten-Seite antippen. */
export const eckTipp = (t, k) => klick(`.reihe .chip[data-teil="${t}"][data-k="${k}"]`);

/** Text ins Schreibfeld, ohne weiterzugehen. */
export const tippFeld = t => js(`(()=>{const g=document.querySelector('#grossfeld');g.value=${JSON.stringify(t)};g.dispatchEvent(new Event('input'));return true})()`);

/** Text ins Schreibfeld und mit dem Knopf daneben weiter. */
export const tippWeiter = t => js(`(()=>{const g=document.querySelector('#grossfeld');g.value=${JSON.stringify(t)};g.dispatchEvent(new Event('input'));document.querySelector('#grossweiter').click()})()`);

/** „ich schreib's selbst“ öffnen, Text tippen und weiter. */
export async function tippIdee(t) {
  await klick('[data-selbst]');
  await tippWeiter(t);
}

/** Mit „zurück“ bis zum gesuchten Bildschirm, höchstens so viele Schritte. */
export async function zurueckBis(ausdruck, hoechstens) {
  for (let i = 0; i < hoechstens && !(await js(ausdruck)); i++) {
    await klick('[data-zurueck]');
    await pause(150);
  }
}

/** Von vorn bis zur Idee. */
async function bisIdee(schule, zahl) {
  await neuStart();
  await klick(`[data-schule="${schule}"]`);
  if (zahl) await klick(`[data-zahl="${zahl}"]`);
  await warte(idee, 3000);
}

/** Von vorn mit einer getippten Idee bis nach der AUFGABE (erster Vorschlag). */
export async function beispiel(schule, zahl, ideeText) {
  await bisIdee(schule, zahl);
  await warte(`!document.querySelector('.rein-b')`, 2000);
  await tippIdee(ideeText);
  await warte(aufgabeDa, 10000);
  await klick('.opt[data-i="0"]');
  await klick('[data-weiter]');
}

/** Von vorn mit einer Idee als Knopf bis zur AUFGABE. */
export async function zurAufgabe() {
  await bisIdee(5, 6);
  await warte(`!document.querySelector('.rein-b')`, 2000);
  await klick('[data-idee]');
  return warte(`!!document.querySelector('.opt[data-i="0"]')&&!document.querySelector('.wartekarte')`, 10000);
}

/** Klassenwahl ohne Rest vom letzten Mal: nichts markiert, kein Stand, kein Abzeichen, kein zurück. */
export const frisch = async () => await warte(`!!document.querySelector('[data-schule]')&&!document.querySelector('.ring')`)
  && JSON.stringify(await js(gedrueckt)) === '[]'
  && await js(`document.querySelector('#klassen').innerHTML===''&&!document.querySelector('.zahl.an')&&sessionStorage.getItem('pb_klasse')===null&&sessionStorage.getItem('pb_stand8')===null`)
  && (await js(abz)) === '' && !(await js(zurueckDa));

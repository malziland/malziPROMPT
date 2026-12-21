// Was am Ende zählt: kopieren mit echter Maus, „Nicht vergessen“, was beim Bauen an den Server geht, Maskierung des fertigen Prompts;
// dazu Klicksperre, Ton und Wartegrenze.
import { js, klick, pause, pruefe, s, warte } from './chrome.mjs';
import { zustand } from './ausdruecke.mjs';
import { beispiel, zurAufgabe } from './handgriffe.mjs';

const mitte = sel => js(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});if(!e)return null;e.scrollIntoView({block:'center'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2}})()`);
const druck = async ({ x, y }) => {
  for (const type of ['mousePressed', 'mouseReleased']) await s('Input.dispatchMouseEvent', { type, x, y, button: 'left', clickCount: 1 });
};
/** Echter Mausklick auf die Mitte: trifft nur, was sichtbar ist und nicht verdeckt wird. */
const maus = async sel => { const p = await mitte(sel); if (p) await druck(p); return !!p; };
const frei = () => warte('performance.now()>=gesperrtBis', 2000);
const knopf = `document.querySelector('#kopieren')?.textContent.trim()`;

/** Einmal bis zum fertigen Prompt; die weiteren Prüfungen hier setzen auf diesem Stand auf. */
export async function bisFertig() {
  await beispiel(5, 6, 'referat über vulkane auf island');
  for (let i = 0; i < 14 && !(await js(`!!document.querySelector('#kopieren')`)); i++) {
    await js(`(()=>{const o=document.querySelector('.opt[data-i="0"]');if(o&&o.getAttribute('aria-pressed')!=='true')o.click();return true})()`);
    await klick('[data-weiter]'); await warte(`!document.querySelector('.wartekarte')`, 10000); await pause(50);
  }
  pruefe('Bis zum fertigen Prompt', await js(`!!document.querySelector('#kopieren')`), await js(zustand));
}

export async function promptKopieren() {
  const roh = 'AUFGABE: Erklär <img src=x onerror="window.__boese=1"> & „Vulkane“.\n\nFORM: Zeile 1\nZeile 2';
  await js(`(()=>{s.prompt=${JSON.stringify(roh)};fertig();Object.defineProperty(navigator,'clipboard',{configurable:true,value:{writeText:t=>{window.__kopiert=t;return Promise.resolve()}}});return true})()`);
  await frei();
  pruefe('Fertiger Prompt: HTML darin bleibt lesbarer Text, kein Element, kein Skript', await js(`!document.querySelector('.pk img')&&!window.__boese&&document.querySelector('.pk').textContent.includes('<img src=x onerror="window.__boese=1"> &')`));
  await maus('#kopieren');
  pruefe('Kopieren mit echter Maus: genau der Prompt liegt in der Zwischenablage, der Knopf sagt „Kopiert“',
    await warte(`window.__kopiert===${JSON.stringify(roh)}&&${knopf}==='Kopiert'`, 2000), await js(`JSON.stringify([window.__kopiert,${knopf}])`));
  await js(`(()=>{fertig();navigator.clipboard.writeText=()=>Promise.reject(new Error('nein'));document.execCommand=()=>false;return true})()`);
  await frei();
  await maus('#kopieren');
  pruefe('Kopieren verboten: kein „Kopiert“, der Prompt ist markiert und der Knopf sagt es',
    await warte(`${knopf}==='Markiert, jetzt selbst kopieren'&&String(getSelection()).includes('Vulkane')`, 2000), await js(knopf));
}

export async function nichtVergessen() {
  const hinweis = (beispiel, angabe, eigen) => js(`(()=>{s.wahl.beispiel=${JSON.stringify(beispiel)};s.k1.angabe=${JSON.stringify(angabe)};s.k1.eigener_text=${JSON.stringify(eigen)};fertig();
    return [...document.querySelectorAll('.sticker.anhaengen')].map(x=>x.textContent).join('|')})()`);
  pruefe('„Nicht vergessen“: Vorbild, Angabe und eigener Text, jeweils mit Namen; ohne Material kein Hinweis',
    (await hinweis('anhang', '', '')).startsWith('Nicht vergessen: Das Vorbild hängst du selbst an.')
    && (await hinweis('angabe', 'die Angabe zur Schularbeit', '')).startsWith('Nicht vergessen: Füg die Angabe zur Schularbeit in deiner KI unter dem Prompt ein')
    && (await hinweis('', '', 'deinen Aufsatz')).startsWith('Nicht vergessen: Füg deinen Aufsatz in deiner KI unter dem Prompt ein')
    && await hinweis('', '', '') === '');
}

export async function bauenSendetAlles() {
  const gesendet = JSON.parse(await js(`(async()=>{const f=window.fetch,an=[];
    window.fetch=(u,o)=>{const k=JSON.parse(o.body);an.push(k);const ok=!!k.bauen;return Promise.resolve(new Response(JSON.stringify(ok?{ok:true,prompt:'AUFGABE: X'}:{ok:false}),{status:ok?200:502}))};
    s.wahl.passt_wenn=['Punkt A','Punkt B'];s.wahl.ergaenzung='Noch was';await bauen();window.fetch=f;
    return JSON.stringify(an.map(k=>k.bauen||JSON.parse(k.nachrichten[8].content)))})()`));
  pruefe('Bauen: PASST WENN, Ergänzung, AUFGABE und Klasse gehen an den Server, mit KI und beim zweiten Weg ohne KI',
    gesendet.length === 2 && gesendet.every(b => JSON.stringify(b.passt_wenn) === '["Punkt A","Punkt B"]' && b.ergaenzung === 'Noch was' && b.aufgabe && b.klasse === '6. Klasse AHS'),
    JSON.stringify(gesendet));
}

export async function klicksperre() {
  await js(`(()=>{fertig();addEventListener('click',()=>{window.__inSperre=performance.now()<gesperrtBis},true);return true})()`);
  const p = await mitte('#nochmal');
  let traf = false;
  for (let i = 0; i < 5 && !traf; i++) { // nur ein Klick zählt, der wirklich in der Sperre lag (langsamer Rechner)
    await js(`(()=>{fertig();document.querySelector('#nochmal').scrollIntoView({block:'center'});return true})()`);
    await druck(p);
    traf = await js('window.__inSperre===true');
  }
  pruefe('Klicksperre: ein Doppeltipp gleich nach dem Bildschirmwechsel löst auf dem neuen Bildschirm nichts aus', traf && await js(`!!document.querySelector('#kopieren')`));
  // echter Doppelklick: der erste Klick wechselt auf einen Bildschirm voller Text, der zweite Druck fällt mitten hinein
  const markiert = `String(getSelection()).slice(0,80)`;
  await frei();
  await js(`(()=>{fertig();const k=document.querySelector('#nochmal');k.scrollIntoView({block:'center'});gesperrtBis=0;
    k.addEventListener('click',e=>{e.stopImmediatePropagation();zeige('<h2>Neu</h2><p>'+'Wort '.repeat(3000)+'</p>')},true);return true})()`);
  const d = await mitte('#nochmal');
  for (const clickCount of [1, 2]) for (const type of ['mousePressed', 'mouseReleased']) await s('Input.dispatchMouseEvent', { type, x: d.x, y: d.y, button: 'left', clickCount });
  pruefe('Klicksperre: der zweite Druck eines Doppelklicks markiert auf dem neuen Bildschirm kein Wort', await js(`document.querySelector('#inhalt, main').textContent.includes('Wort Wort')&&${markiert}===''`), await js(markiert));
  await js(`(()=>{getSelection().selectAllChildren(document.body);fertig();return true})()`);
  pruefe('Bildschirmwechsel: eine Markierung bleibt nicht am neuen Text hängen', await js(`${markiert}===''`), await js(markiert));
  await frei();
  await maus('#nochmal');
  pruefe('… danach reagiert derselbe Knopf', await warte(`!!document.querySelector('[data-idee]')`, 2000));
}

export async function wartegrenze() {
  const r = JSON.parse(await js(`(async()=>{const f=window.fetch,uhr=window.setTimeout,fristen=[];
    window.fetch=(u,{signal})=>new Promise((_,weg)=>{const ab=()=>weg(new DOMException('','AbortError'));signal.aborted?ab():signal.addEventListener('abort',ab)});
    const lang=await api({},null,150), stopp=new AbortController(), p=api({},stopp.signal,5000);stopp.abort();const weg=await p;
    window.setTimeout=(g,ms)=>{fristen.push(ms);return uhr(g,20)};await api({});window.setTimeout=uhr;window.fetch=f;
    return JSON.stringify({lang,weg,frist:fristen[0]===KI_WARTEN_MS&&KI_WARTEN_MS>0})})()`));
  pruefe('Wartegrenze: ohne Antwort endet die Anfrage als „zu lange“, ein Abbruch von außen nicht; ohne Angabe gilt KI_WARTEN_MS',
    r.lang.zeit === true && r.lang.status === 0 && r.weg.zeit === false && r.frist, JSON.stringify(r));
}

export async function ton() {
  await zurAufgabe();
  const toene = `(window.__toene||0)`;
  await js(`(()=>{const c=BaseAudioContext.prototype.createOscillator;BaseAudioContext.prototype.createOscillator=function(){window.__toene=${toene}+1;return c.call(this)};return true})()`);
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  pruefe('Ton: genau einer beim Weitergehen', await warte(`${toene}===1`, 8000), String(await js(toene)));
  await warte(`!document.querySelector('.wartekarte')`, 10000);
  const vorher = await js(toene);
  await klick('[data-zurueck]'); await pause(200);
  pruefe('Ton: keiner bei „zurück“, keiner bei hängender Tonausgabe', await js(`(()=>{const z=${toene}===${vorher};tonAus=true;vorwaerts=true;tropfen();const still=${toene}===${vorher};tonAus=false;return z&&still})()`));
}

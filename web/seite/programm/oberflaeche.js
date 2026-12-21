// ---------- Bausteine der Oberfläche ----------
function ring([n,wo,noch],leer){ // leer: Ring startet bei 0 und füllt sich danach sichtbar (Übergang zur Idee)
  const u=147.65, w=leer?u:u*(1-n/7);
  return `<div class="ring"><div class="r" role="img" aria-label="Baustein ${n} von 7"><svg viewBox="0 0 56 56" aria-hidden="true"><circle class="bahn" cx="28" cy="28" r="23.5"/><circle class="wert" cx="28" cy="28" r="23.5" stroke-dasharray="${u}" stroke-dashoffset="${w}"/></svg><div class="z" aria-hidden="true">${n}/7</div></div>
    <div><div class="wo">${wo}</div><div class="noch">${noch}</div></div></div>`;
}
// Kopf mit Wortmarke; rechts das Abzeichen der gewählten Klasse („HAK · 3.“, bei Poly „Poly“), nur Anzeige
function abzeichen(k){
  const m=/^(\d+)\. Klasse (.+)$/.exec(k||''), sch=m?SCHULEN.find(([,z,f])=>z.length&&f===m[2]):SCHULEN.find(([,z,f])=>!z.length&&f===k);
  return sch?(m?`${sch[0]} · ${m[1]}.`:sch[0]):'';
}
function kopf(){const a=abzeichen(klasse);return `<div class="kopf"><a class="wm" href="./" aria-label="malziPROMPT, zurück zum Start"><span>malzi</span><b>PROMPT</b></a>${a?`<span class="abz">${esc(a)}</span>`:'<span></span>'}</div>`}
const optSelbst=(text='Passt nicht, ich schreib\'s selbst',attr='data-selbst')=>`<button type="button" class="opt selbst" ${attr}><span class="n">${ICON.pencil}</span><span>${esc(text)}</span></button>`;
const feldHTML=ph=>`<label class="versteckt" for="grossfeld">Deine Antwort</label><textarea class="grossfeld" id="grossfeld" rows="3" maxlength="{{FELD_MAX}}" placeholder="${esc(ph)}"></textarea><button type="button" class="kopier" id="grossweiter" disabled>Weiter ${ICON.arrow}</button>`;
function frageHTML(frage,betont){
  const f=esc(frage), b=esc(betont).trim();
  if(b&&f.includes(b)){const i=f.lastIndexOf(b);return f.slice(0,i)+`<em>${b}</em>`+f.slice(i+b.length)}
  const w=f.split(' ');if(w.length>1){const l=w.pop();return w.join(' ')+` <em>${l}</em>`}return `<em>${f}</em>`;
}
const zeile=(icon,text,klasse='',id='')=>`<div class="ki ${klasse}"${id?` id="${id}"`:''}>${icon} <span>${esc(text)}</span></div>`;
// Ansage für Bildschirmleser (Live-Regionen unter <main>): erst leeren, dann setzen, damit auch derselbe Text wieder gehört wird
let ansageUhr=null;
function ansagen(text,dringend){const z=$(dringend?'#alarm':'#ansage');if(!z)return;clearTimeout(ansageUhr);z.textContent='';
  ansageUhr=setTimeout(()=>{z.textContent=String(text||'').replace(/\s+/g,' ').trim()},60)}
// Nach einem Fehler: „Nochmal versuchen“ unter der Meldung wiederholt genau die Anfrage, die scheiterte (frageKI()); gilt nur für
// den nächsten Bildschirm.
let nochmalLos=null;
const nochmalHTML=()=>nochmalLos?`<button type="button" class="neben nochmal-ki" id="nochmal-ki">${ICON.reset} Nochmal versuchen</button>`:'';
// Klicksperre nach jedem Bildschirmwechsel: Ein Doppeltipp darf auf dem neuen Bildschirm nichts wählen, was dort zufällig an
// derselben Stelle steht. Nur Klicks von Maus, Finger oder Stift (isTrusted, detail > 0): Die Seite selbst und die Tastatur
// (Enter, Leertaste: detail 0) lösen Knöpfe immer aus.
const KLICKSPERRE_MS=400;
// Ein Ton, wenn die nächste Seite kommt („Tropfen“): ein kurzer, runder Gleitton, sonst bleibt die Seite still. Ohne Tondatei, mit der Web Audio API im Browser.
// vorwaerts setzt nur, wer weitergeht (Klasse gewählt, Idee abgeschickt, Antwort gewählt); zurück und Fehlerseiten löschen es.
// Der Ton-Baustein entsteht beim ersten Antippen (Browser lassen Töne nur nach einer Berührung zu).
// Braucht das Gerät dafür länger als TON_MAX_MS (hängende Tonausgabe, die Seite steht so lange), bleibt sie ab da stumm.
const TON_MAX_MS=500;
let klang=null, tonAus=false, vorwaerts=false;
function klangBereit(){try{const AC=window.AudioContext||window.webkitAudioContext;if(!AC||tonAus)return null;
  const ab=performance.now();if(!klang)klang=new AC();if(klang.state==='suspended')klang.resume();
  if(performance.now()-ab>TON_MAX_MS){tonAus=true;klang.close();return null}return klang}catch(_){return null}}
document.addEventListener('pointerdown',klangBereit,{passive:true});
function tropfen(){
  if(!vorwaerts)return;vorwaerts=false;
  const c=klangBereit();if(!c)return;
  try{const t=c.currentTime+.01,o=c.createOscillator(),g=c.createGain(),f=c.createBiquadFilter();
    f.type='lowpass';f.frequency.value=3800;
    o.frequency.setValueAtTime(420,t);o.frequency.exponentialRampToValueAtTime(1150,t+.072);
    g.gain.setValueAtTime(0,t);g.gain.linearRampToValueAtTime(.09,t+.005);g.gain.exponentialRampToValueAtTime(.0001,t+.09);
    o.connect(g);g.connect(f);f.connect(c.destination);o.start(t);o.stop(t+.14)}catch(_){}
}
let gesperrtBis=0, warteteGerade=false;
inhalt.addEventListener('click',e=>{if(e.isTrusted&&e.detail>0&&performance.now()<gesperrtBis&&e.target.closest('button,a')){e.preventDefault();e.stopImmediatePropagation()}},true);
// Der zweite Druck eines Doppelklicks trifft schon den neuen Bildschirm und würde dort den ganzen Text markieren.
inhalt.addEventListener('mousedown',e=>{if(e.detail>1&&performance.now()<gesperrtBis)e.preventDefault()},true);
// Neuer Bildschirm: Fokus auf die Frage, damit Tastatur und Bildschirmleser dort weitermachen. Eine Warnung wird sofort angesagt,
// ein Hinweis mit der Frage, nach einer Wartezeit die neue Frage.
function zeige(html){ueber(false);inhalt.innerHTML=html;getSelection()?.removeAllRanges(); // sonst wäre der neue Text markiert
  window.scrollTo(0,0);gesperrtBis=performance.now()+KLICKSPERRE_MS;
  const nb=$('#nochmal-ki'), los=nochmalLos;nochmalLos=null;
  if(nb&&los) nb.addEventListener('click',()=>{if(!beschaeftigt)los()});
  const w=inhalt.querySelector('.ki.warn'), h=inhalt.querySelector('h2'), hin=$('#hinweis');
  if(w) ansagen(w.textContent+(nb?' Darunter: Nochmal versuchen.':''),true);
  else if(hin) ansagen(hin.textContent+(h?' '+h.textContent:''));
  else if(warteteGerade&&h) ansagen(h.textContent);
  warteteGerade=false;h2fokus()}
function h2fokus(){const h=inhalt.querySelector('h2');if(h){h.tabIndex=-1;h.focus({preventScroll:true})}}

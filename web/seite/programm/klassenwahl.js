// Klassenwahl: Schule antippen zeigt ihre Klassen (eine andere Schule setzt die Klasse zurück), Klasse antippen wählt sofort.
// Ohne Klassen (Poly) wählt schon die Schule. Gespeichert wird „6. Klasse AHS“, daraus rechnet der Server die Schulstufe.
function klassenBildschirm(){
  zeige(`${kopf()}<h2>${frageHTML(KLASSE.frage,KLASSE.betont)}</h2>
    <div class="sticker"><b>Warum?</b> ${esc(KLASSE.warum)}</div>
    <div class="zw" id="zw-schule">SCHULE</div><div class="chips" role="group" aria-labelledby="zw-schule">${SCHULEN.map(([k],i)=>`<button type="button" class="chip" data-schule="${i}" aria-pressed="false">${esc(k)}</button>`).join('')}</div>
    <div id="klassen"></div>`);
  inhalt.querySelectorAll('[data-schule]').forEach(b=>b.addEventListener('click',()=>schuleWaehlen(+b.dataset.schule)));
}
function schuleWaehlen(i){
  const [knopf,z,form]=SCHULEN[i];
  inhalt.querySelectorAll('[data-schule]').forEach(b=>{const an=+b.dataset.schule===i;b.classList.toggle('an',an);b.setAttribute('aria-pressed',an)});
  if(wechselt) return;
  if(!z.length) return klasseGewaehlt(form,inhalt.querySelector(`[data-schule="${i}"]`));
  const reihen=z.length>5?[z.slice(0,4),z.slice(4)]:[z];
  $('#klassen').innerHTML=`<div class="auf"><div class="zw" id="zw-klasse">KLASSE</div><div role="group" aria-labelledby="zw-klasse">`+reihen.map(r=>`<div class="zahlen" style="grid-template-columns:repeat(${r.length},1fr)">`
    +r.map(k=>`<button type="button" class="zahl" data-zahl="${k}" aria-label="${k}. Klasse ${esc(knopf)}">${k}.</button>`).join('')+'</div>').join('')+'</div></div>';
  inhalt.querySelectorAll('[data-zahl]').forEach(b=>b.addEventListener('click',()=>{if(wechselt)return;b.classList.add('an','feder');klasseGewaehlt(`${b.dataset.zahl}. Klasse ${form}`,b)}));
}
// Übergang zur Idee: die Klasse federt (280 ms), fliegt als Abzeichen
// in den Kopf, der Rest blendet aus (430 ms), dann steigt die Idee zeilenweise auf und der Ring füllt sich auf 1/7.
// Hält den Ablauf höchstens 0,71 s auf; ohne Bewegung (prefers-reduced-motion) sofort.
let wechselt=false;
function klasseGewaehlt(wert,knopf){
  if(wechselt) return;
  klasse=wert;vorwaerts=true;if(sitzung)speicher.schreiben('pb_klasse',wert,sitzung);
  const still=!knopf||!window.matchMedia||window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if(still) return ideeBildschirm();
  wechselt=true;
  setTimeout(()=>{
    const r=knopf.getBoundingClientRect(), f=document.createElement('div');
    f.className='flieg';f.textContent=abzeichen(wert);f.setAttribute('aria-hidden','true');
    Object.assign(f.style,{left:r.left+'px',top:r.top+'px',width:r.width+'px',height:r.height+'px',fontSize:'15px'});
    document.body.appendChild(f);
    // Ziel: dort, wo das Abzeichen im Kopf stehen wird (unsichtbar vorgemessen)
    const platz=inhalt.querySelector('.kopf>span:last-child');
    platz.className='abz';platz.textContent=abzeichen(wert);platz.style.visibility='hidden';
    const a=platz.getBoundingClientRect();
    inhalt.classList.add('raus-b');
    requestAnimationFrame(()=>requestAnimationFrame(()=>Object.assign(f.style,{left:a.left+'px',top:a.top+'px',width:a.width+'px',height:a.height+'px',fontSize:'12.5px',borderRadius:'10px',background:'#15262d',color:'#eef3f4'})));
    setTimeout(()=>{
      inhalt.classList.remove('raus-b');ideeBildschirm('',true);f.remove();wechselt=false;
    },430);
  },280);
}

// Umfang (Entscheidung eckdaten-und-form): ohne Eckdatum zur Antwort eine eigene Einzelwahl über den FORM-Vorschlägen, wie eine Reihe der Eckdaten-Seite;
// nochmal antippen hebt auf, „Weiß ich noch nicht“ lässt ihn offen. Gilt sofort (s.wahl.umfang), text4() schickt ihn mit.
// Stand auf der Eckdaten-Seite eine Frage zur Größe der Antwort, entfällt er, auch wenn die KI ihn liefert (Entscheidung fragen, umfangEntfaellt())
function umfangWerte(sch){
  const um=sch.id==='form'&&!umfangEntfaellt()&&s.k3&&s.k3.umfang&&String(s.k3.umfang.frage||'').trim()?(s.k3.umfang.vorschlaege||[]).slice(0,3):[];
  return um.length?[...um,{knopf:WEISS_NICHT,satz:''}]:[];
}
// Mehrfachauswahl: Hinweis unter der Frage, eckige Kästchen statt Kreise; steht die
// Umfang-Reihe (Einzelwahl) dazwischen, kommt der Hinweis direkt über die Kästchen, für die er gilt
function reihenHTML(sch,f,v,umv){
  let h='';
  const mehrH=sch.mehr?`<div class="mehr-hinweis" id="mehr-hinweis">${ICON.mehr}<span>Mehrere möglich</span></div>`:'';
  // Ausgabe (Entscheidung eckdaten-und-form): Einzelwahl auf der FORM-Seite, Text im Chat vorgewählt; den Satz dazu setzt der Server (ausgabe_einsetzen())
  const ausH=sch.id==='form'?`<div class="zw" id="zw-ausgabe">${esc(AUSGABE_FRAGE)}</div><div class="reihe umfang" role="group" aria-labelledby="zw-ausgabe">`
    +AUSGABE.map(([k,t])=>{const an=(s.wahl.ausgabe||'text')===k;return `<button type="button" class="chip${an?' an':''}" data-a="${k}" aria-pressed="${an}">${esc(t)}</button>`}).join('')+'</div>':'';
  const zwischen=umv.length||ausH;
  if(!zwischen) h+=mehrH;
  if(f.warum) h+=`<div class="sticker"><b>Warum?</b> ${esc(f.warum)}</div>`;
  // Inhalte-Knöpfe aus dem Lehrplan der Klasse (Entscheidung klassenwahl-und-lehrplan): Herkunft klein darüber, Text vom Server (LEHRPLAN_HERKUNFT_FACH in lib/regeln/)
  if(sch.id==='inhalte'&&v.length&&f.herkunft) h+=`<div class="zw lehrplan">${esc(f.herkunft)}</div>`;
  if(umv.length) h+=`<div class="zw" id="zw-umfang">${esc(s.k3.umfang.frage)}</div><div class="reihe umfang" role="group" aria-labelledby="zw-umfang">`
    +umv.map((x,i)=>{const an='umfang' in s.wahl&&s.zeig.umfang===x.knopf;return `<button type="button" class="chip${an?' an':''}" data-u="${i}" aria-pressed="${an}">${esc(x.knopf)}</button>`}).join('')+'</div>';
  h+=ausH;
  if(zwischen) h+=mehrH;
  return h;
}
// Nach „zurück“: die frühere Wahl ist wieder markiert; eigener Text steht im Schreibfeld und bleibt, solange man ihn nicht ändert.
function fruehereWahl(sch,v){
  const alt=s.wahl[sch.id], hatAlt=sch.id in s.wahl, alteSaetze=sch.mehr?(Array.isArray(alt)?alt:[]):[alt];
  const an=v.map(x=>hatAlt&&alteSaetze.includes(x.satz));
  const eigenAlt=!hatAlt?[]:sch.mehr?alteSaetze.filter(x=>!v.some(y=>y.satz===x)):(an.some(x=>x)||(!alt&&sch.id!=='beispiel')?[]:[alt]);
  const eigenText=sch.mehr?eigenAlt.join(' '):(eigenAlt.length?String(s.zeig[sch.id]||alt):'');
  return {alt,an,eigenAlt,eigenText};
}
// „Ich fange bei … bei null an“ nur, wo es etwas zu lernen gibt (Entscheidung fragen), wie anfang_passt() in lib/regeln/. Der Knopf ist nur
// ausgeblendet: Nummern, Verlauf und jede Anfrage bleiben gleich; war er schon gewählt, bleibt er sichtbar.
const OHNE_STOFF=new RegExp({{MUSTER_OHNE_STOFF}},'iu'), LERNSTOFF=new RegExp({{MUSTER_LERNSTOFF}},'iu');
function anfangPasst(idee,aufgabe){const t=idee+' '+aufgabe;return !OHNE_STOFF.test(t)||LERNSTOFF.test(t)}
function versteckt(sch,i,an){return sch.id==='haengt'&&!an&&(i==={{VORSCHLAEGE_ANZAHL}}&&!anfangPasst(s.idee||'',s.wahl.aufgabe||'')||abgewaehlt().includes(i))}
// Knöpfe zur Lage, die einen nicht gewählten Inhalt nennen (Entscheidung fragen), wie abgewaehlte_sachen() in lib/regeln/
const sachWoerter=t=>[...new Set((String(t).toLowerCase().match(/\p{L}{3,}/gu)||[]).map(w=>w.replace(/(?<=\p{L}{4})(?:en|er|es|e|n|s)$/u,'')))];
function abgewaehlteSachen(knoepfe,inhalte,gewaehlt,thema=''){
  const da=[thema,...gewaehlt].flatMap(sachWoerter), offen=gewaehlt.length?inhalte.filter(x=>!gewaehlt.includes(x)):[];
  const aus=knoepfe.map((k,i)=>{const kw=sachWoerter(k);return offen.some(x=>{const neu=sachWoerter(x).filter(w=>!da.includes(w));return neu.length&&neu.every(w=>kw.includes(w))})?i:-1}).filter(i=>i>=0);
  return aus.length<knoepfe.length?aus:[]}
function abgewaehlt(){const kn=id=>(frageVon(SCHRITTE[IDX[id]]).vorschlaege||[]).map(x=>x.knopf);
  return abgewaehlteSachen(kn('haengt'),kn('inhalte'),s.wahl.inhalte||[],(s.idee||'')+' '+(s.wahl.aufgabe||''))}
// Antippen markiert nur (aria-pressed); bei Einzelauswahl ersetzt ein neues Antippen die Markierung. Weiter erst mit Wahl, außer leerGeht.
function vorschlaegeHTML(sch,f,v,an){
  return `<div role="group" aria-label="Vorschläge"${sch.mehr?' aria-describedby="mehr-hinweis"':''}>`+v.map((x,i)=>{if(versteckt(sch,i,an[i]))return '';const top=i===0&&!sch.mehr&&!sch.keinTop&&f.empfohlen;
    return `<button type="button" class="opt ${top?'top':''} ${an[i]?'an':''}" data-i="${i}" aria-pressed="${an[i]}"><span class="n${sch.mehr?' q':''}">${an[i]?ICON.check:''}</span><span>${top?'<span class="tag">EMPFOHLEN</span>':''}${esc(x.knopf)}</span></button>`}).join('')
    +optSelbst(f.selbst)+'</div>';
}
// Umfang und Ausgabe gelten sofort beim Antippen
function bindeReihen(umv){
  inhalt.querySelectorAll('.chip[data-u]').forEach(b=>b.addEventListener('click',()=>{const an=b.getAttribute('aria-pressed')!=='true';
    inhalt.querySelectorAll('.chip[data-u]').forEach(x=>{x.classList.remove('an');x.setAttribute('aria-pressed','false')});
    if(an){b.classList.add('an');b.setAttribute('aria-pressed','true');const x=umv[+b.dataset.u];s.wahl.umfang=x.satz;s.zeig.umfang=x.knopf}
    else{delete s.wahl.umfang;delete s.zeig.umfang}
    merken()}));
  inhalt.querySelectorAll('.chip[data-a]').forEach(b=>b.addEventListener('click',()=>{
    inhalt.querySelectorAll('.chip[data-a]').forEach(x=>{const an=x===b;x.classList.toggle('an',an);x.setAttribute('aria-pressed',String(an))});
    s.wahl.ausgabe=b.dataset.a;merken()}));
}
// Zeile unter dem Schreibfeld für den angetippten Knopf k, ohne Knopf weg (Entscheidung nichts-geht-verloren)
function knopfZeile(fe,k){
  let z=$('#knopfdazu');
  const besch=x=>{const h=$('#hinweis')?'hinweis':'';const w=[h,x].filter(Boolean).join(' ');w?fe.setAttribute('aria-describedby',w):fe.removeAttribute('aria-describedby')};
  if(!k){if(z)z.remove();besch('');return}
  if(!z){z=document.createElement('p');z.id='knopfdazu';z.className='knopfdazu';fe.insertAdjacentElement('afterend',z);besch('knopfdazu')}
  z.innerHTML=`<span class="plus" aria-hidden="true">+</span><span>Kommt zu <b>„${esc(k.knopf)}“</b> dazu. Für etwas anderes tipp den Haken weg.</span>`;
}
function zeigeSchritt(){
  tropfen();
  // „zurück“ oder ein Fehler vor dem ersten Schritt, wenn die AUFGABE ohne Wahl übernommen ist (Entscheidung fragen): zur Idee, ihr Text steht wieder im Feld
  if(s.schritt===0&&aufgabeFest()){nochmalLos=null;return zurIdee(s.idee||'',s.ideeKnopf,s.fehlerHinweis?s.hinweis:'')}
  const sch=SCHRITTE[s.schritt];
  if(sch.id==='eckdaten') return eckdatenSchritt(sch);
  if(sch.id==='stichwort') return stichwortSchritt(sch);
  if(sch.id==='ergaenzung') return ergaenzungSchritt(sch);
  const f=frageVon(sch), v=(f.vorschlaege||[]).slice(0,hoechstens(sch.id));
  let h=schrittKopf(f);
  const umv=umfangWerte(sch), {alt,an,eigenAlt,eigenText}=fruehereWahl(sch,v);
  h+=reihenHTML(sch,f,v,umv)+vorschlaegeHTML(sch,f,v,an);
  h+=`<button type="button" class="kopier" data-weiter ${sch.leerGeht||an.some(x=>x)?'':'disabled'}>Weiter ${ICON.arrow}</button>`;
  zeige(h);vorWarten={s,json:JSON.stringify(s)};
  const gewaehlt=()=>[...inhalt.querySelectorAll('.opt.an')].map(x=>v[+x.dataset.i]);
  let frisch=false; // auf dieser Ansicht angetippt; eine Markierung von früher (zurück) zählt nicht mit Getipptem (Entscheidung nichts-geht-verloren)
  const setze=(b,an)=>{b.setAttribute('aria-pressed',an);b.classList.toggle('an',an);b.querySelector('.n').innerHTML=an?ICON.check:''};
  inhalt.querySelectorAll('.opt[data-i]').forEach(b=>b.addEventListener('click',()=>{
    const an=b.getAttribute('aria-pressed')!=='true';
    if(!sch.mehr&&an) inhalt.querySelectorAll('.opt[data-i]').forEach(x=>{if(x!==b)setze(x,false)});
    setze(b,an);frisch=an&&!sch.mehr;
    if(an&&!sch.mehr&&$('#grossfeld')&&$('#grossfeld').value.trim()){$('#grossfeld').value='';$('#grossfeld').dispatchEvent(new Event('input'))} // Vorschlag statt des eigenen Texts
    if(!sch.leerGeht) inhalt.querySelector('[data-weiter]').disabled=!inhalt.querySelector('.opt.an');
  }));
  bindeReihen(umv);
  const zb=inhalt.querySelector('[data-zurueck]');if(zb)zb.addEventListener('click',zurueck);
  // unveränderter eigener Text von früher: ohne neue Deutung übernehmen (kostet keine Anfrage)
  const behalten=t=>{if(sch.mehr){const g=gewaehlt();return weiter(sch,[...g.map(x=>x.satz),...eigenAlt],[...g.map(x=>x.knopf),...eigenAlt].join(', '),'')}
    weiter(sch,alt,s.zeig[sch.id],'')};
  // Einzelwahl: ein hier angetippter Knopf und Getipptes zählen beide, wie „1, und 3 Übungen“ getippt (Entscheidung nichts-geht-verloren); nicht beim Blatt (Werte sind Kennungen)
  const mitKnopf=t=>{const g=gewaehlt();return frisch&&!sch.mehr&&sch.id!=='beispiel'&&g.length===1&&g[0].satz&&eigenerText(t)?(v.indexOf(g[0])+1)+', '+t:t};
  // Zeile unter dem Schreibfeld: sagt, dass der angetippte Knopf mit dem Getippten zählt (mitKnopf(), Entscheidung nichts-geht-verloren)
  const knopfDazu=()=>{const fe=$('#grossfeld');if(!fe)return;const t=fe.value,k=!(eigenText&&t.trim()===eigenText.trim())&&mitKnopf(t)!==t?gewaehlt()[0]:null;knopfZeile(fe,k)};
  bindeSelbst(t=>eigenText&&t===eigenText.trim()?behalten(t):eigene(sch,f,mitKnopf(t),sch.mehr?gewaehlt():[]),sch.id==='beispiel'?'zum Beispiel: wie die Präsentation von letztem Jahr, pro Folie ein großes Bild':'');
  { // an Knöpfe und Feld dieser Ansicht gebunden, nicht an das bleibende #inhalt (sonst bliebe die Bindung früherer Schritte)
    const feldDazu=()=>{const fe=$('#grossfeld');if(fe&&!fe.dataset.dazu){fe.dataset.dazu='1';fe.addEventListener('input',knopfDazu)}};
    const sb=inhalt.querySelector('[data-selbst]');if(sb)sb.addEventListener('click',()=>{feldDazu();knopfDazu()});
    feldDazu();inhalt.querySelectorAll('.opt[data-i]').forEach(b=>b.addEventListener('click',knopfDazu));
  }
  if(eigenText){ // Schreibfeld offen mit dem eigenen Text; leer gemacht, gilt wieder das normale Weiter
    inhalt.querySelector('[data-selbst]').click();const g=$('#grossfeld'),gw=$('#grossweiter'),w=inhalt.querySelector('[data-weiter]');
    g.value=eigenText;gw.disabled=false;g.blur();h2fokus();w.hidden=true}
  inhalt.querySelector('[data-weiter]').addEventListener('click',()=>{const g=gewaehlt();
    if(sch.mehr) return waehlenMehr(sch,g,'');
    if(g.length) waehlen(sch,g[0]);});
}

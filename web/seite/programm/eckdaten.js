// Eckdaten-Seite (Entscheidung ablauf): Fragen und Werte aus Anfrage 1, vom Server geprüft; je Frage
// eine Reihe Knöpfe, bei zwei Fragen mit der Frage als Zeile darüber, je Reihe einer antippbar (nochmal antippen hebt auf), darunter
// „Anders, ich schreib's selbst“, dann Weiter. Freiwillig, Weiter geht ohne Wahl. Hat keine Reihe die Prüfung bestanden, steht nur
// die Frage mit dem Schreibfeld da (dann ohne „Anders“, weil es nichts anderes gibt). Gespeichert: {werte, saetze, warten, eigen}; die Sätze setzt der Server in FORM. Kostet keine Anfrage.
function eckdatenSchritt(sch){
  const f=fakt('eckdaten'), alt=s.wahl.eckdaten&&typeof s.wahl.eckdaten==='object'&&!Array.isArray(s.wahl.eckdaten)?s.wahl.eckdaten:{saetze:[],eigen:''};
  const altSaetze=Array.isArray(alt.saetze)?alt.saetze:[], eigenAlt=String(alt.eigen||''), fragen=f.fragen||[], zwei=fragen.length>1;
  let h=schrittKopf({frage:f.titel,betont:f.betont});
  if(f.warum) h+=`<div class="sticker"><b>Warum?</b> ${esc(f.warum)}</div>`;
  h+=fragen.map((t,ti)=>(zwei?`<div class="zw" id="zw-eck-${ti}">${esc(t.frage)}</div>`:'')+`<div class="reihe" role="group" aria-label="${esc(t.frage)}"${t.knoepfe.length!==3?` style="grid-template-columns:repeat(${t.knoepfe.length},1fr)"`:''}>`
    +t.knoepfe.map((k,ki)=>{const an=altSaetze.includes(k.satz);
      return `<button type="button" class="chip${k.klein?' sp':''}${an?' an':''}" data-teil="${ti}" data-k="${ki}" aria-pressed="${an}"${k.klein?` aria-label="${esc(k.gross+' '+k.klein)}"`:''}>${k.klein?`<b>${esc(k.gross)}</b><small>${esc(k.klein)}</small>`:esc(k.gross)}</button>`}).join('')+'</div>').join('');
  // neben gezielten Fragen die offene nach weiteren Zahlen als eigene Zeile, Text vom Server (Entscheidung fragen); das Schreibfeld darunter nimmt beides
  if(f.weitere) h+=`<div class="zw" id="eck-weitere">${esc(f.weitere)}</div>`;
  h+=optSelbst(fragen.length?'Anders, ich schreib\'s selbst':'Ich schreib\'s selbst');
  h+=`<button type="button" class="kopier" data-weiter>Weiter ${ICON.arrow}</button>`;
  zeige(h);vorWarten={s,json:JSON.stringify(s)};
  const knopf=b=>fragen[+b.dataset.teil].knoepfe[+b.dataset.k];
  const gewaehlt=()=>[...inhalt.querySelectorAll('.reihe .chip.an')].map(knopf);
  const zeigText=(g,eigen)=>[...g.map(k=>k.klein?k.gross+' '+k.klein:k.gross),...(eigen?[eigen]:[])].join(', ');
  inhalt.querySelectorAll('.reihe .chip').forEach(b=>b.addEventListener('click',()=>{
    const an=b.getAttribute('aria-pressed')!=='true';
    inhalt.querySelectorAll(`.reihe .chip[data-teil="${b.dataset.teil}"]`).forEach(x=>{x.classList.remove('an');x.setAttribute('aria-pressed','false')});
    if(an){b.classList.add('an');b.setAttribute('aria-pressed','true')}
  }));
  inhalt.querySelector('[data-zurueck]').addEventListener('click',zurueck);
  const los=eigen=>{const g=gewaehlt();weiter(sch,{werte:g.map(k=>k.wert),saetze:g.map(k=>k.satz),warten:g.map(k=>k.warten).filter(x=>x),eigen},zeigText(g,eigen),'')};
  // eigener Text: gekürzt; ohne Aussage („egal“, Zeichensalat, „fertig“) zählt er nicht; mehr prüft der Server (eckdaten_saetze())
  bindeSelbst(t=>{t=Array.from(t.trim()).slice(0,ECKDATEN_EIGEN_MAX).join('');los(MUSTER.egal.test(t)||MUSTER.salat.test(t)||MUSTER.fertig.test(t)?'':t)},'zum Beispiel: 7 Minuten, wir sind zu dritt');
  if(eigenAlt){ // nach „zurück“: Schreibfeld offen mit dem eigenen Text; leer gemacht, gilt wieder das normale Weiter
    inhalt.querySelector('[data-selbst]').click();const g=$('#grossfeld'),gw=$('#grossweiter'),w=inhalt.querySelector('[data-weiter]');
    g.value=eigenAlt;gw.disabled=false;g.blur();h2fokus();w.hidden=true}
  inhalt.querySelector('[data-weiter]').addEventListener('click',()=>los(''));
}

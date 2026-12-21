// ---------- Fertig: die KI ordnet alles den Bausteinen zu, der Server prüft ----------
// Zuordnung (Entscheidung sieben-bausteine, letzte KI-Anfrage des Ablaufs). Besteht sie die Prüfung nicht oder dauert sie zu lange,
// setzt der Server den Prompt ohne KI zusammen.
async function bauen(){
  // FORM ist Mehrfachwahl: die gewählten Sätze zusammen, wie bei „1 und 2“ in einem Einzelschritt
  const w=s.wahl, satzweise=x=>Array.isArray(x)?x.map(y=>String(y).trim()).filter(y=>y).map(y=>/[.!?]$/.test(y)?y:y+'.').join(' '):x;
  const l1=fakt('luecke'), mitStichwort=!!(l1&&l1.frage&&'stichwort' in w);
  const b={aufgabe:kappe(w.aufgabe),wozu:kappe(w.wozu||''),form:kappe(satzweise([w.umfang||'',...(Array.isArray(w.form)?w.form:[w.form||''])])),klasse:s.klasse,hintergrund_satz:s.k1.hintergrund_satz||'',
    inhalte:w.inhalte||[],haengt:w.haengt||[],eigener_text:s.k1.eigener_text||'',angabe:w.beispiel==='angabe'?String(s.k1.angabe||'').trim():'',kind:String(s.k1.kind||'').trim(),passt_wenn:w.passt_wenn||[],beispiel:kappe(w.beispiel||''), // angabe: Name der Angabe, nur angetippt (Entscheidung klassenwahl-und-lehrplan)
    ergaenzung:kappe(w.ergaenzung||''), // Abschlussfrage (Entscheidung fragen)
    ausgabe:AUSGABE.some(([k])=>k===w.ausgabe)?w.ausgabe:'', // Ausgabe (Entscheidung eckdaten-und-form), der Server setzt den Satz dazu
    stichwort_frage:mitStichwort?String(l1.frage):'',stichwort:mitStichwort?String(w.stichwort||''):'', // Pflicht-Stichwort (Entscheidung ablauf)
    eckdaten:Array.isArray(w.eckdaten?.werte)?w.eckdaten.werte:[],eckdaten_eigen:String(w.eckdaten?.eigen||''), // Eckdaten-Seite (Entscheidung ablauf)
    eckdaten_fragen:eckFragen(), // welche Fragen dort standen (Entscheidungen ablauf, fragen)
    offen:!entfaellt(SCHRITTE[IDX.inhalte])&&!(w.inhalte||[]).length?['inhalte']:[], // gesehen und leer gelassen; ein entfallener Schritt ist beantwortet (G1)
    inhalte_frage:!entfaellt(SCHRITTE[IDX.inhalte])&&!(w.inhalte||[]).length?String(s.k2?.inhalte?.frage||'').slice(0,200):''}; // die offene Frage im Wortlaut der Seite (Entscheidung eckdaten-und-form; offene_fragen()), nicht mehr in ERST FRAGEN (Entscheidung sieben-bausteine)
  // „zurück“ oder das Logo brechen das Bauen ab: dann bleibt der Stand, wie er war, und keine Antwort zählt mehr (vorbei())
  let antwort=null;const l=anfrageLos('bauen');
  if(s.verlauf&&s.verlauf.length===8){
    ladeAnzeige(s.zeig.ergaenzung||'','Gleich ist dein Prompt fertig.',KI_WARTEN_SCHLUSS_MS);
    const {antwort:a}=await api({nachrichten:[...s.verlauf,{role:'user',content:JSON.stringify(b)}],siegel:s.siegel,klasse:s.klasse,code:code()},l.stopp.signal,KI_WARTEN_SCHLUSS_MS);
    if(a&&a.ok&&a.antwort&&typeof a.antwort.prompt==='string')antwort={ok:true,prompt:a.antwort.prompt};
    if(vorbei(l)) return;
  }
  // ohne Zuordnung (Fehler, Frist, gespeicherter Stand passt nicht mehr): der Server setzt den Prompt ohne KI zusammen
  if(!antwort) antwort=(await api({bauen:b},l.stopp.signal)).antwort;
  if(vorbei(l)) return;
  anfrageAus(l);
  if(!antwort||!antwort.ok){let j=SCHRITTE.length-1;while(j>0&&entfaellt(SCHRITTE[j]))j--;s.schritt=j;
    s.hinweis=antwort?.meldung||'Keine Verbindung. Prüf dein Internet und versuch es nochmal.';s.fehlerHinweis=s.hinweis;nochmalLos=()=>{s.hinweis='';s.schritt=SCHRITTE.length;merken();bauen()};
    merken();return zeigeSchritt()}
  s.prompt=antwort.prompt;merken();fertig();
}
function promptHTML(t){
  return String(t).split(/\n\s*\n/).filter(x=>x&&x.trim()).map(abs=>{const m=abs.trim().match(/^([A-ZÄÖÜ ]{4,20}):\s*([\s\S]*)$/);
    const text=esc(m?m[2]:abs.trim()).replace(/\n/g,'<br>');
    return m?`<p><b>${esc(m[1])}</b>${text}</p>`:`<p>${text}</p>`}).join('');
}
// Die Angabe der Schule für den Hinweis unter dem Prompt, wenn die Person sie in der Frage nach dem Blatt angetippt hat (Entscheidung klassenwahl-und-lehrplan)
function angabeGewaehlt(){return s.wahl.beispiel==='angabe'?String(s.k1&&s.k1.angabe||'').trim()||'die Angabe':''}
function fertig(){
  tropfen();
  const p=s.prompt, eigen=s.k1.eigener_text||'', angabe=angabeGewaehlt();
  zeige(`${kopf()}${ZURUECK()}${ring([7,'Fertig','alle 7 Bausteine drin'])}
    ${s.zeig.ergaenzung?zeile(ICON.check,'Eingebaut: '+s.zeig.ergaenzung):''}
    <h2>Dein Prompt ist <em>fertig.</em></h2>
    <div class="pk lang" tabindex="0" aria-label="Dein fertiger Prompt">${promptHTML(p)}</div>
    <button type="button" class="kopier" id="kopieren">${ICON.copy} Prompt kopieren</button>
    ${s.wahl.beispiel==='anhang'?`<div class="sticker anhaengen"><b>Nicht vergessen:</b> Das Vorbild hängst du selbst an. Öffne deine KI, häng das Blatt oder Foto an, füg den Prompt ein und schick beides zusammen ab.</div>`:''}
    ${eigen||angabe?`<div class="sticker anhaengen"><b>Nicht vergessen:</b> Füg ${esc([eigen,angabe].filter(x=>x).join(' und '))} in deiner KI unter dem Prompt ein und schick alles zusammen ab.</div>`:''}
    <button type="button" class="neben" id="nochmal">${ICON.reset} Neuen Prompt bauen</button>
    <div class="ki leise" style="margin-top:14px">Öffne deine KI, füg den Prompt ein und schick ihn ab.</div>`);
  // „Kopiert“ nur, wenn es geklappt hat; sonst den Text markieren, damit man ihn selbst kopieren kann. Beides wird angesagt.
  $('#kopieren').addEventListener('click',async e=>{const k=e.currentTarget;let ok=false;
    try{await navigator.clipboard.writeText(p);ok=true}catch(_){const ta=document.createElement('textarea');ta.value=p;ta.setAttribute('readonly','');ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();try{ok=document.execCommand('copy')}catch(__){ok=false}ta.remove()}
    if(ok){k.innerHTML=`${ICON.check} Kopiert`;ansagen('Prompt kopiert.');setTimeout(()=>{k.innerHTML=`${ICON.copy} Prompt kopieren`},2200);return}
    const pk=inhalt.querySelector('.pk'), r=document.createRange();r.selectNodeContents(pk);const sel=getSelection();sel.removeAllRanges();sel.addRange(r);
    k.innerHTML=`${ICON.info} Markiert, jetzt selbst kopieren`;ansagen('Kopieren ging nicht. Der Prompt ist markiert, kopier ihn selbst.',true);
    setTimeout(()=>{k.innerHTML=`${ICON.copy} Prompt kopieren`},4000)});
  $('#nochmal').addEventListener('click',()=>zurIdee('',true)); // der nächste Prompt meist von derselben Person: Klasse bleibt, oben sichtbar, „zurück“ ändert sie
  inhalt.querySelector('[data-zurueck]').addEventListener('click',zurFertig);
}

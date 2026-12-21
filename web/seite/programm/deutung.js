// ---------- Deutung durch die KI (Entscheidung ablauf): nur Nummern, Kennungen und Wörter der Eingabe, vom Server geprüft ----------
// Gibt die Deutung zurück oder null (Fehler, mehr als DEUTEN_MS, keine Deutung): dann gilt die Musterlogik. 'abbruch': abgebrochen.
async function deuten(sch,f,t){
  if(beschaeftigt) return null;
  const l=anfrageLos('deuten'); l.text=t; l.an=angetippt(); ladeAnzeige(t); // was angetippt war, kommt bei „zurück“ wieder
  if(sitzung)speicher.schreiben('pb_deuten',{schritt:s.schritt,text:t,an:l.an},sitzung); // und nach dem Neuladen
  const kurz=(x,n)=>Array.from(String(x??'')).slice(0,n).join('');
  const gewaehlt={};
  SCHRITTE.slice(0,s.schritt).forEach(x=>{if(x.id in s.wahl&&!x.fakt) gewaehlt[x.id]=kurz(s.zeig[x.id],200)}); // Stichwort und Eckdaten deutet niemand
  const {antwort:a}=await api({deuten:{schritt:sch.id,frage:kurz(f.frage,{{DEUTEN_TEXT_MAX}}),vorschlaege:f.vorschlaege.slice(0,hoechstens(sch.id)).map(x=>({knopf:kurz(x.knopf,{{DEUTEN_TEXT_MAX}}),satz:kurz(x.satz,{{DEUTEN_TEXT_MAX}})})),
    gewaehlt,eingabe:kurz(t,{{FELD_MAX}})},code:code()},l.stopp.signal,DEUTEN_MS);
  const d=a&&a.ok&&a.deutung&&typeof a.deutung==='object'&&Array.isArray(a.deutung.wahl)&&Array.isArray(a.deutung.zurueck)?a.deutung:null;
  if(vorbei(l)) return 'abbruch';
  anfrageAus(l);if(sitzung)speicher.weg('pb_deuten',sitzung);
  return d;
}
// Was im Schritt angetippt ist (Vorschläge, Umfang, Ausgabe), als Wähler für textWieder()
function angetippt(){return ['.opt[data-i]','.chip[data-u]','.chip[data-a]'].flatMap(q=>{const n=q.slice(-2,-1);
  return [...inhalt.querySelectorAll(q+'[aria-pressed="true"]')].map(x=>q.replace(']',`="${x.dataset[n]}"]`))})}
const PFLICHT=['aufgabe','wozu','form']; // ohne sie hätte der Prompt eine Lücke: zurückgenommen heißt neu wählen
// Was die Deutung für diesen Schritt bedeutet: {wert, zeig} oder null. Ein Zusatz bleibt im Baustein seines Schritts;
// in welchen Baustein er gehört, entscheidet beim Bauen die Zuordnung (Entscheidung sieben-bausteine).
function deutungTeil(sch,f,d,schon){
  const v=d.wahl.map(n=>f.vorschlaege[n-1]).filter(x=>x);let z=typeof d.zusatz==='string'?d.zusatz:'';
  const punkt=x=>/[.!?]$/.test(x)?x:x+'.', gross=x=>x.charAt(0).toUpperCase()+x.slice(1);
  if(sch.id==='beispiel'){if(z) return {wert:z,zeig:z};return v.length?{wert:v[0].satz,zeig:v[0].knopf}:null}
  if(!v.length&&!z) return null;
  if(sch.mehr){const liste=[...schon,...v.filter(x=>!schon.includes(x))], saetze=liste.map(x=>x.satz), kn=liste.map(x=>x.knopf);
    if(z){saetze.push(z);kn.push(z)} return {wert:saetze,zeig:kn.join(', ')}}
  if(v.length===1&&!z) return {wert:v[0].satz,zeig:v[0].knopf};
  if(!v.length) return {wert:z,zeig:z};
  return {wert:[...v.map(x=>x.satz),...(z?[gross(z)]:[])].map(punkt).join(' '),zeig:[...v.map(x=>x.knopf),...(z?[z]:[])].join(', ')};
}
// Wendet die Deutung an. false: nichts Brauchbares, die Musterlogik übernimmt.
function deutungAnwenden(sch,f,d,schon){
  // Unsicher ohne Gegenstand („weiß noch nicht“, deutung_unsicher() in lib/regeln/): wie „egal“, nie dieselbe Frage nochmal (Entscheidung fragen)
  if(d.offen&&!d.wahl.length&&!d.zusatz&&!d.zurueck.length){standard(sch,f,eigenEgal(sch));return true}
  if(d.frage){ // Gegenfrage an das Werkzeug: beim Schritt bleiben, Baustein erklären
    s.hinweis=SATZ.gegenfrage.replace('{baustein}',sch.ring[1]).replace('{erklaerung}',ERKLAERUNG[sch.id]||'');merken();zeigeSchritt();return true;
  }
  const teil=deutungTeil(sch,f,d,schon);
  const idx=s.schritt, raus=[]; let zu=null, aufgabeWeg=false;
  for(const id of d.zurueck){
    const i=SCHRITTE.findIndex(x=>x.id===id);
    if(i<0||i>=idx||!(id in s.wahl)) continue;
    raus.push(String(s.zeig[id]||SCHRITTE[i].ring[1]).replace(/[.!?]+$/,''));
    if(PFLICHT.includes(id)){
      delete s.wahl[id]; zu=zu===null?i:Math.min(zu,i);
      // An der AUFGABE hängen Anfrage 2 bis 4 und jede Wahl daraus: alles weg wie bei einer anderen AUFGABE nach „zurück“ (weiter())
      if(id==='aufgabe'){aufgabeNeu(true,true);aufgabeWeg=true}
    } else rausnehmen(id);
  }
  if(!teil&&!raus.length) return false;
  const hinweis=raus.length?SATZ.raus.replace('{teile}',raus.join(', ')):'';
  if(zu===0&&aufgabeFest()){zurIdee(s.idee||'',s.ideeKnopf);return true} // übernommene AUFGABE zurückgenommen (Entscheidung fragen): neue Idee
  if(zu!==null){ // Pflichtteil zurückgenommen: dorthin, danach weiter, wo die Person war
    // ohne AUFGABE kommen alle Schritte danach wieder (ihre Fragen hängen an ihr); sonst dorthin zurück, wo die Person war
    const bleibt=teil&&!(aufgabeWeg&&SCHRITTE[idx].quelle>=2);
    if(bleibt){s.wahl[sch.id]=teil.wert;s.zeig[sch.id]=teil.zeig}
    s.rueck=aufgabeWeg?0:Math.max(s.rueck||0,teil?idx+1:idx);s.schritt=zu;s.hinweis=hinweis;merken();naechster();return true;
  }
  if(teil){weiter(sch,teil.wert,teil.zeig,hinweis);return true}
  s.hinweis=hinweis;merken();zeigeSchritt();return true;
}

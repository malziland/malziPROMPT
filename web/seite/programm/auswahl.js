// Zurückgenommen: der Teil fällt aus dem Prompt; ERST FRAGEN bleibt der fixe Satz (Entscheidung sieben-bausteine)
function rausnehmen(id){
  const leer={inhalte:[[],'Die KI fragt zuerst, was drankommt'],haengt:[[],''],passt_wenn:[[],''],beispiel:['',''],ergaenzung:['','']}[id];
  if(!leer) return;
  s.wahl[id]=leer[0];s.zeig[id]=leer[1];
}
// Ohne Wahl: was die Seite anzeigt (Inhalte: der Server setzt keinen Satz zum Stoff, ERST FRAGEN bleibt fix, Entscheidung sieben-bausteine; die Frage zur Person (haengt): nichts,
// der HINTERGRUND hat dann nur die übrigen Angaben)
const LEER={inhalte:'Die KI fragt zuerst, was drankommt',haengt:''};
function standard(sch,f,hinweis){
  if(sch.id==='eckdaten') return weiter(sch,{werte:[],saetze:[],warten:[],eigen:''},'',hinweis);
  if(sch.id==='stichwort') return weiter(sch,'',WEISS_NICHT,hinweis);
  if(sch.id in LEER) return weiter(sch,[],LEER[sch.id],hinweis);
  if(sch.id==='ergaenzung') return weiter(sch,'','',hinweis); // Abschlussfrage hat keine Vorschläge: im Schnellmodus leer (Entscheidung fragen)
  if(sch.id==='passt_wenn') return weiter(sch,f.vorschlaege.slice(0,2).map(x=>x.satz),f.vorschlaege.slice(0,2).map(x=>x.knopf).join(', '),hinweis);
  return weiter(sch,f.vorschlaege[0].satz,f.vorschlaege[0].knopf,hinweis);
}
function waehlen(sch,x){weiter(sch,x.satz,x.knopf,'')}
function waehlenMehr(sch,liste,eigen){
  const saetze=liste.map(x=>x.satz), knoepfe=liste.map(x=>x.knopf);
  if(eigen){saetze.push(eigen);knoepfe.push(eigen)}
  weiter(sch,saetze,knoepfe.length?knoepfe.join(', '):(LEER[sch.id]??''),'');
}
// s.rueck: nach einer Rücknahme dorthin zurück, wo die Person war.
function weiter(sch,wert,zeigText,hinweis){
  const neu=x=>x in s.wahl&&s.wahl[x]!==wert&&(s.k2||k2Lauf||s.verlauf.length>2);
  if(sch.id==='aufgabe'&&neu('aufgabe')) aufgabeNeu(true,true); // nach „zurück“ eine andere AUFGABE
  if(sch.id==='stichwort'&&neu('stichwort')&&!eigeneAufgabe()) aufgabeNeu(true); // nach „zurück“ ein anderes Stichwort (eigene AUFGABE: Anfrage 2 kennt es nicht)
  if(sch.id==='aufgabe'){const i=(s.k1.aufgabe.vorschlaege||[]).findIndex(x=>x.satz===wert);s.aufgabeNr=i} // eigener Text: kein Stichwort, keine Eckdaten
  s.wahl[sch.id]=wert; s.zeig[sch.id]=zeigText;
  s.hinweis=hinweis||''; s.schritt++; vorwaerts=true;
  if(s.rueck){s.schritt=Math.max(s.schritt,s.rueck);s.rueck=0}
  merken();
  naechster();
}

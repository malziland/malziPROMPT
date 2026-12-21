// ---------- Los: nach dem Neuladen geht es dort weiter, wo man war ----------
// Ohne gespeicherten Stand, aber mit gewählter Klasse: zurück zur Idee; ohne Klasse: Klassenwahl.
// Ein gespeicherter Stand, der sich nicht zeigen lässt (kaputt oder von einer älteren Fassung), führt nie zu einer leeren Seite:
// Er wird verworfen, die Klasse bleibt, weiter bei der Idee mit einem Hinweis.
(()=>{const g=sitzung?speicher.lesen('pb_stand8',sitzung):null, k=sitzung?speicher.lesen('pb_klasse',sitzung):null;
  const gueltig=x=>typeof x==='string'&&SCHULEN.some(([,z,f])=>z.length?z.some(n=>x===n+'. Klasse '+f):x===f); // nur angebotene Klassen
  const kaputt=()=>{abbrechen();s=null;klasse=gueltig(g.klasse)?g.klasse:'';zurIdee('',true,SATZ_NEU)};
  if(g&&g.k1&&gueltig(g.klasse)&&Number.isInteger(g.schritt)&&g.wahl&&Array.isArray(g.siegel)){
    // eine Fehlermeldung von vor dem Neuladen ohne ihr „Nochmal versuchen“ ist sinnlos: Weiter fragt ohnehin neu
    if(g.fehlerHinweis&&g.hinweis===g.fehlerHinweis)g.hinweis='';delete g.fehlerHinweis;
    const dt=speicher.lesen('pb_deuten',sitzung);speicher.weg('pb_deuten',sitzung); // eine Deutung lief beim Neuladen: ihr Text kommt wieder
    s=g;klasse=g.klasse;try{if(s.prompt)fertig();else naechster().then(()=>{try{if(dt&&typeof dt.text==='string'&&dt.schritt===s.schritt&&!beschaeftigt)textWieder(dt.text,Array.isArray(dt.an)?dt.an.filter(q=>typeof q==='string'&&/^\.(?:opt\[data-i|chip\[data-[ua])="\w+"\]$/.test(q)):[])}catch(_){}}).catch(kaputt)}catch(_){kaputt()}}
  else if(gueltig(k)){klasse=k;const t=sitzung?speicher.lesen('pb_idee',sitzung):null;if(typeof t==='string'&&t.trim())zurIdee(t,false);else ideeBildschirm()}
  else start();
  if(location.hash==='#ueber') ueber(true);})();

// ---------- Zustand: nur im Browser dieses Tabs, nichts auf dem Server ----------
let s=null;          // {schritt, klasse, k1, aufgabeNr, k2, k2teile, k2LageText, k3, k3Text, k4, k4Text, wahl, zeig, verlauf, siegel, schnell, hinweis}
let klasse='';       // gewählte Klasse vor der Idee („6. Klasse AHS“), geht mit jeder KI-Anfrage mit
let beschaeftigt=false;
// Sichtbar wartende KI-Anfrage: {stopp, art}. „zurück“ und das Logo brechen sie ab (abbrechen()); jede Anfrage prüft nach jedem
// await mit vorbei(), ob sie noch gilt, und verwirft sonst die Antwort, ohne den Stand anzurühren. art 'bauen': der fertige Prompt.
let lauf=null;
function anfrageLos(art){lauf={stopp:new AbortController(),art:art||''};beschaeftigt=true;return lauf}
const vorbei=l=>lauf!==l;
function anfrageAus(l){if(lauf!==l)return;lauf=null;beschaeftigt=false;clearTimeout(warteUhr)}
function abbrechen(){const l=lauf;if(!l)return null;lauf=null;beschaeftigt=false;clearTimeout(warteUhr);try{l.stopp.abort()}catch(_){}return l}
// Stand, wie ihn der zuletzt gezeigte Schritt hatte (zeigeSchritt()). Ein Abbruch setzt s darauf zurück: die Antwort, auf die
// gewartet wurde, gilt nicht. Inzwischen eingetroffene Teile von Anfrage 2 zur selben AUFGABE (gleiche k2Nr) bleiben (Entscheidung ablauf):
// beide die Fragen, „lage“ dazu Hinweis, Verlauf und Siegel, auch wenn sie zu geänderten Eckdaten neu kam.
let vorWarten=null;
function standZurueck(){
  if(!s||!vorWarten||vorWarten.s!==s) return;
  const alt=JSON.parse(vorWarten.json), da=(x,t)=>!!x.k2&&(!x.k2teile||!!x.k2teile[t]), k2={};
  // Anfrage 2 gilt nur, solange der Stand noch AUFGABE und (bei einem Vorschlag) Stichwort trägt, zu denen sie gefragt wurde.
  // Geht „zurück“ während des Wartens vor diese Wahl, fällt sie weg, auch wenn sie noch läuft: Die nächste Wahl fragt neu.
  const fuer=!!alt.wahl&&'aufgabe' in alt.wahl&&(alt.aufgabeNr<0||'stichwort' in alt.wahl);
  if(!fuer&&(s.k2||k2Lauf)){k2Weg();alt.k2=null;alt.k2teile={};alt.k2Nr=Math.max(alt.k2Nr||0,s.k2Nr||0)+1}
  else if(s.k2&&(s.k2Nr||0)===(alt.k2Nr||0)){
    k2.k2=s.k2;k2.k2teile=s.k2teile;
    if(da(s,'lage')&&(!da(alt,'lage')||(s.k2LageText||'')!==(alt.k2LageText||''))){k2.hinweis2=s.hinweis2;k2.k2LageText=s.k2LageText;k2.verlauf=s.verlauf;k2.siegel=s.siegel}
  }
  Object.keys(s).forEach(k=>delete s[k]);Object.assign(s,alt,k2); // dasselbe Objekt: vorab2() erkennt seinen Stand wieder
}
// Steuerzeichen (außer Tabulator und Zeilenwechsel) sind nie Inhalt, der Server nimmt keine an (STEUERZEICHEN in lib/regeln/):
// raus, sobald sie getippt oder eingefügt werden, vor jedem anderen Zuhörer
document.addEventListener('input',e=>{const f=e.target;if(f&&f.tagName==='TEXTAREA'){const v=f.value.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g,'');if(v!==f.value)f.value=v}},true);
const speicher={
  lesen(k,ort){try{return JSON.parse(ort.getItem(k))}catch(_){return null}},
  schreiben(k,v,ort){try{ort.setItem(k,JSON.stringify(v))}catch(_){}},
  weg(k,ort){try{ort.removeItem(k)}catch(_){}}
};
const sitzung=(()=>{try{return window.sessionStorage}catch(_){return null}})();
const dauer=(()=>{try{return window.localStorage}catch(_){return null}})();
function merken(){if(sitzung&&s)speicher.schreiben('pb_stand8',s,sitzung)}
function vergessen(){if(sitzung){['pb_stand8','pb_stand7','pb_stand6','pb_stand5','pb_stand4','pb_stand3','pb_stand2','pb_stand','pb_klasse','pb_idee','pb_deuten'].forEach(k=>speicher.weg(k,sitzung))}}
function code(){return dauer?(speicher.lesen('pb_code',dauer)||''):''}

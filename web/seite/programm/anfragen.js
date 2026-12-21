// Zweite KI-Anfrage im Hintergrund, in zwei Teilen (Entscheidungen ablauf, fragen): „inhalte“ startet nach dem Stichwort und deckt sich mit der
// Eckdaten-Seite; „lage“ (Hilfe-Frage, WOZU) startet nach den Eckdaten, damit sie nichts fragt, was dort schon steht („Test in 2 Wochen“).
// Gibt {antwort, inhalt, siegel} zurück oder null; geht etwas schief, fragt die Seite später normal nach.
const TEIL2={inhalte:'inhalte',haengt:'lage',wozu:'lage'};
// Sie wird nur abgebrochen, wenn ihre Antwort nicht mehr gebraucht wird (k2Weg(): neuer Start, Idee, neue AUFGABE oder neues
// Stichwort), nicht von „zurück“. Beide Teile hängen an einem gemeinsamen Abbruch (k2Stopp).
let k2Lauf=null, k2Stopp=null;     // k2Lauf: {inhalte: Promise, lage: Promise, lageText} der laufenden Teile
function k2Weg(){if(k2Stopp)try{k2Stopp.abort()}catch(_){}k2Stopp=null;k2Lauf=null}
// Mit derselben Wartegrenze wie jede KI-Anfrage: Hängt ein Teil, fragt die Seite ihn danach sichtbar nach (hole2()).
async function hinten(nachrichten,siegel,teil,stopp){
  const {antwort:a}=await api({nachrichten,siegel,teil,...mitFakten(teil),klasse:s.klasse,code:code()},stopp.signal);
  return a&&a.ok?{antwort:a.antwort,inhalt:a.inhalt,siegel:a.siegel}:null;
}
// Eigene AUFGABE: der Teil „inhalte“ bringt Lücke und Eckdaten dazu (Entscheidung ablauf)
function mitFakten(teil){return teil==='inhalte'&&eigeneAufgabe()?{fakten:true}:{}}
// Anfrage 2 kennt AUFGABE und Stichwort (keine Frage zweimal, Entscheidung ablauf), der Teil „lage“ auch die Eckdaten (Entscheidung fragen). Bei eigener
// AUFGABE läuft „inhalte“ vor dem Stichwort und kennt es nicht.
function text2(teil){const l=(s.aufgabeNr>=0||teil==='lage')&&!entfaellt(SCHRITTE[IDX.stichwort])&&fakt('luecke');
  return 'Gewählt:\nAUFGABE: '+s.wahl.aufgabe+(l?'\nSTICHWORT (Antwort auf „'+l.frage+'“): '+(s.wahl.stichwort||'noch offen, die Person weiß es noch nicht'):'')
    +(teil==='lage'?'\n'+ANFRAGE3_ECKDATEN+' '+(eckSaetze().join(' ')||'keine Angabe'):'')}
// Was auf der Eckdaten-Seite angetippt und getippt ist, als Sätze
function eckSaetze(){const e=s.wahl.eckdaten&&typeof s.wahl.eckdaten==='object'?s.wahl.eckdaten:{};return [...(Array.isArray(e.saetze)?e.saetze:[]),...(e.eigen?[e.eigen]:[])]}
function frage2(teil){return [...s.verlauf.slice(0,2),{role:'user',content:Array.from(text2(teil)).slice(0,NACHRICHT_MAX).join('')}]}
// Anfrage 3 kennt alle Antworten seit dem Stichwort (Entscheidung ablauf); die Eckdaten-Zeile beginnt mit ANFRAGE3_ECKDATEN
function text3(){const w=s.wahl, e=w.eckdaten&&typeof w.eckdaten==='object'?w.eckdaten:{}, liste=x=>Array.isArray(x)&&x.length?x.join(' '):'keine Angabe';
  const eck=eckSaetze();
  // offen gelassene Eckdaten-Fragen (Entscheidung eckdaten-und-form): ohne Knopf ihrer Art; ein getippter Text beantwortet die ganze Seite (offene_fragen())
  const offen=e.eigen?[]:eckFragen().filter(q=>!(Array.isArray(e.werte)?e.werte:[]).some(v=>v&&v.art===q.art)).map(q=>q.frage);
  const l=eigeneAufgabe()&&fakt('luecke'); // eigene AUFGABE: Anfrage 2 lief vor dem Stichwort, darum steht es hier
  return ['Gewählt:',...(l&&l.frage?['STICHWORT (Antwort auf „'+l.frage+'“): '+(w.stichwort||'noch offen, die Person weiß es noch nicht')]:[]),ANFRAGE3_ECKDATEN+' '+(eck.length?eck.join(' '):'keine Angabe'),
    ...(offen.length?[ANFRAGE3_OFFEN+' '+offen.join(' | ')]:[]),'INHALTE: '+(Array.isArray(w.inhalte)&&w.inhalte.length?w.inhalte.join(', '):'keine Angabe'),
    ANFRAGE3_HILFE+' '+liste(w.haengt),'WOZU: '+(w.wozu||'keine Angabe')].join('\n')}
// Ist ein Teil da? Ein gespeicherter Stand von früher (k2 ohne k2teile) hat beide.
function hat2(t){return !!s.k2&&(!s.k2teile||!!s.k2teile[t])}
// Ein Teil ist da: Fragen dazu; der Teil „lage“ steht im Verlauf für Anfrage 3 und den Schluss (das Siegel deckt ihn) und bringt den Hinweis.
function nimm2(t,antwort,verlauf,siegel){
  s.k2={...(s.k2||{}),...antwort};s.k2teile={...(s.k2teile||{}),[t]:true};
  if(t==='lage'){s.k2LageText=text2('lage');s.verlauf=verlauf;s.siegel=siegel;if(antwort.hinweis)s.hinweis2=antwort.hinweis}
  merken();
}
// Startet jeden Teil, sobald seine Eingaben feststehen, höchstens einmal je Text: „inhalte“ nach dem Stichwort (bei eigener AUFGABE
// gleich nach ihr), „lage“ nach den Eckdaten. Ändern sich die Eckdaten nach „zurück“, kommt „lage“ neu, außer die Person hat ihre Fragen
// beantwortet (lageBeantwortet()); dann bleibt ihre Antwort.
// Beantwortet ist nur ein gezeigter Schritt: Für einen entfallenen trägt naechster() selbst einen Wert ein, beim WOZU den Zweck der KI,
// der einen alten Termin nennen kann („Test in 2 Wochen“); ein solcher Zweck gilt nie für geänderte Eckdaten.
function lageBeantwortet(){return !entfaellt(SCHRITTE[IDX.wozu])&&('wozu' in s.wahl||'haengt' in s.wahl&&!entfaellt(SCHRITTE[IDX.haengt]))}
function vorab2(){
  if(s.schritt>=SCHRITTE.length) return;
  if(s.schritt>IDX.stichwort||eigeneAufgabe()&&s.schritt>IDX.aufgabe) starte2('inhalte');
  if(s.schritt<=IDX.eckdaten||eigeneAufgabe()&&!hat2('inhalte')) return;
  const text=text2('lage');
  if(k2Lauf&&k2Lauf.lage&&k2Lauf.lageText!==text) delete k2Lauf.lage;
  if(s.k2&&s.k2teile&&s.k2teile.lage&&s.k2LageText!==text&&!lageBeantwortet()){
    s.k2teile={...s.k2teile,lage:false};ANFRAGE2_LAGE.forEach(x=>{delete s.k2[x];delete s.wahl[x];delete s.zeig[x]});s.hinweis2='';s.verlauf=s.verlauf.slice(0,2);s.siegel=s.siegel.slice(0,1)}
  starte2('lage',text);
}
const ANFRAGE2_LAGE=['hinweis','haengt','wozu'];
function starte2(t,text){
  if(hat2(t)||k2Lauf&&k2Lauf[t]) return;
  if(!k2Stopp) k2Stopp=new AbortController();
  const meins=s, nr=s.k2Nr||0, nachrichten=frage2(t), siegel=s.siegel.slice(0,1);
  k2Lauf={...(k2Lauf||{}),...(t==='lage'?{lageText:text}:{})};
  k2Lauf[t]=hinten(nachrichten,siegel,t,k2Stopp).then(a=>{
    // nach einer Rücknahme der AUFGABE zählt nur die neue Anfrage (k2Nr), nach geänderten Eckdaten nur die „lage“ dazu
    if(a&&s===meins&&(s.k2Nr||0)===nr&&!hat2(t)&&(t!=='lage'||text2('lage')===text)) nimm2(t,a.antwort,[...nachrichten,{role:'assistant',content:a.inhalt}],[...siegel,a.siegel]);
    return true});
}
// Welcher Teil von Anfrage 2 für den jetzigen Schritt da sein muss (ab FORM und beim Bauen: „lage“, wegen des Verlaufs)
// Bei eigener AUFGABE brauchen schon Stichwort und Eckdaten den Teil „inhalte“ (Entscheidung ablauf)
function teilNoetig(){if(s.schritt<IDX.inhalte)return eigeneAufgabe()&&s.schritt>IDX.aufgabe?'inhalte':null;return s.schritt<SCHRITTE.length&&TEIL2[SCHRITTE[s.schritt].id]||'lage'}
// Was zuletzt gewählt wurde (für die eigene Antwort über der Wartekarte)
function zuletzt(){let j=Math.min(s.schritt,SCHRITTE.length)-1;while(j>0&&(entfaellt(SCHRITTE[j])||!s.zeig[SCHRITTE[j].id]))j--;return j>=0?s.zeig[SCHRITTE[j].id]||'':''}
// false: der Teil fehlt (Fehler gezeigt) oder das Warten wurde abgebrochen („zurück“, Logo); der Teil selbst läuft dann weiter.
async function hole2(t){
  const lauf=k2Lauf&&k2Lauf[t];
  if(lauf){ // der Teil läuft noch: warten wie sonst auch. „zurück“ beendet nur das Warten.
    const l=anfrageLos();ladeAnzeige(zuletzt());await lauf;
    if(vorbei(l)) return false;
    anfrageAus(l);
  }
  if(hat2(t)) return true;
  // im Hintergrund schiefgegangen, neu geladen oder AUFGABE neu gewählt: jetzt normal fragen
  const k=await frageKI(frage2(t),s.siegel.slice(0,1),zuletzt(),()=>naechster(),t,undefined,undefined,mitFakten(t));
  if(!k) return false;
  nimm2(t,k.antwort,k.verlauf,k.siegel);return true;
}
// Dritte KI-Anfrage (Entscheidung ablauf), sichtbar vor FORM: FORM zu allen Antworten bis WOZU. Ändert sich danach eine Antwort (nach
// „zurück“), kommt sie neu, die Wahl bei FORM und PASST WENN fällt weg, und es geht bei FORM weiter. false: Fehler gezeigt oder abgebrochen.
async function hole3(){
  const text=text3();
  if(s.k3&&s.k3Text===text) return true;
  if(s.k3){s.k3=null;s.k3Text='';s.k4=null;s.k4Text='';s.verlauf=s.verlauf.slice(0,4);s.siegel=s.siegel.slice(0,2);['form','passt_wenn','umfang'].forEach(x=>{delete s.wahl[x];delete s.zeig[x]});s.schritt=Math.min(s.schritt,IDX.form)}
  const w=(s.wahl.eckdaten&&s.wahl.eckdaten.warten)||[];
  const k=await frageKI([...s.verlauf.slice(0,4),{role:'user',content:Array.from(text).slice(0,NACHRICHT_MAX).join('')}],s.siegel.slice(0,2),zuletzt(),()=>naechster(),undefined,undefined,
    w.length?WARTEN.eckdaten.replace('{werte}',w.join(' und ')):WARTEN.sonst);
  if(!k) return false;
  s.k3=k.antwort;s.k3Text=text;s.verlauf=k.verlauf;s.siegel=k.siegel;merken();return true;
}
// Vierte KI-Anfrage (Entscheidung fragen), sichtbar nach FORM: PASST WENN zur gewählten FORM, denn ein Prüfpunkt prüft, was FORM verlangt.
// Ändert sich FORM (nach „zurück“), kommt sie neu und die Wahl bei PASST WENN fällt weg.
// Der gewählte Umfang (Entscheidung eckdaten-und-form) steht vorn in FORM, wie im fertigen Prompt.
function text4(){const f=[s.wahl.umfang||'',...(Array.isArray(s.wahl.form)?s.wahl.form:[s.wahl.form||''])].map(x=>String(x).trim()).filter(x=>x);
  return 'Gewählt:\nFORM: '+(f.length?f.join(' '):'keine Angabe')}
async function hole4(){
  const text=text4();
  if(s.k4&&s.k4Text===text) return true;
  if(s.k4){s.k4=null;s.k4Text='';s.verlauf=s.verlauf.slice(0,6);s.siegel=s.siegel.slice(0,3);delete s.wahl.passt_wenn;delete s.zeig.passt_wenn}
  const k=await frageKI([...s.verlauf.slice(0,6),{role:'user',content:Array.from(text).slice(0,NACHRICHT_MAX).join('')}],s.siegel.slice(0,3),zuletzt(),()=>naechster());
  if(!k) return false;
  s.k4=k.antwort;s.k4Text=text;s.verlauf=k.verlauf;s.siegel=k.siegel;merken();return true;
}
// Leerer Wert eines entfallenen Schritts; beim WOZU der Zweck, den Anfrage 2 als schon beantwortet meldet (keine Frage zweimal)
function leerWert(id){return id==='stichwort'?'':id==='eckdaten'?{werte:[],saetze:[],warten:[],eigen:''}:id==='wozu'?String((s.k2&&s.k2.wozu&&s.k2.wozu.schon)||''):[]}
async function naechster(){
  for(;;){ // ein Schritt ohne Frage entfällt; danach braucht der nächste vielleicht den anderen Teil
    vorab2(); // „inhalte“ läuft, während die Eckdaten gewählt werden, „lage“ während der Inhalte
    const t=teilNoetig();
    if(t&&!hat2(t)&&!await hole2(t)) return;
    if(s.hinweis2&&s.schritt>=IDX.inhalte&&s.schritt<SCHRITTE.length){s.hinweis=s.hinweis2;s.hinweis2='';merken()}
    if(s.schritt<SCHRITTE.length&&entfaellt(SCHRITTE[s.schritt])){const x=SCHRITTE[s.schritt];
      if(x.id==='aufgabe'){const v=s.k1.aufgabe.vorschlaege[0];s.wahl.aufgabe=v.satz;s.zeig.aufgabe=v.knopf;s.aufgabeNr=0} // eindeutige Idee (Entscheidung fragen): „Eingebaut:“ zeigt sie
      else{s.wahl[x.id]=leerWert(x.id);s.zeig[x.id]=''}
      s.schritt++;merken();continue}
    if(s.schritt>=IDX.form&&!await hole3()) return;
    if(s.schritt>=IDX.passt_wenn&&!await hole4()) return;
    if(s.schritt===IDX.passt_wenn&&entfaellt(SCHRITTE[s.schritt])) continue; // erst nach Anfrage 4 weiß die Seite, ob PASST WENN gefragt wird
    break;
  }
  if(s.schritt>=SCHRITTE.length) return bauen();
  if(s.schnell){const sch=SCHRITTE[s.schritt];return standard(sch,frageVon(sch),s.hinweis)}
  zeigeSchritt();
}

// Die Fragen der Eckdaten-Seite (Reihen und Freifeld) mit Art, Wortlaut und Bezug (Entscheidung eckdaten-und-form): ein getippter Wert, der zu einer
// passt, gilt wie ein Knopf; eine Frage ohne Antwort geht als offen an Anfrage 3, ERST FRAGEN bleibt der fixe Satz (Entscheidung sieben-bausteine); der Bezug sagt, in welchen Baustein der Wert gehört
// Die Größe der Antwort wird nur einmal gefragt (Entscheidung fragen): Stand eine Eckdaten-Frage mit Bezug „antwort“ auf der Seite, beantwortet oder
// offen gelassen, entfällt die Wahl beim Umfang. Wie umfang_entfaellt() in lib/regeln/, nur aus dem Bezug, kein Wort.
function umfangEntfaellt(){return eckFragen().some(q=>{const b=ECKDATEN_BEZUEGE[q.art];return !!b&&(b.includes(q.bezug)?q.bezug:b[0])==='antwort'})}
function eckFragen(){const e=fakt('eckdaten');if(!e)return [];
  return [...(e.fragen||[]).map(x=>({art:x.art,frage:x.frage,bezug:x.bezug})),...(e.frei_art?[{art:e.frei_art,frage:e.frei,bezug:e.frei_bezug}]:[])].slice(0,2)}

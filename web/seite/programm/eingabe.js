// Hinweis zu „egal“ oder „weiß noch nicht“: was die Seite statt einer Wahl nimmt (standard())
function eigenEgal(sch){return sch.id==='inhalte'?'Dann fragt dich die KI zuerst, was drankommt.':sch.id==='passt_wenn'?'Dann nehm ich die ersten zwei Vorschläge.':sch.id in LEER?'':'Dann nehm ich den ersten Vorschlag.'}
const ALLE=/^(beides|beide|alle|alle drei|alle 3)( bitte)?\s*[.!]?$/i;
// Eigene Eingabe. Eindeutiges entscheidet die Seite sofort (egal, fertig, Foto, Salat, reine Nummern), alles andere
// deutet die KI in einer kurzen Anfrage (Entscheidung ablauf). Ohne gültige Deutung gilt die Musterlogik darunter.
async function eigene(sch,f,t,schonGewaehlt){
  t=t.trim();
  const roh=t,an=angetippt(); // nach einem Hinweis stehen Text und Häkchen wieder da
  const bleib=text=>{s.hinweis=text;zeigeSchritt();textWieder(roh,an)};
  if(MUSTER.fertig.test(t)){s.schnell=true;return standard(sch,f,'Dann mach ich den Rest mit den ersten Vorschlägen fertig.')}
  if(MUSTER.egal.test(t)) return standard(sch,f,eigenEgal(sch));
  if(MUSTER.foto.test(t)&&(sch.id==='aufgabe'||sch.id==='inhalte')) return bleib('Fotos und Buchseiten kann ich nicht nehmen. Schreib die Inhalte in ein paar Stichworten.');
  if(ALLE.test(t)){ // „alle“ wählt bei Mehrfachwahl alle, sonst nachfragen
    if(sch.mehr) return waehlenMehr(sch,f.vorschlaege,'');
    return bleib('Welche meinst du? Schreib die Nummern, etwa „1 und 2“.');
  }
  if(MUSTER.salat.test(t)) return bleib('Schreib ein paar Wörter dazu oder tipp einen Vorschlag an.');
  t=t.replace(/[\p{Extended_Pictographic}️‍]/gu,'').replace(/\s+/g,' ').trim(); // „1 🙌“ wie „1“
  const nn=nummernText(t);
  if(nn&&!nn.text){ // reine Nummern wie Antippen, auch „1 und 2“
    const nr=[...new Set(nn.nr)], v=nr.map(n=>f.vorschlaege[n-1]).filter(x=>x); // zu große Nummern fallen weg, die gültigen bleiben
    if(!v.length) return bleib(`Da gibt es nur ${f.vorschlaege.length} Vorschläge. Tipp einen an oder schreib ein paar Wörter.`);
    if(sch.mehr) return waehlenMehr(sch,[...schonGewaehlt,...v.filter(x=>!schonGewaehlt.includes(x))],'');
    if(v.length===1) return waehlen(sch,v[0]);
    return weiter(sch,v.map(x=>/[.!?]$/.test(x.satz)?x.satz:x.satz+'.').join(' '),v.map(x=>x.knopf).join(', '),'');
  }
  if(Array.from(t).length<2) return bleib('Schreib ein paar Wörter dazu oder tipp einen Vorschlag an.');
  // ohne Anlass keine Deutung: dann ist es eigener Text, sofort und ohne Warten (MUSTER_DEUTEN in lib/regeln/)
  if(!MUSTER.deuten.test(t)&&!aehnlich(t,f.vorschlaege)) return muster(sch,f,t,schonGewaehlt,nn);
  const d=await deuten(sch,f,t);
  if(d==='abbruch') return; // „zurück“ während der Deutung: der Stand bleibt, wie er war
  if(d&&deutungAnwenden(sch,f,d,schonGewaehlt)) return;
  muster(sch,f,t,schonGewaehlt,nn);
}
// <nummern> Nummern am Anfang einer Eingabe: {nr:[…], text:'…'} oder null. Reine Nummern („1 2“, „1 unt 2“, „1-3“) geben text '';
// ein Bereich zwischen zwei reinen Nummern wird ausgeschrieben („1-3“ ist 1, 2, 3).
// Mit Text: „1 und 3, aber auch …“, „1. und …“, „2 (ohne Lösungen)“; ohne Trennzeichen („1 und 3 kürzer“) nur, wenn die Zahl
// keine Menge bildet („2 Seiten“). Die Nummerngruppe ist gierig ohne Rückwärtssuche
// ((?=(N))\1), sonst würde „und“ in ihr zum Trenner („1 und 3 kürzer“ -> 1 mit „3 kürzer“); „1 - 15 fragen“ bleibt 1 mit
// „15 fragen“. tests/lauf_alle.php prüft das mit node gegen tests/eingabe.php.
// Getipptes, das eigener Text ist: kein Steuerwort (fertig, egal, Foto, beides, Salat), keine Nummernwahl (Entscheidung nichts-geht-verloren)
function eigenerText(t){t=t.trim();return Array.from(t).length>=2&&!MUSTER.fertig.test(t)&&!MUSTER.egal.test(t)&&!MUSTER.foto.test(t)&&!ALLE.test(t)&&!MUSTER.salat.test(t)
  &&!nummernText(t.replace(/[\p{Extended_Pictographic}️‍]/gu,'').replace(/\s+/g,' ').trim())}
function nummernText(t){
  const B=MUSTER.bind, R='(?:\\s*[-–]\\s*|\\s+(?:bis|to)\\s+)', N='(\\d+(?:\\s*'+B+'\\s*\\d+|\\s+\\d+)*)';
  if(new RegExp('^\\d+((\\s*'+B+'\\s*|\\s+|'+R+')\\d+)*\\s*\\.?$','iu').test(t)){
    const r=t.replace(new RegExp('(\\d+)'+R+'(\\d+)','giu'),(x,a,b)=>+a<+b&&b-a<=10?Array.from({length:b-a+1},(_,i)=>+a+i).join(' '):a+' '+b);
    return {nr:r.match(/\d+/g).map(Number),text:''};
  }
  const m=t.match(new RegExp('^(?=('+N+'))\\1\\s*\\.?\\s*(?:[,;:+(]|und|and|aber|[-–](?=\\s))\\s*(\\S.*?)\\)?$','iu'))
    ||t.match(new RegExp('^'+N+'\\s*\\.?\\s+(?!'+MUSTER.menge+')(?!(?:und|and|aber)\\s)(\\p{L}.*)$','iu'))
    ||t.match(new RegExp('^(\\d+)\\s*,\\s+(\\d+(?:\\s*(?:[-–]|bis|oder|und|to|or|and)\\s*\\d+)?\\s*\\.?\\s*(?!(?:bis|oder|zu)(?!\\p{L}))'+MUSTER.menge+'.*)$','iu')); // „2, 3 Beispiele dazu“, „1, 10 bis 15 Minuten“: Knopf mit Menge oder Spanne (Entscheidung nichts-geht-verloren); „1,5 Stunden“ bleibt Text
  return m?{nr:m[1].match(/\d+/g).map(Number),text:m[m.length-1]}:null;
}
// </nummern>
// Steht ein Wort (ab 5 Buchstaben, gleicher Anfang) der Eingabe auf einem Vorschlag? Dann kann sie ihn meinen: deuten.
function aehnlich(t,v){const w=x=>(String(x).toLowerCase().match(/\p{L}+/gu)||[]).filter(y=>y.length>=5&&!MUSTER.alltag.test(y)).map(y=>y.slice(0,5));
  const e=new Set(w(t));return v.some(x=>w(x.knopf).some(y=>e.has(y)))}
// Musterlogik ohne KI: Nummer mit Text wie „Nummer plus eigener Satz“, sonst ist alles eigener Text.
function muster(sch,f,t,schonGewaehlt,nn){
  const gross=x=>x.charAt(0).toUpperCase()+x.slice(1); // „1, aber kürzer“ -> „… Aber kürzer.“
  if(nn&&nn.text){const v=nn.nr.map(n=>f.vorschlaege[n-1]);
    if(v.every(x=>x)&&!sch.mehr) return weiter(sch,[...v.map(x=>x.satz),gross(nn.text)].map(x=>/[.!?]$/.test(x)?x:x+'.').join(' '),[...v.map(x=>x.knopf),nn.text].join(', '),'');
    if(v.every(x=>x)) return waehlenMehr(sch,[...schonGewaehlt,...v.filter(x=>!schonGewaehlt.includes(x))],nn.text)}
  if(sch.mehr) return waehlenMehr(sch,schonGewaehlt,t);
  waehlen(sch,{knopf:t,satz:t});
}

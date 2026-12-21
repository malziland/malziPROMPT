// Einen Schritt zurück: zum vorigen Schritt, der wirklich kam (entfallene überspringen). Kostet keine Anfrage. Läuft gerade eine,
// wird sie abgebrochen und der Stand auf den gezeigten Schritt zurückgesetzt (die Antwort darauf gilt nicht); dann wie sonst.
// Während der Prompt gebaut wird, führt zurück wie beim fertigen Prompt zum zuletzt gezeigten Schritt (meist das Vorbild).
// Der getippte Text einer abgebrochenen Deutung (zurück, Neuladen) steht wieder im offenen Feld, die angetippten Vorschläge wieder markiert
function textWieder(text,an){
  speicher.weg('pb_deuten',sitzung);
  const sb=inhalt.querySelector('[data-selbst]');if(sb&&!$('#grossfeld'))sb.click();
  (an||[]).forEach(q=>{const b=inhalt.querySelector(q);if(b&&b.getAttribute('aria-pressed')!=='true')b.click()}); // vor dem Text: ein Vorschlag leert sonst das Feld
  const g=$('#grossfeld');if(g){g.value=text||'';g.dispatchEvent(new Event('input'))}
}
function zurueck(){
  vorwaerts=false;
  if(!s) return;
  const l=abbrechen();
  // Deutung: gewartet wurde in diesem Schritt, nicht nach ihm: er bleibt, der getippte Text steht wieder im Feld
  if(l&&l.art==='deuten'){standZurueck();s.hinweis='';merken();zeigeSchritt();textWieder(l.text,l.an);return}
  if(l){const vor=s.schritt;standZurueck();if(l.art==='bauen'){if(s.schritt>=SCHRITTE.length)return zurFertig();merken();return zeigeSchritt()}
    if(s.schritt<vor&&!entfaellt(SCHRITTE[s.schritt])){s.hinweis='';merken();return zeigeSchritt()}} // gewartet wurde nach diesem Schritt: er kommt wieder
  if(s.schritt<1) return zurIdee(s.idee||'',s.ideeKnopf);
  let j=s.schritt-1;while(j>0&&entfaellt(SCHRITTE[j]))j--;
  s.schritt=j;s.rueck=0;s.schnell=false;s.hinweis=j===0?(s.k1.hinweis||''):'';
  if(SCHRITTE[j].quelle===3&&(!s.k3||s.k3Text!==text3())||SCHRITTE[j].quelle===4&&(!s.k4||s.k4Text!==text4())) return naechster(); // FORM und PASST WENN nur zu den jetzigen Antworten
  merken();zeigeSchritt();
}
// knopf: die Idee kam von einem Beispiel-Knopf, dann bleibt die Idee-Seite leer; getippter Text steht wieder im Schreibfeld.
// warnung: Meldung über der Frage (nach einem Fehler)
function zurIdee(t,knopf,warnung){
  s=null;k2Weg();vergessen();if(sitzung)speicher.schreiben('pb_klasse',klasse,sitzung);
  if(!klasse) return start(); // ohne Klasse beginnt alles bei der Klassenwahl
  ideeBildschirm(warnung||'');if(!t||knopf)return;
  const sb=inhalt.querySelector('[data-selbst]');if(!sb)return;sb.click();
  const g=$('#grossfeld');if(g){g.value=t;g.dispatchEvent(new Event('input'))}
}
// Vom fertigen Prompt zurück: zum letzten Schritt, der wirklich kam, mit der früheren Wahl markiert. Der Prompt fällt aus dem Stand;
// Verlauf und Siegel bleiben, „Weiter“ baut ihn wie gewohnt neu (bauen()).
function zurFertig(){
  if(!s) return;
  abbrechen();
  let j=SCHRITTE.length-1;while(j>0&&entfaellt(SCHRITTE[j]))j--;
  delete s.prompt;s.schritt=j;s.rueck=0;s.schnell=false;s.hinweis='';
  merken();zeigeSchritt();
}
// Neue AUFGABE oder neues Stichwort: Inhalte, die Frage zur Person (haengt), WOZU, FORM und PASST WENN hängen daran. Verlauf und
// Siegel auf den Stand vor Anfrage 2, Anfragen 2 bis 4 kommen neu (k2Nr verwirft eine noch laufende alte). wahlWeg: deren Wahl fällt
// weg (nach „zurück“; bei einer Rücknahme durch die Deutung bleibt sie, weil es danach dort weitergeht, wo die Person war);
// faktenWeg: auch Stichwort und Eckdaten (die gehören zum AUFGABE-Vorschlag).
function aufgabeNeu(wahlWeg,faktenWeg){
  s.k2=null;s.k2teile={};s.k2LageText='';s.k3=null;s.k3Text='';s.k4=null;s.k4Text='';s.verlauf=s.verlauf.slice(0,2);s.siegel=s.siegel.slice(0,1);s.k2Nr=(s.k2Nr||0)+1;s.hinweis2='';k2Weg();
  if(wahlWeg){SCHRITTE.forEach(x=>{if(x.quelle>=2||faktenWeg&&x.fakt){delete s.wahl[x.id];delete s.zeig[x.id]}});delete s.wahl.umfang;delete s.zeig.umfang}
}

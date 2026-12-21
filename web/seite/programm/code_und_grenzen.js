// ---------- Code (nur wenn der Server einen verlangt) ----------
// zur: wohin „zurück“ führt (frageKI() gibt es mit); ohne Angabe zur Idee bzw. zum Schritt davor
// Ring auf Code- und Schluss-Bildschirm: der Schritt, zu dem „zurück“ führt (zurVorFehler()), vor dem ersten Schritt die AUFGABE
function ringVorFehler(){if(!s)return [1,'AUFGABE','danach: HINTERGRUND'];
  let j=Math.max(0,Math.min(s.schritt-1,SCHRITTE.length-1));while(j>0&&entfaellt(SCHRITTE[j]))j--;return ringVon(j)}
function codeBildschirm(meldung,nochmal,zur){
  vorwaerts=false;
  zeige(`${kopf()}${ZURUECK()}${ring(ringVorFehler())}
    ${zeile(ICON.info,meldung,'warn')}
    <h2>Wie lautet euer <em>Code?</em></h2>
    <div class="sticker"><b>Warum?</b> Den Code bekommst du von der Person, die den Workshop leitet.</div>
    ${feldHTML('zum Beispiel: LONDON7')}`);
  $('#grossfeld').setAttribute('autocapitalize','characters');$('#grossfeld').setAttribute('autocomplete','off');
  zur=zur||zurVorFehler(null);
  // mit dem Code dieselbe Anfrage nochmal; kennt der Aufrufer keine, dorthin zurück, wo man herkam: nie der Stand weg
  bindeFeld(t=>{if(dauer)speicher.schreiben('pb_code',t.trim(),dauer);nochmal?nochmal():zur()});
  inhalt.querySelector('[data-zurueck]').addEventListener('click',()=>{abbrechen();zur()});
}
function schlussBildschirm(meldung,art,zur,nochmal){
  vorwaerts=false;
  zur=zur||zurVorFehler(null);
  zeige(`${kopf()}${ZURUECK()}${ring(ringVorFehler())}
    <h2>${art==='code_aufgebraucht'?'Der Code ist <em>aufgebraucht.</em>':'Für heute ist <em>Schluss.</em>'}</h2>
    ${zeile(ICON.info,art==='code_aufgebraucht'?'Frag die Person, die den Workshop leitet, nach einem neuen Code.':meldung,'warn')}
    <button type="button" class="neben" id="nochmal">${ICON.reset} ${art==='code_aufgebraucht'?'Anderen Code eingeben':'Später nochmal probieren'}</button>`);
  $('#nochmal').addEventListener('click',()=>{if(art==='code_aufgebraucht'){if(dauer)speicher.weg('pb_code',dauer);codeBildschirm('Gib den neuen Code ein.',nochmal,zur)}else if(s||klasse)zur();else start()});
  inhalt.querySelector('[data-zurueck]').addEventListener('click',()=>{abbrechen();zur()});
}
// Zurück nach einer abgewiesenen Anfrage: mitten im Ablauf zum Schritt davor (der Stand zählt schon den nächsten, dessen Fragen
// fehlen noch), vor dem ersten Schritt zur Idee mit ihrem Text (kam die Idee von einem Beispiel-Knopf, bleibt das Feld leer);
// ohne Klasse zum Start. Die Wahl bleibt markiert.
function zurVorFehler(ideeText,knopf){
  return ()=>{
    if(s){s.schritt=Math.max(0,s.schritt-1);while(s.schritt>0&&entfaellt(SCHRITTE[s.schritt]))s.schritt--;s.hinweis='';merken();return zeigeSchritt()}
    if(!klasse) return start();
    if(ideeText) return zurIdee(ideeText,knopf);
    ideeBildschirm();
  };
}

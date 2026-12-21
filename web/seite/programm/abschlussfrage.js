// Abschlussfrage (Entscheidung fragen): was der Person noch wichtig ist und wonach
// nicht gefragt wurde. Freiwillig: das Feld ist immer offen, „Prompt fertigstellen“ geht auch leer. Ohne Aussage („nichts“, „passt“)
// zählt der Text nicht. Gespeichert: der Text; die Zuordnung setzt ihn in den passenden Baustein. Kostet keine eigene Anfrage.
function ergaenzungSchritt(sch){
  const alt=String(s.wahl.ergaenzung||''), ph='Zum Beispiel: „Skonto muss dabei sein“, „das Great Barrier Reef soll vorkommen“ oder „bitte mit Quellenangaben“';
  let h=schrittKopf(ERGAENZUNG);
  h+=`<div class="sticker"><b>Warum?</b> Jetzt kannst du dazuschreiben, wonach bisher nicht gefragt wurde. <b>Fällt dir nichts ein? Dann tipp einfach auf „Prompt fertigstellen“.</b></div>`;
  h+=`<label class="versteckt" for="grossfeld">Was dir noch wichtig ist</label><textarea class="grossfeld" id="grossfeld" rows="3" maxlength="{{DEUTEN_TEXT_MAX}}" placeholder="${esc(ph)}"${s.hinweis?' aria-describedby="hinweis"':''}></textarea>`;
  h+=`<button type="button" class="kopier" data-weiter>Prompt fertigstellen ${ICON.arrow}</button>`;
  zeige(h);vorWarten={s,json:JSON.stringify(s)};
  const g=$('#grossfeld');g.value=alt;
  const los=()=>{let t=g.value.trim().replace(/\s+/g,' ');
    if(t&&MUSTER.salat.test(t)){s.hinweis='Schreib ein paar Wörter dazu oder lass das Feld leer.';zeigeSchritt();return textWieder(t)}
    if(MUSTER.egal.test(t)||MUSTER.fertig.test(t)||MUSTER.nichts.test(t))t=''; // wie ergaenzung_text() am Server
    weiter(sch,t,t,'')};
  g.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();los()}});
  inhalt.querySelector('[data-weiter]').addEventListener('click',los);
  inhalt.querySelector('[data-zurueck]').addEventListener('click',zurueck);
}

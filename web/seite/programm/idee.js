function ideeBildschirm(warnung,rein){
  tropfen();
  zeige(`${kopf()}${ZURUECK()}${ring([1,'AUFGABE','danach: HINTERGRUND'],rein)}
    ${warnung?zeile(ICON.info,warnung,'warn','hinweis')+nochmalHTML():''}
    <h2>Was <em>brauchst</em> du?</h2>
    <div class="sticker"><b>So geht's:</b> Sag kurz, was du brauchst. Dann tippst du dich in sieben Bausteinen zu deinem Prompt.</div>
    <div role="group" aria-label="Ideen">
      ${IDEEN.map(t=>`<button type="button" class="opt" data-idee><span class="n"></span><span>${t}</span></button>`).join('')}
      ${optSelbst('Was anderes, ich schreib\'s selbst')}
    </div>`);
  inhalt.querySelector('[data-zurueck]').addEventListener('click',zurKlasse);
  inhalt.querySelectorAll('[data-idee]').forEach(b=>b.addEventListener('click',()=>{b.classList.add('gedrueckt');idee(b.textContent.trim(),true)}));
  bindeSelbst(t=>idee(t),'zum Beispiel: Test über Klimazonen');
  if(rein){ // nach dem Abzeichen: Zeilen steigen versetzt auf (45 ms), der Kopf steht schon, der Ring füllt sich sichtbar
    inhalt.classList.add('rein-b');[...inhalt.children].forEach((c,j)=>c.style.animationDelay=(j*45)+'ms');
    inhalt.querySelector('.kopf').style.animation='none';
    setTimeout(()=>{const w=inhalt.querySelector('.ring .wert');if(w)w.style.strokeDashoffset=147.65*(1-1/7)},380);
    setTimeout(()=>inhalt.classList.remove('rein-b'),900);
  }
}
// Zurück von der Idee: zur Klassenwahl wie beim Start, nichts markiert, Klasse und Stand vergessen. Wartet die Seite gerade auf die erste
// Antwort, bricht zurück nur sie ab: Klasse und getippte Idee bleiben (Entscheidung fragen).
function zurKlasse(){
  if(wechselt) return;
  const l=abbrechen();if(l&&l.idee)return zurIdee(l.idee.text,l.idee.knopf);
  start();
}
// knopf: die Idee kam von einem Beispiel-Knopf (dann bleibt die Idee nach „zurück“ leer), sonst wurde sie getippt
async function idee(text,knopf){
  // Getippte Idee bis zur Antwort im Tab aufheben: Lädt die Seite beim Warten neu, steht sie wieder im Feld
  if(!knopf&&sitzung)speicher.schreiben('pb_idee',text,sitzung);
  const k1=await frageKI([{role:'user',content:Array.from(text).slice(0,{{FELD_MAX}}).join('')}],[],text,()=>idee(text,knopf),undefined,knopf);
  if(!k1) return;
  if(sitzung)speicher.weg('pb_idee',sitzung);
  vorwaerts=true;
  s={schritt:0,klasse,idee:text,ideeKnopf:!!knopf,k1:k1.antwort,aufgabeNr:-1,k2:null,k2teile:{},k3:null,k3Text:'',k4:null,k4Text:'',wahl:{},zeig:{},verlauf:k1.verlauf,siegel:k1.siegel,schnell:false,hinweis:k1.antwort.hinweis||''};
  merken();if(aufgabeFest())return naechster();zeigeSchritt();
}

// ---------- KI fragen ----------
// Während die KI arbeitet: Frage bleibt, die eigene Antwort steht gelb markiert darunter, dann eine große Wartekarte.
// Dauert es länger als 8 Sekunden, wechselt der Satz und ein Balken läuft, damit niemand glaubt, die Seite hängt.
// ms: Wartegrenze dieser Anfrage, beim Schluss die eigene des Schlusses (Entscheidung ki-anbieter); der Balken läuft so lange. Ohne ms gilt die Dauer aus dem CSS.
let warteUhr=null;
function ladeAnzeige(text,unten,ms){
  window.scrollTo(0,0);
  const h=inhalt.querySelector('h2');
  if(h) while(h.nextSibling) h.nextSibling.remove();
  inhalt.querySelectorAll('.ki').forEach(k=>k.remove());
  const html=(text?`<div class="du"><span class="n">${ICON.check}</span><span>${esc(Array.from(text).slice(0,160).join('')+(Array.from(text).length>160?' …':''))}</span></div>`:'')
    +`<div class="wartekarte"><div class="zeile"><div class="dreh" aria-hidden="true"></div><div><b>Ich bau das ein …</b><span class="klein">${esc(unten||'Gleich kommt die nächste Frage.')}</span></div></div></div>`;
  (h||inhalt).insertAdjacentHTML(h?'afterend':'beforeend',html);
  ansagen('Ich bau das ein. '+(unten||'Gleich kommt die nächste Frage.'));warteteGerade=true;
  clearTimeout(warteUhr);
  warteUhr=setTimeout(()=>{const k=inhalt.querySelector('.wartekarte');if(!k)return;
    k.querySelector('b').textContent='Die KI denkt noch nach …';
    k.querySelector('.klein').textContent='Das dauert manchmal etwas. Bleib dran.';
    ansagen('Die KI denkt noch nach. Das dauert manchmal etwas.');
    k.insertAdjacentHTML('beforeend','<div class="balken" aria-hidden="true"><i></i></div>');
    if(ms) k.querySelector('.balken i').style.animationDuration=(ms/1000)+'s'},8000);
}
// Gibt {antwort, verlauf, siegel} zurück oder null (dann zeigt sie selbst, was los ist)
// Abgebrochen („zurück“, Logo): null, ohne etwas anzuzeigen oder am Stand zu ändern; eine späte Antwort wird verworfen.
// teil: Teil von Anfrage 2 (Entscheidung ablauf); knopf: die Idee kam von einem Beispiel-Knopf (für „zurück“ nach einem Fehler); unten: zweite
// Zeile der Wartekarte (vor FORM mit den gewählten Eckdaten, Entscheidung ablauf).
async function frageKI(nachrichten,siegel,anzeige,nochmal,teil,knopf,unten,extra){
  if(beschaeftigt) return null;
  const l=anfrageLos(); if(!s)l.idee={text:anzeige,knopf:!!knopf}; ladeAnzeige(anzeige,unten);
  const {status,antwort,zeit}=await api({nachrichten,siegel,teil,...(extra||{}),klasse:s?s.klasse:klasse,code:code()},l.stopp.signal);
  if(vorbei(l)) return null;
  anfrageAus(l);
  if(antwort&&antwort.ok) return {antwort:antwort.antwort,verlauf:[...nachrichten,{role:'assistant',content:antwort.inhalt}],siegel:[...siegel,antwort.siegel]};
  const art=antwort?.fehler, meldung=zeit?SATZ_ZEIT:antwort?.meldung||(status?'Da ist etwas schiefgegangen. Versuch es gleich nochmal.':'Keine Verbindung. Prüf dein Internet und versuch es nochmal.');
  const zur=zurVorFehler(s?null:anzeige,!s&&!!knopf);
  if(art==='code'){if(dauer)speicher.weg('pb_code',dauer);codeBildschirm(meldung,nochmal,zur);return null}
  if(art==='deckel'||art==='herkunft'||art==='code_aufgebraucht'){schlussBildschirm(meldung,art,zur,nochmal);return null}
  // Der gespeicherte Stand passt nicht mehr zum Server (etwa nach einem Update oder neuem Siegel-Geheimnis): Ihn nochmal zu schicken
  // brächte denselben Fehler. Stand verwerfen, die Klasse bleibt, weiter bei der Idee; eine getippte Idee steht wieder im Feld.
  if(art==='format'){const t=s?s.idee:anzeige, k=s?s.ideeKnopf:!!knopf;zurIdee(t,k,SATZ_NEU);return null}
  // Nochmal zu schicken hilft hier nicht, darum ohne „Nochmal versuchen“: Idee und Antworten bleiben, die Person kann sie ändern
  const aendern=art==='zu_lang'||art==='abgelehnt';
  // sonst (Zeit, KI, Verbindung): zurück, wo die Person war, Meldung oben und „Nochmal versuchen“ für genau diese Anfrage
  if(!s){nochmalLos=aendern?null:nochmal;zurIdee(anzeige,!!knopf,meldung);return null}
  const vor=s.schritt;
  s.schritt=Math.max(0,s.schritt-1);while(s.schritt>0&&entfaellt(SCHRITTE[s.schritt]))s.schritt--;s.hinweis=meldung;s.fehlerHinweis=meldung;merken();
  nochmalLos=aendern?null:()=>{s.schritt=vor;s.hinweis='';merken();nochmal()};zeigeSchritt();return null;
}

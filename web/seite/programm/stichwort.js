// Pflicht-Stichwort (Entscheidung ablauf): die Frage aus Anfrage 1, ihre Beispiele und „Weiß ich
// noch nicht“ als Einzelwahl, darunter gleich das Schreibfeld, dann Weiter. Getipptes ersetzt die Wahl und umgekehrt; es wird nicht
// gedeutet. Gespeichert: der Text ('' bei „Weiß ich noch nicht“: ERST FRAGEN bleibt der fixe Satz, Entscheidung sieben-bausteine). Kostet keine Anfrage.
function stichwortSchritt(sch){
  const f=stichwortFrage(), v=f.vorschlaege, hatAlt='stichwort' in s.wahl, alt=String(s.wahl.stichwort??'');
  const an=v.map(x=>hatAlt&&(x.satz===alt&&(alt!==''||s.zeig.stichwort===WEISS_NICHT)));
  const eigenAlt=hatAlt&&!an.some(x=>x)?alt:'';
  let h=schrittKopf(f);
  if(f.warum) h+=`<div class="sticker"><b>Warum?</b> ${esc(f.warum)}</div>`;
  h+=`<div role="group" aria-label="Vorschläge">`+v.map((x,i)=>`<button type="button" class="opt ${an[i]?'an':''}" data-i="${i}" aria-pressed="${an[i]}"><span class="n">${an[i]?ICON.check:''}</span><span>${esc(x.knopf)}</span></button>`).join('')+'</div>';
  const ph='Schreib hier, '+String(f.frage||'').replace(/[?？]\s*$/,'').replace(/^./,c=>c.toLowerCase())+' es ist …';
  h+=`<label class="versteckt" for="grossfeld">Deine Antwort</label><textarea class="grossfeld" id="grossfeld" rows="3" maxlength="{{DEUTEN_TEXT_MAX}}" placeholder="${esc(ph)}"${s.hinweis?' aria-describedby="hinweis"':''}></textarea>`;
  h+=`<button type="button" class="kopier" data-weiter ${an.some(x=>x)||eigenAlt?'':'disabled'}>Weiter ${ICON.arrow}</button>`;
  zeige(h);vorWarten={s,json:JSON.stringify(s)};
  const g=$('#grossfeld'), w=inhalt.querySelector('[data-weiter]');g.value=eigenAlt;
  const setze=(b,x)=>{b.setAttribute('aria-pressed',x);b.classList.toggle('an',x);b.querySelector('.n').innerHTML=x?ICON.check:''};
  const pruef=()=>{w.disabled=!inhalt.querySelector('.opt.an')&&!g.value.trim()};
  inhalt.querySelectorAll('.opt[data-i]').forEach(b=>b.addEventListener('click',()=>{const x=b.getAttribute('aria-pressed')!=='true';
    inhalt.querySelectorAll('.opt[data-i]').forEach(y=>setze(y,false));setze(b,x);if(x)g.value='';pruef()}));
  g.addEventListener('input',()=>{if(g.value.trim())inhalt.querySelectorAll('.opt[data-i]').forEach(y=>setze(y,false));pruef()});
  const los=()=>{const b=inhalt.querySelector('.opt.an'), t=g.value.trim().replace(/\s+/g,' ');
    if(b){const x=v[+b.dataset.i];return weiter(sch,x.satz,x.knopf,'')}
    if(!t) return;
    if(MUSTER.egal.test(t)) return weiter(sch,'',WEISS_NICHT,'');
    if(MUSTER.salat.test(t)){s.hinweis='Schreib ein paar Wörter dazu oder tipp einen Vorschlag an.';zeigeSchritt();return textWieder(t)}
    weiter(sch,t,t,'')};
  g.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();los()}});
  w.addEventListener('click',los);
  inhalt.querySelector('[data-zurueck]').addEventListener('click',zurueck);
}

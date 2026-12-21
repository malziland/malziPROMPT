function bindeFeld(senden){const g=$('#grossfeld'),gw=$('#grossweiter');
  if($('#hinweis')) g.setAttribute('aria-describedby','hinweis'); // der Hinweis über der Frage gehört zum Schreibfeld
  const los=()=>{const t=g.value.trim();if(t)senden(t)};
  g.addEventListener('input',()=>{gw.disabled=!g.value.trim()});
  g.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();los()}});
  gw.addEventListener('click',los);
  g.focus({preventScroll:true});}
// Taste „ich schreib's selbst“ wird beim Antippen selbst zum Schreibfeld. Solange Text drinsteht, gilt das Weiter des Felds; ist das
// Feld leer und wird ein Knopf angetippt, kommt das normale Weiter zurück (sonst wäre die Wahl ohne Tippen nicht zu bestätigen).
function bindeSelbst(senden,ph){const sb=inhalt.querySelector('[data-selbst]');if(!sb)return;
  sb.addEventListener('click',()=>{const w=inhalt.querySelector('[data-weiter]');if(w)w.hidden=true;
    sb.outerHTML=feldHTML(ph||'Schreib hier, was für dich passt …');bindeFeld(senden);sichtbar($('#grossfeld'));
    const g=$('#grossfeld'),gw=$('#grossweiter');if(!w||!g||!gw)return;
    const zeig=()=>{const leer=!g.value.trim();w.hidden=!leer;gw.hidden=leer};
    g.addEventListener('input',zeig);
    inhalt.querySelectorAll('[aria-pressed]').forEach(b=>b.addEventListener('click',()=>{if(!g.value.trim())zeig()}));})}
// Am Handy schiebt die Tastatur das Feld sonst aus dem Bild: nach dem Öffnen der Tastatur (visualViewport) ins Bild holen.
function sichtbar(g){if(!g)return;const zeig=()=>g.scrollIntoView({block:'center',behavior:'smooth'});
  requestAnimationFrame(zeig);const vv=window.visualViewport;if(!vv)return;
  const f=()=>{zeig();vv.removeEventListener('resize',f)};vv.addEventListener('resize',f);setTimeout(()=>vv.removeEventListener('resize',f),1500)}

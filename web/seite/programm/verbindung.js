// Eine Anfrage an api.php mit fester Wartegrenze (ms, sonst KI_WARTEN_MS). stopp: Abbruch von außen („zurück“, Logo).
// Ergebnis {status, antwort, zeit}: status 0 ohne Antwort; zeit true, wenn die Wartegrenze ablief (nicht bei Abbruch von außen).
async function api(koerper,stopp,ms){
  const zeit=new AbortController(), uhr=setTimeout(()=>zeit.abort(),ms||KI_WARTEN_MS), weg=()=>zeit.abort();
  if(stopp){if(stopp.aborted)zeit.abort();else stopp.addEventListener('abort',weg)}
  try{const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},signal:zeit.signal,body:JSON.stringify(koerper)});
    let a=null;try{a=await r.json()}catch(_){a=null}
    return {status:r.status,antwort:a,zeit:false}}
  catch(_){return {status:0,antwort:null,zeit:zeit.signal.aborted&&!(stopp&&stopp.aborted)}}
  finally{clearTimeout(uhr);if(stopp)stopp.removeEventListener('abort',weg)}
}
const SATZ_ZEIT='Die KI hat zu lange gebraucht. Versuch es nochmal.';
const SATZ_NEU='Dein angefangener Prompt lässt sich hier nicht weiterbauen. Fang einfach neu an, deine Klasse bleibt gewählt.';

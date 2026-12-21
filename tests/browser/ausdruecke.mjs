// Ausdrücke, die auf der Seite ausgewertet werden (js(), warte()): was gerade zu sehen ist und was im gespeicherten Stand steht.

// Seite und Klassenwahl
export const anfragen = `performance.getEntriesByType('resource').filter(e=>e.name.includes('api.php')).length`;
export const zurueckDa = `!!document.querySelector('[data-zurueck]')`;
export const wartet = `!!document.querySelector('.wartekarte')`;
/** Knöpfe der Klassen je Reihe; eineZeile: je Reihe ohne Umbruch nebeneinander. */
export const zahlen = `[...document.querySelectorAll('.zahlen')].map(r=>[...r.querySelectorAll('.zahl')].map(z=>z.textContent))`;
export const eineZeile = `[...document.querySelectorAll('.zahlen')].every(r=>new Set([...r.querySelectorAll('.zahl')].map(z=>z.getBoundingClientRect().top)).size===1)`;
export const gedrueckt = `[...document.querySelectorAll('[data-schule][aria-pressed="true"]')].map(b=>b.textContent)`;
export const idee = `!!document.querySelector('[data-idee]')&&document.querySelector('.ring .z')?.textContent==='1/7'`;
export const abz = `document.querySelector('#inhalt .kopf .abz')?.textContent||''`;

// Gespeicherter Stand
export const stand = `JSON.parse(sessionStorage.getItem('pb_stand8')||'null')`;
export const prompt = `(${stand}?.prompt||'')`;
/** Knapper Zustand für Fehlermeldungen: Überschrift, Ring, Schritt, gewählte Felder. */
export const zustand = `(()=>{const st=JSON.parse(sessionStorage.getItem('pb_stand8')||'null')||{};return JSON.stringify({h2:document.querySelector('h2')?.textContent,
  ring:document.querySelector('.ring .z')?.textContent+' '+document.querySelector('.ring .noch')?.textContent,schritt:st.schritt,wahl:st.wahl,nachrichten:(st.verlauf||[]).length})})()`;

// Ring, Überschrift und Vorschläge
export const ringVoll = `Math.abs(parseFloat(getComputedStyle(document.querySelector('.ring .wert')).strokeDashoffset)-147.65*6/7)<0.5`;
export const h2 = `(document.querySelector('h2')?.textContent||'')`;
export const schluss = `${h2}==='Fehlt noch etwas Wichtiges?'`; // Abschlussfrage (Entscheidung fragen)
export const markiert = `[...document.querySelectorAll('.opt[data-i]')].map(b=>b.getAttribute('aria-pressed'))`;
export const weiterAus = `document.querySelector('[data-weiter]')?.disabled`;
export const knoepfe = `[...document.querySelectorAll('.opt[data-i]')].map(b=>b.textContent)`;
export const ringIst = (z, noch) => `document.querySelector('.ring .z')?.textContent==='${z}'&&document.querySelector('.ring .noch')?.textContent==='${noch}'&&!!document.querySelector('.opt[data-i="0"]')&&!document.querySelector('.wartekarte')`;
/** AUFGABE steht mit Vorschlägen da. */
export const aufgabeDa = `document.querySelector('.ring .z')?.textContent==='1/7'&&!!document.querySelector('.opt[data-i="0"]')`;
export const formDa3 = `document.querySelector('.ring .z')?.textContent==='4/7'&&document.querySelector('.ring .noch')?.textContent==='danach: PASST WENN, EHRLICHKEIT ist fix'&&!!document.querySelector('.opt[data-i="0"]')&&!document.querySelector('.wartekarte')`;
export const stichDa = (frage, noch) => `${h2}===${JSON.stringify(frage)}&&document.querySelector('.ring .z')?.textContent==='1/7'&&document.querySelector('.ring .noch')?.textContent===${JSON.stringify(noch)}&&!!document.querySelector('#grossfeld')`;
/** „← zurück“ als Knopf direkt über dem Ring, Abstand 6px wie in den Schritten. */
export const zurueckUeberRing = `(()=>{const z=document.querySelector('[data-zurueck]'),r=document.querySelector('.ring');if(!z||!r)return false;
  return z.tagName==='BUTTON'&&z.classList.contains('zur-text')&&z.nextElementSibling===r&&z.getAttribute('aria-label')==='Einen Schritt zurück'
    &&Math.round(r.getBoundingClientRect().top-z.getBoundingClientRect().bottom)===6})()`;

// Eckdaten-Seite
export const eckDa = (titel, noch = 'danach: HINTERGRUND') => `document.querySelector('h2')?.textContent===${JSON.stringify(titel)}&&document.querySelector('.ring .z')?.textContent==='1/7'&&document.querySelector('.ring .noch')?.textContent===${JSON.stringify(noch)}&&!!document.querySelector('[data-selbst]')`;
export const eckZeilen = `[...document.querySelectorAll('.zw[id^="zw-eck-"]')].map(z=>z.textContent)`;
export const eckKnoepfe = `[...document.querySelectorAll('.reihe')].map(r=>[...r.querySelectorAll('.chip')].map(b=>b.textContent))`;
export const eckAn = `[...document.querySelectorAll('.reihe')].map(r=>[...r.querySelectorAll('.chip')].map(b=>b.getAttribute('aria-pressed')==='true'?1:0).join(''))`;

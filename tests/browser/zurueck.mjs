// Zurück vom fertigen Prompt, Variante B: frühere Wahl wieder markiert, ohne neue Anfrage; eine
// geänderte Antwort holt die nächste Anfrage neu. Schluss- und Code-Bildschirm, und zurück, während der Prompt gebaut wird.
import { js, klick, pause, pruefe, s, warte } from './chrome.mjs';
import {
  abz, anfragen, eckAn, eckDa, formDa3, h2, markiert, prompt, ringIst, schluss, stand, wartet, zurueckDa, zurueckUeberRing, zustand,
} from './ausdruecke.mjs';
import { bremse, eckTipp, tippFeld } from './handgriffe.mjs';

// zurück vom fertigen Prompt: Vorbild mit der früheren Wahl, keine Anfrage; Weiter baut neu, ohne Anfrage 3 zu wiederholen
export async function zurueckVomPrompt() {
  const nFertig = await js(anfragen), siegelFertig = await js(`JSON.stringify(${stand}.siegel)`);
  await klick('[data-zurueck]');
  pruefe('Fertig → zurück: Abschlussfrage mit dem früheren Text, ohne Anfrage, Siegel unverändert', await warte(schluss)
   && await js(`document.querySelector('#grossfeld').value==='Die Tower Bridge soll vorkommen'`) && await js(anfragen) === nFertig
    && await js(`!('prompt' in ${stand})&&JSON.stringify(${stand}.siegel)===${JSON.stringify(siegelFertig)}`));
  await klick('[data-zurueck]');
  pruefe('Abschlussfrage → zurück: Vorbild mit früherer Markierung, ohne Anfrage', await warte(`${h2}==='Hast du ein Blatt dazu?'`)
    && JSON.stringify(await js(markiert)) === '["true","false","false"]' && await js(anfragen) === nFertig);
  await klick('[data-weiter]'); await warte(schluss); await klick('[data-weiter]');
  pruefe('Abschlussfrage → Prompt fertigstellen: wieder der fertige Prompt mit genau einer Anfrage (der Schluss)',
    await warte(`!!document.querySelector('#kopieren')&&!!(${prompt})`, 10000)
    && await js(anfragen) === nFertig + 1 && !(await js(`!!document.querySelector('.ki.warn')`)));
}

// Keine Frage zweimal, aber jede Antwort zählt: ändert sich ein Eckdatum, kommt Anfrage 3 neu und die alte FORM-Wahl fällt weg
export async function eckdatumAendern() {
  await js(`(()=>{const st=${stand};delete st.prompt;st.schritt=2;sessionStorage.setItem('pb_stand8',JSON.stringify(st))})()`);
  await s('Page.reload', {});
  pruefe('wieder bei den Eckdaten, mit beiden Markierungen', await warte(eckDa('Noch zwei kurze Fragen'))
      && JSON.stringify(await js(eckAn)) === '["010","010"]');
  await eckTipp(0, 2); await klick('[data-weiter]');
  for (const z of ['2/7', '2/7', '3/7']) { await warte(`document.querySelector('.ring .z')?.textContent==='${z}'&&!document.querySelector('.wartekarte')`, 10000); await klick('[data-weiter]'); await pause(150); }
  pruefe('neues Eckdatum: Anfrage 3 kommt neu (Eckdaten-Zeile mit 10 Minuten), FORM ohne alte Markierung', await warte(formDa3, 10000)
   && await js(`(()=>{const st=${stand};return st.verlauf.length===6&&st.verlauf[4].content.includes('Die Präsentation dauert 10 Minuten.')&&!('form' in st.wahl)})()`)
    && JSON.stringify(await js(markiert)) === '["false","false","false"]');
}

// Code- und Schluss-Bildschirm: zurück führt zum Schritt, auf dem man war
export async function schlussUndCode() {
  await js(`(()=>{s.schritt++;schlussBildschirm('Für heute ist Schluss.','deckel');return true})()`);
  pruefe('Schluss-Bildschirm: zurück über dem Ring', await js(`/Schluss/.test(document.querySelector('h2').textContent)`)
      && await js(zurueckUeberRing));
  await klick('[data-zurueck]');
  pruefe('Schluss → zurück: wieder die Inhalte', await warte(ringIst('2/7', 'danach: noch HINTERGRUND')));
  await js(`(()=>{s.schritt++;codeBildschirm('Gib euren Code ein.',null);return true})()`);
  pruefe('Code-Bildschirm: zurück über dem Ring',
    await js(`!!document.querySelector('#grossfeld')&&/Code/.test(document.querySelector('h2').textContent)`) && await js(zurueckUeberRing));
  await klick('[data-zurueck]');
  pruefe('Code → zurück: wieder die Inhalte', await warte(ringIst('2/7', 'danach: noch HINTERGRUND')));
}

// Code aufgebraucht mitten im Ablauf: „Anderen Code eingeben“ wiederholt dieselbe Anfrage, der Stand bleibt (Erkundung Workshop-Code, P1)
export async function codeAufgebraucht() {
  await js(`(()=>{window.__nochmal=0;s.schritt++;schlussBildschirm('','code_aufgebraucht',undefined,()=>{window.__nochmal++});return true})()`);
  const ringAufgebraucht = await js(`document.querySelector('.ring .z')?.textContent`);
  await klick('#nochmal'); await warte(`!!document.querySelector('#grossfeld')&&/Code/.test(${h2})`, 3000);
  await tippFeld('NEU7'); await klick('#grossweiter');
  pruefe('Code aufgebraucht → anderer Code: dieselbe Anfrage nochmal, Stand und Klasse bleiben, Ring zeigt den Schritt (nicht 1/7)',
    ringAufgebraucht === '2/7'
    && await warte(`window.__nochmal===1&&!!${stand}?.k1&&!!${stand}.klasse`, 3000), `Ring ${ringAufgebraucht} ` + await js(zustand));
  await klick('[data-zurueck]'); await warte(ringIst('2/7', 'danach: noch HINTERGRUND'));
  await js(`(()=>{s.schritt++;codeBildschirm('Gib euren Code ein.',null);return true})()`);
  await tippFeld('NEU7'); await klick('#grossweiter');
  pruefe('Code-Bildschirm ohne bekannte Anfrage: der Code führt zurück zum Schritt, nie zur Klassenwahl',
    await warte(ringIst('2/7', 'danach: noch HINTERGRUND'), 3000), await js(zustand));
  await js(`(()=>{try{localStorage.removeItem('pb_code')}catch(_){}return true})()`);
}

// weiter bis FORM: Umfang und Ausgabe als eigene Reihen
export async function umfangUndAusgabe() {
  await klick('[data-weiter]'); await warte(`/Hilfe\\?$/.test(${h2})`, 10000); await klick('[data-weiter]');
  await warte(ringIst('3/7', 'danach: FORM')); await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(formDa3, 10000);
  // Die Größe der Antwort nur einmal (Entscheidung fragen): Die Eckdaten-Seite hat nach der Redezeit gefragt (offen gelassen), also keine Umfang-Reihe,
  // obwohl Anfrage 3 einen Umfang liefert. Steht keine Frage zur Größe der Antwort auf der Seite (hier: Redezeit als Lage gerechnet), kommt sie.
  pruefe('Entscheidung fragen: nach einer Eckdaten-Frage zur Größe der Antwort (auch offen gelassen) keine zweite Größenfrage',
    await js(`!document.querySelector('.reihe[aria-labelledby="zw-umfang"]')&&!!${stand}.k3.umfang?.frage&&umfangEntfaellt()`), await js(zustand));
  await js(`(()=>{ECKDATEN_BEZUEGE.redezeit=['lage'];zeigeSchritt();return true})()`);
  // Umfang als eigene Einzelwahl über FORM (Entscheidung eckdaten-und-form, N5): vier Knöpfe in zwei Spalten, „Weiß ich noch nicht“ zuletzt, nochmal antippen hebt auf
  pruefe('N5: Umfang-Reihe über den FORM-Vorschlägen, danach die Ausgabe-Reihe, Wahl sofort im Stand',
    await js(`(()=>{const r=document.querySelector('.reihe[aria-labelledby="zw-umfang"]'),c=[...(r?.querySelectorAll('.chip[data-u]')||[])];return !!r&&c.length===4&&c[3].textContent==='Weiß ich noch nicht'
      &&r.previousElementSibling.id==='zw-umfang'&&r.nextElementSibling.id==='zw-ausgabe'&&getComputedStyle(r).gridTemplateColumns.split(' ').length===2})()`)
   && await js(`(()=>{const b=document.querySelectorAll('.chip[data-u]');b[1].click();const a=${stand}.wahl.umfang;b[1].click();const weg=!('umfang' in ${stand}.wahl);b[1].click();return a==='Es sind 10 Folien.'&&weg&&${stand}.zeig.umfang==='10 Folien'})()`), await js(zustand));
  pruefe('Ausgabe: PDF antippen ersetzt Text im Chat und gilt sofort im Stand (Entscheidung eckdaten-und-form)',
    await js(`(()=>{document.querySelector('.chip[data-a="pdf"]').click();const c=[...document.querySelectorAll('.chip[data-a]')].filter(x=>x.getAttribute('aria-pressed')==='true');return c.length===1&&c[0].dataset.a==='pdf'&&${stand}.wahl.ausgabe==='pdf'})()`), await js(zustand));
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await js(`(()=>{ECKDATEN_BEZUEGE.redezeit=['antwort'];return true})()`);
  await warte(ringIst('6/7', 'danach: ERST FRAGEN, ist fix'));
  pruefe('N5: Anfrage 4 bekommt den Umfang vorn in FORM',
    await js(`${stand}.verlauf[6]?.content.startsWith('Gewählt:\\nFORM: Es sind 10 Folien. ')`), await js(zustand));
  await klick('.opt[data-i="0"]'); await klick('[data-weiter]');
  await warte(`${h2}==='Hast du ein Blatt dazu?'`); await klick('[data-weiter]'); await warte(schluss); // das Vorbild von vorher ist noch markiert
}

// zurück während der Prompt gebaut wird: Abschlussfrage mit dem Stand von vorher, die späte Antwort wird verworfen
export async function bauenAbbrechen() {
  const vorBauen = await js(`sessionStorage.getItem('pb_stand8')`);
  await tippFeld('Big Ben soll vorkommen'); await bremse(true); await klick('[data-weiter]');
  pruefe('Bauen: Wartekarte mit zurück', await warte(wartet) && await js(zurueckDa));
  await klick('[data-zurueck]');
  pruefe('Bauen → zurück: Abschlussfrage, neuer Text verworfen, Stand wie vorher', await warte(schluss)
   && !(await js(wartet))
    && await js(`(()=>{const a=JSON.parse(${JSON.stringify(vorBauen)}),b=${stand};return a.schritt===b.schritt&&!('prompt' in b)&&JSON.stringify(a.wahl)===JSON.stringify(b.wahl)})()`), await js(zustand) + ' vorher ' + JSON.parse(vorBauen).schritt);
  await bremse(false);
  await pause(1500);
  pruefe('Bauen abgebrochen: die späte Antwort ändert nichts', await js(`${schluss}&&!('prompt' in ${stand})&&!document.querySelector('#kopieren')`));
  await klick('[data-weiter]');
  pruefe('danach Weiter: fertiger Prompt ohne Serverfehler, der eigene AUFGABE-Text darin',
    await warte(`!!document.querySelector('#kopieren')&&!!(${prompt})`, 10000)
    && !(await js(`!!document.querySelector('.ki.warn')`)) && await js(`(${prompt}).includes('Quiz über London')`));
  pruefe('N5: der gewählte Umfang steht im fertigen Prompt in FORM', await js(`/^FORM: .*Es sind 10 Folien\\./m.test(${prompt})`), await js(prompt));
  pruefe('Ausgabe: der Satz zu PDF steht am Ende von FORM, vom Server gesetzt (Entscheidung eckdaten-und-form)',
    await js(`/^FORM: .*Kannst du keine Datei erstellen, gib mir den Text so, dass ich ihn in Word oder Google Docs einfügen und als PDF speichern kann\\.$/m.test(${prompt})`), await js(prompt));
  pruefe('Logo antippen: zurück zur Klassenwahl, kein Abzeichen', await js(`(()=>{document.querySelector('.kopf .wm').click();return true})()`)
    && await warte(`!!document.querySelector('[data-schule]')&&!document.querySelector('.ring')`) && (await js(abz)) === '');
}

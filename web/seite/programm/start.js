// ---------- Start: zuerst die Klasse (Pflicht, nur antippen), dann die Idee ----------
// Logo: zurück zum Start (Klassenwahl, nichts markiert); eine laufende KI-Anfrage bricht es ab. „Neuen Prompt bauen“ behält die Klasse.
inhalt.addEventListener('click',e=>{if(!e.target.closest('.kopf .wm'))return;e.preventDefault();abbrechen();start()});
function start(){
  s=null;k2Weg();vergessen();
  klasse='';klassenBildschirm();
}

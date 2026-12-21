// Kachel „Was ist malziPROMPT?“ im Fuß: öffnet oder schließt den Infoteil und scrollt hin. Von Datenschutz und Impressum
// kommt man mit ./#ueber: dann ist der Infoteil beim Laden offen.
function ueber(auf,sanft){const u=$('#ueber');u.classList.toggle('offen',auf);$('#fuss-ueber').setAttribute('aria-expanded',auf);
  if(auf){u.scrollIntoView(sanft?{behavior:'smooth'}:undefined);u.tabIndex=-1;u.focus({preventScroll:true})}} // der Fokus geht mit, für Tastatur und Bildschirmleser
$('#fuss-ueber').setAttribute('aria-controls','ueber');
$('#fuss-ueber').addEventListener('click',e=>{e.preventDefault();ueber(!$('#ueber').classList.contains('offen'),true)});
// Kästchen über den Kacheln: Zahl fertiger Prompts vom Server (Anfrage „zaehler“, ohne KI und ohne Kosten). Unter der Schwelle, ohne
// Antwort oder bei einem Fehler der feste Satz ZAEHLER_SATZ_FEST; seine erste Zahl kommt in die Plakette. Sätze aus lib/regeln/.
const ZAEHLER={fest:{{ZAEHLER_SATZ_FEST}},zahl:{{ZAEHLER_SATZ_ZAHL}}};
(async()=>{const {antwort:a}=await api({zaehler:true},null,8000);
  const n=a&&a.ok&&a.anzeigen===true&&Number.isInteger(a.zahl)?a.zahl:null;
  const satz=n===null?ZAEHLER.fest:ZAEHLER.zahl.replace('{zahl}',String(n).replace(/\B(?=(\d{3})+(?!\d))/g,'.'));
  const m=satz.match(/^(.*?)(\d[\d.]*\+?)(.*)$/),k=$('#zahl-bau');
  k.innerHTML=m?(m[1].trim()?`<span>${esc(m[1].trim())}</span>`:'')+`<b>${esc(m[2])}</b>`+(m[3].trim()?`<span>${esc(m[3].trim())}</span>`:''):`<span>${esc(satz)}</span>`;
  k.hidden=false})();
// Schließen oben und „Zurück zum Prompt“ unten: Infoteil zu, zurück zum Ablauf
for(const z of ['#ueber-zu','#ueber-zu-unten'])$(z).addEventListener('click',()=>{ueber(false);inhalt.scrollIntoView({behavior:'smooth',block:'start'});h2fokus()});

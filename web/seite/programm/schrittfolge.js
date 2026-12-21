// ---------- Ein Schritt: immer gleich aufgebaut. Frage, Warum, drei Vorschläge, selbst schreiben. ----------
// Lücke oder Eckdaten zur AUFGABE (Entscheidung ablauf): beim gewählten Vorschlag aus Anfrage 1 (über seine Kennung aufgabeNr), bei selbst
// geschriebener AUFGABE aus dem Teil „inhalte“ von Anfrage 2 (Entscheidung ablauf); null, wenn sie keine hat oder sie noch nicht da sind
function eigeneAufgabe(){return !!s&&'aufgabe' in s.wahl&&s.aufgabeNr<0&&!!s.wahl.aufgabe}
function fakt(name){if(eigeneAufgabe())return s.k2&&s.k2[name]||null;
  const v=s.aufgabeNr>=0&&s.k1.aufgabe&&s.k1.aufgabe.vorschlaege[s.aufgabeNr];return v&&v[name]||null}
// Die Frage des Pflicht-Stichworts als Schritt: Beispiele und „Weiß ich noch nicht“, die Antwort ist der Knopftext ('' bei „Weiß ich noch nicht“)
function stichwortFrage(){const l=fakt('luecke');
  return {...l,vorschlaege:[...(l.beispiele||[]).map(b=>({knopf:b,satz:b})),{knopf:WEISS_NICHT,satz:''}]}}
// So viele Vorschläge zeigt ein Schritt (vorschlaege_hoechstens() in lib/regeln/): Inhalte mehr, Hilfe einen mehr („von vorn“)
const hoechstens=id=>id==='inhalte'?{{INHALTE_MAX}}:id==='haengt'?{{VORSCHLAEGE_ANZAHL}}+1:{{VORSCHLAEGE_ANZAHL}};
function frageVon(sch){if(sch.id==='beispiel')return vorbildFrage();if(sch.id==='ergaenzung')return ERGAENZUNG;if(sch.id==='stichwort')return stichwortFrage();return ({1:s.k1,2:s.k2,3:s.k3,4:s.k4}[sch.quelle])[sch.id]}
// Ein Schritt entfällt, wenn der gewählte AUFGABE-Vorschlag ihn nicht hat (Stichwort, Eckdaten) oder wenn Anfrage 2 da ist und für
// ihn keine Frage liefert (schon beantwortet; haengt, wenn die Person nichts selbst lernen, tun oder wählen muss, Entscheidung entscheidung-und-material)
// Nach einem Blatt oder Vorbild fragt die Seite nur bei Bedarf (Entscheidung klassenwahl-und-lehrplan): wenn Anfrage 1 eine Angabe der Schule nennt
// Ist die Idee eindeutig, liefert Anfrage 1 die AUFGABE-Frage leer mit genau einem Vorschlag: Die Seite nimmt ihn ohne Wahl (Entscheidung fragen,
// aufgabe_fest() in lib/regeln/, dieselbe Struktur), weiter mit dem Stichwort; „zurück“ führt von dort zur Idee
function aufgabeFest(){const a=s&&s.k1&&s.k1.aufgabe;return !!a&&!String(a.frage||'').trim()&&Array.isArray(a.vorschlaege)&&a.vorschlaege.length===1&&!!String(a.vorschlaege[0].satz||'').trim()}
function entfaellt(sch){if(sch.id==='aufgabe')return aufgabeFest();if(sch.id==='beispiel')return !String(s.k1&&s.k1.angabe||'').trim();if(sch.fakt){const f=fakt(sch.fakt);return !f||(sch.id==='stichwort'?!f.frage:!(f.fragen||[]).length&&!f.frei)}
  // PASST WENN ohne drei neue Prüfpunkte (Entscheidung fragen): Anfrage 4 liefert die Frage leer, der Schritt entfällt; die Prüfpunkte schreibt die Zuordnung
  if(sch.id==='passt_wenn')return !!(s.k4&&s.k4.passt_wenn)&&!String(s.k4.passt_wenn.frage||'').trim();
  if(sch.quelle!==2||!s.k2||!(sch.id in s.k2))return false;const f=s.k2[sch.id];
  // Fragt der Inhalte-Schritt wörtlich die Frage der Lücke, entfällt er und gilt als beantwortet (Entscheidung eckdaten-und-form; fragen_gleich() in lib/regeln/)
  return !f||!String(f.frage||'').trim()||sch.id==='inhalte'&&fragenGleich(f.frage,(fakt('luecke')||{}).frage)}
function fragenGleich(a,b){const n=x=>String(x||'').toLowerCase().replace(/[^\p{L}\p{N}]+/gu,'');return n(a)!==''&&n(a)===n(b)}
// Ring mit „danach:“ zum nächsten Schritt, der wirklich kommt (das hängt an AUFGABE-Vorschlag und Anfrage 2)
function ringVon(i){const sch=SCHRITTE[i];if(!sch.weiter)return sch.ring;
  let j=i+1;while(j<SCHRITTE.length&&entfaellt(SCHRITTE[j]))j++;const n=SCHRITTE[j];
  if(!n)return [sch.ring[0],sch.ring[1],'danach: fertig'];
  if(n.ring[1]===sch.ring[1])return [sch.ring[0],sch.ring[1],'danach: noch '+n.ring[1]];
  return [sch.ring[0],sch.ring[1],'danach: '+n.ring[1]]}
// Zurück: auf jedem Bildschirm außer der Klassenwahl über dem Ring.
// Auf der AUFGABE führt es zur Idee (ihr Text steht wieder im Schreibfeld), auf der Idee zur Klassenwahl, beim fertigen Prompt
// zum letzten Schritt, der wirklich kam (zurFertig()), auf Code- und Schluss-Bildschirm zum Schritt davor.
const ZURUECK=()=>`<button type="button" class="zur-text" data-zurueck aria-label="Einen Schritt zurück">${ICON.back}<span>zurück</span></button>`;
// Kopf eines Schritts: Wortmarke, zurück, Ring, Hinweis oder „Eingebaut:“ vom letzten Schritt, der wirklich kam (eine Eckdaten-Seite
// und ein „Nein“ beim Blatt zählen nicht), dann die Frage
function schrittKopf(f){
  let h=kopf()+ZURUECK()+ring(ringVon(s.schritt));
  if(s.hinweis) h+=zeile(ICON.info,s.hinweis,nochmalLos?'warn':'','hinweis')+nochmalHTML(); // nach einem Fehler mit „Nochmal versuchen“
  let j=s.schritt-1;while(j>0&&(entfaellt(SCHRITTE[j])||SCHRITTE[j].id==='eckdaten'&&!s.zeig.eckdaten||SCHRITTE[j].id==='stichwort'&&!s.wahl.stichwort||SCHRITTE[j].id==='beispiel'&&!s.wahl.beispiel))j--;
  const vorher=j>=0?s.zeig[SCHRITTE[j].id]:'';
  if(vorher&&!s.hinweis) h+=zeile(ICON.check,'Eingebaut: '+vorher);
  return h+`<h2>${frageHTML(f.frage,f.betont)}</h2>`;
}

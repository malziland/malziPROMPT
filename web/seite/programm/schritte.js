// ---------- Ablauf (Entscheidungen ablauf, fragen): erst die Klasse (ohne Ring), dann die Idee und bis zu zehn Schritte, vier KI-Anfragen. Den Prompt setzt der Server aus dem Gewählten zusammen. ----------
// quelle: aus welcher KI-Antwort die Frage kommt (1 = Idee, 2 = Gewählt, 3 = Antworten bis WOZU, 4 = gewählte FORM, 0 = fest auf der
// Seite); mehr: mehrere
// wählbar; leerGeht: Weiter ohne Wahl. Jeder Schritt: Antippen markiert nur, weiter geht es mit „Weiter“ (Entscheidung fragen). Fakten zuerst: das
// Pflicht-Stichwort und die Eckdaten gehören zum gewählten AUFGABE-Vorschlag (fakt) und entfallen ohne ihn; liefert die KI für einen
// Schritt keine Frage, weil sein Inhalt schon beantwortet ist, entfällt er auch (entfaellt()). Den „danach:“-Text rechnet ringVon().
// ring: der Baustein, an dem der Schritt arbeitet. Angezeigter Fortschritt zählt nur vorwärts (Entscheidung fragen): die Zahlen steigen in der
// Reihenfolge der Schritte nie ab. Stichwort und Eckdaten sind Angaben zur gewählten AUFGABE und zählen dort; in welchen Baustein der
// Server einen Eckdaten-Satz setzt, entscheidet sein Zweck (ECKDATEN_ARTEN), nicht der Ring. „haengt“ ist die eine Frage
// nach dem, was nur die Person weiß: beim Lernen die Schwächen und „von vorn“ (Entscheidung fragen), bei einer Entscheidung ihre Lage (Entscheidung entscheidung-und-material),
// bei einer Präsentation Klasse und Vortrag, bei einem Plan ihre Umstände (Entscheidung fragen). Die KI stellt die Frage, die Antwort geht in den HINTERGRUND.
const SCHRITTE=[
  {id:'aufgabe',quelle:1,ring:[1,'AUFGABE','danach: HINTERGRUND']},
  {id:'stichwort',quelle:1,fakt:'luecke',ring:[1,'AUFGABE','danach: HINTERGRUND'],weiter:true},
  {id:'eckdaten',quelle:1,fakt:'eckdaten',ring:[1,'AUFGABE','danach: HINTERGRUND'],leerGeht:true,weiter:true},
  {id:'inhalte',quelle:2,ring:[2,'HINTERGRUND','danach: noch HINTERGRUND'],mehr:true,leerGeht:true,keinTop:true,weiter:true},
  {id:'haengt',quelle:2,ring:[2,'HINTERGRUND','danach: WOZU'],mehr:true,leerGeht:true,keinTop:true,weiter:true},
  {id:'wozu',quelle:2,ring:[3,'WOZU','danach: FORM'],weiter:true},
  {id:'form',quelle:3,ring:[4,'FORM','danach: PASST WENN, EHRLICHKEIT ist fix'],mehr:true,keinTop:true},
  {id:'passt_wenn',quelle:4,ring:[6,'PASST WENN','danach: ERST FRAGEN, ist fix'],mehr:true,keinTop:true},
  {id:'beispiel',quelle:0,ring:[7,'BEISPIEL','Zusatz, danach: ZUM SCHLUSS']},
  {id:'ergaenzung',quelle:0,ring:[7,'ZUM SCHLUSS','danach: dein fertiger Prompt']}
];
const IDX=Object.fromEntries(SCHRITTE.map((x,i)=>[x.id,i]));
// Eine Frage für alles, was die Person selbst dazugibt (Entscheidung klassenwahl-und-lehrplan): die Angabe der Schule (Wert 'angabe'; Name aus dem Feld angabe der
// ersten Anfrage, etwa „die Angabe zum Praxisbericht“, sonst allgemein) oder ein Vorbild ('anhang' oder in eigenen Worten)
function vorbildFrage(){const a=String(s&&s.k1&&s.k1.angabe||'').trim();
  return {frage:'Hast du ein Blatt dazu?',betont:'Blatt',warum:'Eine Angabe zeigt der KI, was verlangt ist, ein Vorbild den Aufbau, den du magst. Du fügst es selbst in deiner KI ein, hier lädst du nichts hoch.',
    vorschlaege:[{knopf:'Nein, nichts dazu',satz:''},{knopf:'Ja, '+(a||'die Angabe oder ein Arbeitsblatt von der Schule'),satz:'angabe'},{knopf:'Ja, ein Vorbild, wie es aussehen soll',satz:'anhang'}],
    selbst:'Ja, ich beschreib das Vorbild selbst'}}
// Abschlussfrage (Entscheidung fragen): freiwillig, Feld immer offen, ein Knopf zum Schluss
const ERGAENZUNG={frage:'Fehlt noch etwas Wichtiges?',betont:'Wichtiges'};

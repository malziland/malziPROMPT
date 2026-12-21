"use strict";
document.documentElement.classList.add('js'); // ohne JavaScript bleibt der Infoteil sichtbar
const ICON={arrow:`{{I_ARROW}}`,back:`{{I_BACK}}`,mehr:`{{I_MEHR}}`,check:`{{I_CHECK}}`,copy:`{{I_COPY}}`,pencil:`{{I_PENCIL}}`,info:`{{I_INFO}}`,reset:`{{I_RESET}}`};
const IDEEN=['Erklär mir ein Thema','Ich will für einen Test üben','Mach mir eine Präsentation']; // Beispiel-Ideen der Startseite: allgemein, ohne Fach; Antippen sendet sofort
// Eigene Eingaben, die nicht in den Prompt kommen. Die Muster stehen in lib/regeln/ und werden beim Bauen eingesetzt.
const MUSTER={egal:new RegExp({{MUSTER_EGAL}},'i'),fertig:new RegExp({{MUSTER_FERTIG}},'i'),nichts:new RegExp({{MUSTER_NICHTS}},'iu'),foto:new RegExp({{MUSTER_FOTO}},'i'),salat:new RegExp({{MUSTER_SALAT}},'iu'),bind:{{MUSTER_BIND}},menge:{{MUSTER_MENGE}},deuten:new RegExp({{MUSTER_DEUTEN}},'iu'),alltag:new RegExp({{DEUTEN_ALLTAG}},'iu')};
// Deutung freier Eingaben (Entscheidung ablauf): Zeitgrenze und sichtbare Sätze stehen in lib/regeln/ und werden beim Bauen eingesetzt.
// Wartegrenze für jede andere KI-Anfrage: Frist des Servers je Aufruf plus Luft (ki_frist_s und SEITE_LUFT_S, beim Bauen eingesetzt)
const KI_WARTEN_MS={{KI_WARTEN_MS}};
// Wartegrenze für den Schluss (fertiger Prompt, bis zu zwei Zuordnungen): eigene Frist ki_frist_schluss_s plus Luft (Entscheidung ki-anbieter)
const KI_WARTEN_SCHLUSS_MS={{KI_WARTEN_SCHLUSS_MS}};
const DEUTEN_MS={{DEUTEN_ZEIT_MS}}, ERKLAERUNG={{ERKLAERUNG}}, SATZ={gegenfrage:{{SATZ_GEGENFRAGE}},raus:{{SATZ_RAUSGENOMMEN}}};
// Klassenwahl (Entscheidung klassenwahl-und-lehrplan): Pflicht, erster Bildschirm vor der Idee, nur antippen. Frage und Schulen aus lib/regeln/
// (KLASSE_…, KLASSENWAHL). Schule: [Knopf, angebotene Klassen (bei Poly leer), Schulform]
const KLASSE={frage:{{KLASSE_FRAGE}},betont:{{KLASSE_BETONT}},warum:{{KLASSE_WARUM}}}, SCHULEN={{KLASSENWAHL}};
// Ausgabe (Entscheidung eckdaten-und-form, AUSGABE in lib/regeln/): [Schlüssel, Knopf]; den Satz setzt nur der Server
const AUSGABE={{AUSGABE}}, AUSGABE_FRAGE={{AUSGABE_FRAGE}};
// Eckdaten-Seite (Entscheidungen eckdaten-und-form, ablauf): so viele Zeichen nimmt der Server für den eigenen Text (ECKDATEN_EIGEN_MAX in lib/regeln/);
// Sätze der Wartekarte vor FORM, Knopf beim Pflicht-Stichwort und Anfang der Eckdaten-Zeile in Anfrage 3 aus lib/regeln/
const ECKDATEN_EIGEN_MAX={{ECKDATEN_EIGEN_MAX}};
// Längen aus lib/regeln/ und lib/server/anfrage.php (seiten_bauen.py): eine Nachricht an die KI, ein Feld im Bau
const NACHRICHT_MAX={{NACHRICHT_MAX}}, BAU_FELD_MAX={{BAU_FELD_MAX}}, kappe=x=>Array.from(String(x)).slice(0,BAU_FELD_MAX).join('');
const WARTEN={eckdaten:{{SATZ_WARTEN_ECKDATEN}},sonst:{{SATZ_WARTEN}}}, WEISS_NICHT={{SATZ_WEISS_NICHT}}, ANFRAGE3_ECKDATEN={{ANFRAGE3_ECKDATEN}}, ANFRAGE3_OFFEN={{ANFRAGE3_OFFEN}}, ANFRAGE3_HILFE={{ANFRAGE3_HILFE}}, ECKDATEN_BEZUEGE={{ECKDATEN_BEZUEGE}};
const $=s=>document.querySelector(s);
const inhalt=$('#inhalt');
const esc=t=>String(t??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

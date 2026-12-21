// Startbildschirm: Klassenwahl (Entscheidung klassenwahl-und-lehrplan) mit Maus und Tastatur, Fußzeile Variante A (drei
// Kacheln, „Was ist malziPROMPT?“ öffnet den Infoteil) und der Übergang zur Idee, Variante B (die
// Klasse fliegt als Abzeichen in den Kopf und bleibt dort).
import { foto, fotoFenster, js, klick, pause, pruefe, taste, warte } from './chrome.mjs';
import { abz, eineZeile, gedrueckt, idee, ringVoll, zahlen, zurueckDa, zurueckUeberRing } from './ausdruecke.mjs';
import { neuStart } from './handgriffe.mjs';

export async function startbildschirm() {
  pruefe('Start ist die Klassenwahl', await neuStart());
  pruefe('Frage und Warum wie im Entwurf 7, kein Ring, kein „So geht\'s“, keine Idee',
    await js(`document.querySelector('h2').textContent==='In welche Klasse gehst du?'&&document.querySelector('h2 em').textContent==='Klasse'
    &&document.querySelectorAll('.sticker').length===1&&document.querySelector('.sticker').textContent==='Warum? Dann passt die KI Wörter und Satzlänge an.'
    &&!document.querySelector('.ring')&&!document.querySelector('#inhalt').textContent.includes('So geht')&&!document.querySelector('[data-idee]')`));
  pruefe('Schulen in Reihenfolge, zwei Spalten, echte Knöpfe, keine Klasse vor der Schule',
    JSON.stringify(await js(`[...document.querySelectorAll('[data-schule]')].map(b=>b.tagName+':'+b.textContent)`))
    === JSON.stringify(['Volksschule', 'Mittelschule', 'Poly', 'Berufsschule', 'Fachschule', 'AHS', 'HLW', 'HAK', 'HTL', 'BAfEP', 'Land- und Forstwirtschaft'].map(t => 'BUTTON:' + t))
   && await js(`getComputedStyle(document.querySelector('.chips')).gridTemplateColumns.split(' ').length===2&&document.querySelector('#klassen').innerHTML===''&&!document.querySelector('.zahl')`));
  pruefe('nur Antippen: kein Schreibfeld, kein „ich schreib\'s selbst“, kein Knopf ohne Schule',
    await js(`!document.querySelector('[data-selbst]')&&!document.querySelector('#inhalt input,#inhalt textarea')
    &&document.querySelectorAll('#inhalt button').length===11`));
  pruefe('kein Link „Was ist malziPROMPT? ↓“ mehr, kein zurück auf der Klassenwahl',
    await js(`!document.querySelector('.mehr')&&!document.querySelector('#inhalt').textContent.includes('↓')`) && !(await js(zurueckDa)));
  pruefe('Fußzeile: drei Kacheln in einer Reihe (Was ist malziPROMPT?, Kurzanleitung, Handbuch), PDFs in neuem Fenster',
    await js(`(()=>{const k=[...document.querySelectorAll('footer .kacheln a.kachel')];
    const txt=k.map(x=>x.querySelector('b').textContent.replace(/\u00ad/g,''));const top=new Set(k.map(x=>Math.round(x.getBoundingClientRect().top)));
    return JSON.stringify(txt)==='["Was ist malziPROMPT?","Kurzanleitung","Handbuch"]'&&top.size===1&&k[0].getAttribute('href')==='#ueber'
      &&k[1].getAttribute('href')==='dokumente/prompts-in-bausteinen-kurzanleitung.pdf'&&k[2].getAttribute('href')==='dokumente/prompts-in-bausteinen-konzept-und-belege.pdf'
      &&k.slice(1).every(x=>x.target==='_blank'&&x.rel==='noopener'&&x.querySelector('i').textContent==='PDF')})()`));
  pruefe('Fußzeile: darunter Impressum · Datenschutz und © mit malziland',
    await js(`(()=>{const r=[...document.querySelectorAll('footer .recht a')].map(a=>a.getAttribute('href'));
    return JSON.stringify(r)==='["impressum.html","datenschutz.html"]'&&document.querySelector('footer .copy').textContent==='© 2026 malziPROMPT · powered by malziland'})()`));
  pruefe('Fußzeile: Impressum, Datenschutz und malziland je mindestens 24 px hoch (WCAG 2.2, 2.5.8)',
    await js(`(()=>{const a=[...document.querySelectorAll('footer .recht a, footer .copy a')];
    return a.length===3&&a.every(x=>{const r=x.getBoundingClientRect();return r.height>=24&&r.width>=24})})()`));
}

export async function infoteil() {
  pruefe('Infoteil zu, bis die Kachel ihn öffnet', await js(`getComputedStyle(document.querySelector('#ueber')).display==='none'`));
  await klick('#fuss-ueber');
  pruefe('Kachel „Was ist malziPROMPT?“ öffnet den Infoteil und scrollt hin',
    await js(`getComputedStyle(document.querySelector('#ueber')).display==='block'&&document.querySelector('#fuss-ueber').getAttribute('aria-expanded')==='true'`)
    && await warte(`Math.abs(document.querySelector('#ueber').getBoundingClientRect().top)<40`, 3000));
  await klick('#fuss-ueber');
  pruefe('nochmal antippen schließt ihn',
    await js(`getComputedStyle(document.querySelector('#ueber')).display==='none'&&document.querySelector('#fuss-ueber').getAttribute('aria-expanded')==='false'`));
  // Schließen oben und „Zurück zum Prompt“ unten (gewählter Entwurf): beide schließen und führen zurück zum Ablauf, die Kachel schaltet weiter
  const ueberAuf = `getComputedStyle(document.querySelector('#ueber')).display==='block'&&document.querySelector('#fuss-ueber').getAttribute('aria-expanded')==='true'`;
  const ueberZu = `getComputedStyle(document.querySelector('#ueber')).display==='none'&&document.querySelector('#fuss-ueber').getAttribute('aria-expanded')==='false'`;
  const ablaufImBlick = `Math.abs(document.querySelector('#inhalt').getBoundingClientRect().top)<40||scrollY<40`;
  await klick('#fuss-ueber');
  pruefe('Infoteil: oben „Schließen ✕“ rechtsbündig über der Überschrift, unten gelb „Zurück zum Prompt“, beide mit aria-controls',
    await warte(ueberAuf, 2000)
    && await js(`(()=>{const z=document.querySelector('#ueber .zu'),u=document.querySelector('#ueber .zu-unten'),h=document.querySelector('#ueber h1');
      return !!z&&!!u&&z.textContent.trim()==='Schließen ✕'&&z.getAttribute('aria-label')==='Schließen'&&z.getAttribute('aria-controls')==='ueber'&&u.getAttribute('aria-controls')==='ueber'
        &&u.textContent.trim()==='Zurück zum Prompt'&&z.getBoundingClientRect().bottom<=h.getBoundingClientRect().top&&Math.abs(z.getBoundingClientRect().right-h.getBoundingClientRect().right)<2
        &&getComputedStyle(u).backgroundColor==='rgb(242, 225, 75)'&&u.compareDocumentPosition(document.querySelector('#ueber p:last-of-type'))===Node.DOCUMENT_POSITION_PRECEDING})()`));
  await klick('#ueber-zu');
  pruefe('„Schließen ✕“ schließt den Infoteil und führt zurück zum Ablauf', await warte(ueberZu, 2000) && await warte(ablaufImBlick, 3000));
  await klick('#fuss-ueber'); await warte(ueberAuf, 2000); await klick('#ueber-zu-unten');
  pruefe('„Zurück zum Prompt“ schließt den Infoteil und führt zurück zum Ablauf', await warte(ueberZu, 2000) && await warte(ablaufImBlick, 3000));
  await klick('#fuss-ueber');
  pruefe('danach öffnet die Kachel wieder …', await warte(ueberAuf, 2000));
  await klick('#fuss-ueber');
  pruefe('… und schließt ihn wieder', await warte(ueberZu, 2000));
  await js(`scrollTo(0,document.documentElement.scrollHeight)`);
  await fotoFenster('fuss-a.png');
  await js(`scrollTo(0,0)`);
  await foto('gebaut7-start.png');
}

export async function schulenAntippen() {
  await klick('[data-schule="5"]');
  pruefe('AHS: 1. bis 8. in zwei Reihen à 4, je ohne Umbruch, AHS gedrückt',
    JSON.stringify(await js(zahlen)) === '[["1.","2.","3.","4."],["5.","6.","7.","8."]]'
    && await js(eineZeile) && JSON.stringify(await js(gedrueckt)) === '["AHS"]', JSON.stringify(await js(zahlen)));
  pruefe('kein Hinweissatz zur Matura', !(await js(`document.querySelector('#inhalt').textContent.includes('Matura')`)));
  await klick('[data-schule="7"]');
  pruefe('HAK: 1. bis 5. in einer Reihe, nur HAK gedrückt, keine Klasse gewählt, noch keine Idee',
    JSON.stringify(await js(zahlen)) === '[["1.","2.","3.","4.","5."]]'
   && await js(eineZeile) && JSON.stringify(await js(gedrueckt)) === '["HAK"]'
    && !(await js(`!!document.querySelector('.zahl.an')||!!document.querySelector('[data-idee]')`)));
  pruefe('Klassenreihe klappt auf (.auf), noch kein Abzeichen im Kopf', await js(`!!document.querySelector('#klassen > .auf .zahl')`)
      && (await js(abz)) === '');
  await foto('gebaut7-hak.png');
  for (const [i, soll] of [[0, '[["1.","2.","3.","4."]]'], [1, '[["1.","2.","3.","4."]]'], [3, '[["1.","2.","3.","4."]]'], [4, '[["1.","2.","3.","4."]]'], [6, '[["1.","2.","3.","4.","5."]]'], [8, '[["1.","2.","3.","4.","5."]]']]) {
    await klick(`[data-schule="${i}"]`);
    pruefe(`Schule ${i + 1}: Klassen ${soll}, ohne Umbruch`, JSON.stringify(await js(zahlen)) === soll
    && await js(eineZeile), JSON.stringify(await js(zahlen)));
  }
}

// Tastatur: Tab auf die Schule, Enter wählt sie, Tab zur Klasse, Leertaste wählt und geht weiter
export async function klasseMitTastatur() {
  await js(`document.querySelector('[data-schule="7"]').focus()`);
  await taste('Tab', 'Tab');
  pruefe('Tastatur: Tab erreicht die nächste Schule, Fokus sichtbar',
    await js(`document.activeElement.dataset.schule==='8'&&document.activeElement.matches(':focus-visible')&&getComputedStyle(document.activeElement).outlineStyle==='solid'`));
  await taste('Enter', 'Enter', '\r');
  pruefe('Tastatur: Enter wählt HTL (aria-pressed)', JSON.stringify(await js(gedrueckt)) === '["HTL"]');
  // über BAfEP und Land- und Forstwirtschaft
  await taste('Tab', 'Tab');
  await taste('Tab', 'Tab');
  await taste('Tab', 'Tab');
  await taste('Tab', 'Tab');
  pruefe('Tastatur: Tab erreicht die Klassen', await js(`document.activeElement.dataset.zahl==='2'`));
  const t0 = Date.now();
  await taste(' ', 'Space', ' ');
  pruefe('Klasse federt und fliegt als Abzeichen (.feder, .flieg „HTL · 2.“)',
    await js(`document.querySelector('[data-zahl="2"]').classList.contains('feder')`)
    && await warte(`document.querySelector('.flieg')?.textContent==='HTL · 2.'`, 1500));
  const ok = await warte(idee, 3000), dauer = Date.now() - t0;
  pruefe('Übergang hält höchstens etwa 0,7 s auf: Idee mit Ring 1/7, Klasse gemerkt', ok && dauer < 1200
   && await js(`JSON.parse(sessionStorage.getItem('pb_klasse'))==='2. Klasse HTL'&&document.querySelector('.ring .wo').textContent==='AUFGABE'`), `${dauer} ms`);
  pruefe('Abzeichen „HTL · 2.“ rechts im Kopf, nur Anzeige (kein Knopf), Flieger weg', (await js(abz)) === 'HTL · 2.'
   && await js(`document.querySelector('#inhalt .kopf .abz').tagName==='SPAN'&&!document.querySelector('#inhalt .kopf button')&&!document.querySelector('.flieg')
      &&document.querySelector('.kopf .abz').getBoundingClientRect().right>document.querySelector('#inhalt').getBoundingClientRect().right-30`));
  pruefe('Ring füllt sich sichtbar auf 1/7', await warte(ringVoll, 2500));
}

export async function ideeBildschirm() {
  pruefe('Idee: „in sieben Bausteinen“, zurück über dem Ring',
    await js(`document.querySelector('.sticker').textContent==="So geht's: Sag kurz, was du brauchst. Dann tippst du dich in sieben Bausteinen zu deinem Prompt."`)
      && await js(zurueckUeberRing));
  await pause(600);
  await foto('gebaut-b.png');
  await fotoFenster('gebaut-idee.png');
  await klick('[data-idee]');
}

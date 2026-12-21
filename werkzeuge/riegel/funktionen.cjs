// Liest JavaScript (auch das Programm der Startseite in web/seite/ und die Skripte in HTML-Vorlagen) für die Riegel und gibt je Datei die Funktionen mit Name, Zeile und Länge als JSON
// aus. Zerlegt wird mit acorn, das in node steckt; fehlt es in einer node-Fassung, bricht der Riegel laut ab. Eine Funktion, die nur
// einmal sofort läuft und die ganze Datei einfasst, zählt nicht (wie in ESLint, max-lines-per-function).
// Platzhalter der Vorlagen ({{NAME}}, werkzeuge/seiten_bauen.py) gelten als Wert.
// Aufruf: node --expose-internals werkzeuge/riegel/funktionen.cjs <datei> …
const fs = require('fs');
const acorn = require('internal/deps/acorn/acorn/dist/acorn');

function skripte(datei, text) {
  const wert = t => t.replace(/\{\{\w+\}\}/g, '0');
  if (datei.startsWith('web/seite/')) return [[wert(text), 0]];
  if (!datei.endsWith('.html')) return [[text, 0]];
  return [...text.matchAll(/<script>([\s\S]*?)<\/script>/g)]
    .map(m => [wert(m[1].replace(/^\{\{SEITE .+\}\}$/gm, '')), text.slice(0, m.index).split('\n').length - 1]);
}

function name(knoten, eltern) {
  if (knoten.id) return knoten.id.name;
  if (eltern && eltern.type === 'VariableDeclarator') return eltern.id.name || '';
  if (eltern && eltern.type === 'AssignmentExpression') return (eltern.left.property || eltern.left).name || '';
  return eltern && eltern.key ? eltern.key.name || '' : '';
}

function sammeln(knoten, eltern, versatz, aus) {
  if (!knoten || typeof knoten !== 'object') return;
  if (Array.isArray(knoten)) { knoten.forEach(k => sammeln(k, eltern, versatz, aus)); return; }
  if (/Function/.test(knoten.type || '')) {
    const sofort = eltern && eltern.type === 'CallExpression' && eltern.callee === knoten;
    if (!sofort) aus.push([name(knoten, eltern), knoten.loc.start.line + versatz, knoten.loc.end.line - knoten.loc.start.line + 1]);
  }
  for (const [k, wert] of Object.entries(knoten)) if (k !== 'loc') sammeln(wert, knoten.type ? knoten : eltern, versatz, aus);
}

const alle = {};
for (const datei of process.argv.slice(2)) {
  alle[datei] = { funktionen: [] };
  for (const [text, versatz] of skripte(datei, fs.readFileSync(datei, 'utf8'))) {
    const baum = acorn.parse(text, {
      ecmaVersion: 'latest', sourceType: datei.endsWith('.mjs') ? 'module' : 'script', locations: true, allowHashBang: true,
    });
    sammeln(baum, null, versatz, alle[datei].funktionen);
  }
}
console.log(JSON.stringify(alle));

#!/usr/bin/env python3
"""Baut die Erzeuger-Seite für Icons und Teilen-Bild von malziPROMPT.

Quelle (genau eine): web/icons/favicon.svg
Aufruf:  python3 -I werkzeuge/icons_bauen.py "<Pfad zum malziland-Design-System-Skill>"
Danach:  werkzeuge/icons-erzeugen.html im Browser öffnen. Die Seite zeichnet alle Größen auf eine
         Leinwand (der Browser rendert das SVG genau, ImageMagick verdreht es) und legt sie als
         data-URL in window.ERGEBNIS ab. Gespeichert werden sie als PNG in web/icons/,
         favicon.ico dann mit:  magick web/icons/icon-16.png web/icons/icon-32.png web/icons/icon-48.png web/icons/favicon.ico
"""
import base64, json, pathlib, sys

sys.dont_write_bytecode = True
wurzel = pathlib.Path(__file__).resolve().parent.parent
ds = pathlib.Path(sys.argv[1])
svg = (wurzel / "web" / "icons" / "favicon.svg").read_text(encoding="utf-8")
schrift = {w: base64.b64encode((ds / "schrift" / f"poppins-latin-{w}-normal.woff2").read_bytes()).decode()
           for w in (300, 400, 700)}

html = """<!doctype html><html lang="de"><head><meta charset="utf-8"><title>Icons erzeugen</title>
<style>
@font-face{font-family:'Poppins';font-weight:300;src:url(data:font/woff2;base64,F300) format('woff2')}
@font-face{font-family:'Poppins';font-weight:700;src:url(data:font/woff2;base64,F700) format('woff2')}
body{background:#333;color:#fff;font-family:Poppins;margin:20px} canvas{margin:6px;vertical-align:top;outline:1px solid #555}
</style></head><body><p id="stand">zeichne …</p><div id="ablage"></div>
<script>
const SVG=SVGTEXT;
const bild=src=>new Promise((ok,fehl)=>{const i=new Image();i.onload=()=>ok(i);i.onerror=fehl;i.src=src});
const leinwand=(b,h)=>{const c=document.createElement('canvas');c.width=b;c.height=h;document.getElementById('ablage').append(c);return c};
(async()=>{
  await document.fonts.load('700 40px Poppins');await document.fonts.load('300 40px Poppins');
  const icon=await bild('data:image/svg+xml;base64,'+btoa(unescape(encodeURIComponent(SVG))));
  const E={};
  for(const g of [16,32,48,180,192,512]){const c=leinwand(g,g),x=c.getContext('2d');x.drawImage(icon,0,0,g,g);E['icon-'+g]=c.toDataURL('image/png')}
  // „maskable“ für Android: Fläche randlos dunkel, Inhalt auf 80 % in der Mitte (sichere Zone)
  {const c=leinwand(512,512),x=c.getContext('2d');x.fillStyle='#0b1519';x.fillRect(0,0,512,512);x.drawImage(icon,51,51,410,410);E['icon-maskable-512']=c.toDataURL('image/png')}
  // Teilen-Bild 1200 × 630
  {const c=leinwand(1200,630),x=c.getContext('2d');
   x.fillStyle='#0b1519';x.fillRect(0,0,1200,630);
   x.fillStyle='rgba(255,255,255,.07)';for(let i=12;i<1200;i+=24)for(let j=12;j<630;j+=24){x.beginPath();x.arc(i,j,1.6,0,7);x.fill()}
   const links=88, grund=290;
   x.font='300 92px Poppins';x.fillStyle='#eef3f4';x.textBaseline='alphabetic';x.fillText('malzi',links,grund);
   const w1=x.measureText('malzi').width;x.font='700 92px Poppins';const w2=x.measureText('PROMPT').width;
   const bx=links+w1+6, by=grund-82, bw=w2+36, bh=110;
   x.fillStyle='#f2e14b';x.beginPath();x.roundRect(bx,by,bw,bh,20);x.fill();
   x.save();x.beginPath();x.roundRect(bx,by,bw,bh,20);x.clip();x.fillStyle='rgba(0,0,0,.18)';x.fillRect(bx,by+bh-10,bw,10);x.restore();
   x.fillStyle='#0b1519';x.fillText('PROMPT',bx+18,grund);
   x.font='400 40px Poppins';x.fillStyle='#eef3f4';
   x.fillText('Bau dir in 7 Bausteinen einen',links,grund+96);x.fillText('guten Prompt für deine KI.',links,grund+148);
   x.drawImage(icon,840,175,280,280);
   E['teilen-1200x630']=c.toDataURL('image/png')}
  window.ERGEBNIS=E;document.getElementById('stand').textContent='fertig: '+Object.keys(E).join(', ');
})().catch(e=>{document.getElementById('stand').textContent='Fehler: '+e});
</script></body></html>"""
html = (html.replace("F300", schrift[300]).replace("F700", schrift[700])
        .replace("SVGTEXT", json.dumps(svg)))
ziel = wurzel / "werkzeuge" / "icons-erzeugen.html"
ziel.write_text(html, encoding="utf-8")
print(f"{ziel} geschrieben")

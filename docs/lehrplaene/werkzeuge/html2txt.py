import sys, html.parser, re
SKIPCLS = ('sr-only', 'onlyScreenreader')
VOID = ('br', 'img', 'meta', 'link', 'input', 'hr')


class P(html.parser.HTMLParser):
    BLOCK = {'p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'tr', 'br', 'table'}

    def __init__(s):
        super().__init__(convert_charrefs=True)
        s.out = []
        s.stack = []
        s.skip = 0

    def handle_starttag(s, t, a):
        a = dict(a)
        c = a.get('class') or ''
        sk = t in ('script', 'style') or any(x in c.split() for x in SKIPCLS)
        if t not in VOID:
            s.stack.append((t, sk, c))
            if sk:
                s.skip += 1
        if s.skip:
            return
        if t in s.BLOCK:
            s.out.append('\n')
        if t in ('td', 'th'):
            s.out.append(' | ')
        if t in ('h1', 'h2', 'h3', 'h4', 'h5'):
            s.out.append('## [%s] ' % c.split()[0] if c else '## ')
        if t == 'span' and c.startswith('UeberschrG2'):
            s.out.append('\n## [UeberschrG2] ')
        if t == 'span' and c == 'Hoch':
            s.out.append('\x01')
        if t == 'img' and 'Dokumente' in (a.get('src') or ''):
            s.out.append('[Formelbild]')
        if t == 'div' and c.startswith('AufzaehlungE'):
            s.out.append('- ' * int(c[12]) if c[12:13].isdigit() else '- ')

    def handle_endtag(s, t):
        cls = ''
        for i in range(len(s.stack) - 1, -1, -1):
            if s.stack[i][0] == t:
                cls = s.stack[i][2]
                for (tt, sk, cc) in s.stack[i:]:
                    if sk:
                        s.skip -= 1
                del s.stack[i:]
                break
        if s.skip:
            return
        if t == 'span' and cls == 'Hoch':
            s.out.append('\x02')
        if t in s.BLOCK:
            s.out.append('\n')

    def handle_data(s, d):
        if not s.skip:
            s.out.append(d)


p = P()
p.feed(open(sys.argv[1], encoding='utf-8', errors='replace').read())
t = ''.join(p.out)
t = re.sub(r'[ \t\xa0]+', ' ', t)
t = re.sub(r'\n\s*\n+', '\n', t)
open(sys.argv[2], 'w').write(t)

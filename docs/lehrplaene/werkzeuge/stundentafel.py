"""Liest aus der Stundentafel einer Anlage die nummerierten Unterrichtsgegenstaende (Nummer, Name)."""
import re
from common import clean

ENDE = re.compile(r'^## \[\w+\] (II\.|III\.) |ALLGEMEINES BILDUNGSZIEL|Allgemeines Bildungsziel|SCHULAUTONOME LEHRPLANBESTIMMUNGEN|Schulautonome Lehrplanbestimmungen')
NUM = re.compile(r'^(\d+[a-z]?(?:\.\d+)*[a-z]?(?:\.[a-z])?)\.?$')
STD = re.compile(r'^(\d+(?:,\d+)?|-|–|\(\d+\)|\d+\*?)$')


def gegenstaende(L, a, b):
    s = None
    for i in range(a, b):
        if re.search(r'STUNDENTAFEL|Stundentafel', L[i]):
            s = i; break
    if s is None:
        return []
    e = b
    for i in range(s + 1, b):
        if ENDE.search(L[i]):
            e = i; break
    cells, cur = [], []
    for x in L[s + 1:e]:
        if x.strip() == '|':
            cells.append(clean(' '.join(cur))); cur = []
        else:
            cur.append(x)
    cells.append(clean(' '.join(cur)))
    out = []
    stop = False
    for i in range(len(cells) - 2):
        c = cells[i]
        if re.match(r'^[B-F]\. ?(Pflichtpraktikum|Freigegenst|Unverbindliche|Förderunterricht|Deutschförder)', c):
            break
        m = NUM.match(c)
        if m and cells[i + 1] and re.match(r'^[A-ZÄÖÜ„]', cells[i + 1]) and STD.match(cells[i + 2] or 'x'):
            std = []
            for c2 in cells[i + 2:i + 2 + 5]:
                mm = re.match(r'^\(?(\d+(?:,\d+)?)', c2 or '')
                std.append(float(mm.group(1).replace(',', '.')) if mm else (0.0 if c2 in ('-', '–', '0') else None))
            out.append((m.group(1), re.sub(r'\s*\d+$', '', cells[i + 1]).strip(), std))
    return out

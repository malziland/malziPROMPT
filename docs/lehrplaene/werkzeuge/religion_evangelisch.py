"""Religion: evangelischer Lehrplan (BGBl. II Nr. 395/2019) und die älteren Bekanntmachungen mit gleichem Text (zu gen_religion.py)."""
from religion_ziele import ziel_schulstufe, ziel_klasse, ziel_jahrgang
from religion_kern import erfassen, EVANG


# Evangelisch, BGBl. II Nr. 395/2019 (20010867) und die vier älteren Bekanntmachungen mit wortgleichem Lehrplantext
EVANG_CFG = {
    'VS': dict(ziel=ziel_schulstufe()),
    'MS': dict(ziel=ziel_klasse('Mittelschule', 4), gilt_fuer=None),
    'AHS': dict(ziel=ziel_klasse('AHS', 4)),
    'BMHS': dict(ziel=ziel_jahrgang('Berufsbildende mittlere und höhere Schule')),
    'PAED': dict(ziel=ziel_jahrgang('Berufsbildende mittlere und höhere Schule')),
}
for lab, art in (('Anlage 1', 'VS'), ('Anlage 2', 'MS'), ('Anlage 3', 'AHS'), ('Anlage 4', 'BMHS'), ('Anlage 5', 'PAED')):
    erfassen('20010867', EVANG, lab, {k: v for k, v in EVANG_CFG[art].items() if v is not None})
GLEICH = 'Lehrplantext wortgleich mit Anlage %s der Bekanntmachung BGBl. II Nr. 395/2019 (Gesetzesnummer 20010867).'
for gnr, lab, art, n in (('20001986', 'Anlage', 'MS', 2), ('20001732', 'Anlage', 'MS', 2), ('20009660', 'Anlage', 'AHS', 3),
                         ('20006276', 'Anlage 1', 'BMHS', 4), ('20006276', 'Anlage 2', 'PAED', 5)):
    cfg = {k: v for k, v in EVANG_CFG[art].items() if v is not None}
    cfg['hinweis'] = GLEICH % n
    cfg['extra'] = {'gleichlautend_mit': '20010867 Anlage %d' % n}
    erfassen(gnr, EVANG, lab, cfg)

# -*- coding: utf-8 -*-
"""Смайлы для чата, почты и форума.

Папки pic/smiles в сборке не было вовсе, поэтому набор рисуем сами:
золотые кружки в цветах интерфейса. Всё строится в четырёхкратном
размере и ужимается, чтобы края остались мягкими.

Запуск:  python3 theme/g/smaily.py
"""
import os
from PIL import Image, ImageDraw

K = 4                      # во сколько раз рисуем крупнее
N = 22                     # итоговая сторона в точках
OUT = '/home/user/lin2/pic/smiles/'

LICO_SV = (0xff, 0xe9, 0x9a)
LICO    = (0xf5, 0xbe, 0x33)
LICO_TM = (0xb5, 0x79, 0x0d)
KANT    = (0x3b, 0x2d, 0x18)
CHERTY  = (0x2a, 0x20, 0x11)
KRASN   = (0xc0, 0x30, 0x1a)
KRASN_SV= (0xff, 0x6a, 0x44)
SINIJ   = (0x6c, 0xa8, 0xd8)
BELYJ   = (0xff, 0xff, 0xff)


def holst():
    img = Image.new('RGBA', (N * K, N * K), (0, 0, 0, 0))
    return img, ImageDraw.Draw(img)


def sdat(img, imya):
    os.makedirs(OUT, exist_ok=True)
    img.resize((N, N), Image.LANCZOS).save(OUT + imya + '.png')


def krug(d, cvet_sv, cvet, cvet_tm, kant=KANT):
    """Лицо: тёмный кант, заливка и блик сверху."""
    p = 2 * K
    d.ellipse([p - K, p - K, N * K - p + K, N * K - p + K], fill=kant)
    d.ellipse([p, p, N * K - p, N * K - p], fill=cvet)
    # низ потемнее
    d.pieslice([p, p, N * K - p, N * K - p], 20, 160, fill=cvet_tm)
    d.ellipse([p, p, N * K - p, N * K - p], outline=None)
    # блик
    d.ellipse([p + 2 * K, p + 1 * K, p + 7 * K, p + 5 * K], fill=cvet_sv)
    # мягкая заливка середины
    d.ellipse([p + 1 * K, p + 4 * K, N * K - p - 1 * K, N * K - p - 2 * K], fill=cvet)
    d.ellipse([p + 2 * K, p + 1 * K, p + 7 * K, p + 5 * K], fill=cvet_sv)


def glaza(d, forma='tochka', sdvig=0):
    lx, px, y = 7 * K, 14 * K, 9 * K + sdvig
    if forma == 'tochka':
        for x in (lx, px):
            d.ellipse([x - 1.6 * K, y - 2 * K, x + 1.6 * K, y + 2 * K], fill=CHERTY)
    elif forma == 'shchelka':
        for x in (lx, px):
            d.line([x - 2 * K, y, x + 2 * K, y], fill=CHERTY, width=int(1.4 * K))
    elif forma == 'krest':
        for x in (lx, px):
            d.line([x - 2 * K, y - 2 * K, x + 2 * K, y + 2 * K], fill=CHERTY, width=int(1.2 * K))
            d.line([x - 2 * K, y + 2 * K, x + 2 * K, y - 2 * K], fill=CHERTY, width=int(1.2 * K))
    elif forma == 'podmig':
        # прищуренный глаз рисуем дугой - так подмигивание читается
        d.arc([lx - 2.6 * K, y - 2.6 * K, lx + 2.6 * K, y + 1.6 * K], 200, 340,
              fill=CHERTY, width=int(1.5 * K))
        d.ellipse([px - 1.8 * K, y - 2.2 * K, px + 1.8 * K, y + 2.2 * K], fill=CHERTY)
    elif forma == 'shirokie':
        for x in (lx, px):
            d.ellipse([x - 2.4 * K, y - 2.8 * K, x + 2.4 * K, y + 2.8 * K], fill=BELYJ)
            d.ellipse([x - 1.2 * K, y - 1.4 * K, x + 1.2 * K, y + 1.6 * K], fill=CHERTY)
    elif forma == 'zlye':
        for x, zn in ((lx, 1), (px, -1)):
            d.ellipse([x - 1.6 * K, y - 1.4 * K, x + 1.6 * K, y + 2.4 * K], fill=CHERTY)
            d.line([x - 2.4 * K * zn, y - 3.4 * K, x + 2.4 * K * zn, y - 1.4 * K],
                   fill=CHERTY, width=int(1.4 * K))


def rot(d, forma='ulybka'):
    sx, sy = 11 * K, 14 * K
    if forma == 'ulybka':
        d.arc([sx - 5 * K, sy - 4 * K, sx + 5 * K, sy + 3 * K], 20, 160,
              fill=CHERTY, width=int(1.5 * K))
    elif forma == 'smeh':
        d.pieslice([sx - 5 * K, sy - 5 * K, sx + 5 * K, sy + 4 * K], 15, 165, fill=CHERTY)
        d.pieslice([sx - 3.4 * K, sy + 1.2 * K, sx + 3.4 * K, sy + 4.4 * K], 0, 180, fill=KRASN_SV)
    elif forma == 'grust':
        d.arc([sx - 5 * K, sy, sx + 5 * K, sy + 7 * K], 200, 340,
              fill=CHERTY, width=int(1.5 * K))
    elif forma == 'rovno':
        d.line([sx - 4 * K, sy + 1 * K, sx + 4 * K, sy + 1 * K], fill=CHERTY, width=int(1.4 * K))
    elif forma == 'o':
        d.ellipse([sx - 2.6 * K, sy - 2 * K, sx + 2.6 * K, sy + 4 * K], fill=CHERTY)
    elif forma == 'yazyk':
        d.arc([sx - 5 * K, sy - 4 * K, sx + 5 * K, sy + 3 * K], 20, 160,
              fill=CHERTY, width=int(1.5 * K))
        d.pieslice([sx - 2.4 * K, sy, sx + 2.4 * K, sy + 5 * K], 0, 180, fill=KRASN_SV)


def prostoj(imya, glaz, rt, lico=(LICO_SV, LICO, LICO_TM)):
    img, d = holst()
    krug(d, *lico)
    glaza(d, glaz)
    rot(d, rt)
    sdat(img, imya)


def sleza(imya):
    img, d = holst()
    krug(d, LICO_SV, LICO, LICO_TM)
    glaza(d, 'shchelka')
    rot(d, 'grust')
    d.ellipse([6 * K, 11 * K, 8.4 * K, 16 * K], fill=SINIJ)
    sdat(img, imya)


def serdce(imya):
    img, d = holst()
    p = 3 * K
    v = N * K - p
    d.ellipse([p, p + 1 * K, (N * K) / 2 + 1 * K, v - 6 * K], fill=KRASN)
    d.ellipse([(N * K) / 2 - 1 * K, p + 1 * K, v, v - 6 * K], fill=KRASN)
    d.polygon([(p + 0.4 * K, p + 7 * K), (v - 0.4 * K, p + 7 * K), ((N * K) / 2, v)], fill=KRASN)
    d.ellipse([p + 2 * K, p + 2.6 * K, p + 6 * K, p + 6 * K], fill=KRASN_SV)
    sdat(img, imya)


def kubok(imya):
    """Золотой кубок - для поздравлений в чате."""
    img, d = holst()
    d.polygon([(5 * K, 4 * K), (17 * K, 4 * K), (14 * K, 12 * K), (8 * K, 12 * K)], fill=LICO)
    d.polygon([(6 * K, 5 * K), (10 * K, 5 * K), (9 * K, 10 * K)], fill=LICO_SV)
    d.rectangle([10 * K, 12 * K, 12 * K, 16 * K], fill=LICO_TM)
    d.rectangle([7 * K, 16 * K, 15 * K, 18 * K], fill=LICO)
    d.arc([2 * K, 4 * K, 7 * K, 10 * K], 90, 270, fill=LICO_TM, width=int(1.2 * K))
    d.arc([15 * K, 4 * K, 20 * K, 10 * K], 270, 90, fill=LICO_TM, width=int(1.2 * K))
    sdat(img, imya)


def mech(imya):
    img, d = holst()
    d.polygon([(11 * K, 2 * K), (13 * K, 5 * K), (13 * K, 14 * K), (9 * K, 14 * K), (9 * K, 5 * K)],
              fill=(0xc9, 0xd2, 0xdb))
    d.polygon([(11 * K, 2 * K), (12 * K, 5 * K), (12 * K, 14 * K), (11 * K, 14 * K)],
              fill=(0xf2, 0xf6, 0xfa))
    d.rectangle([5 * K, 14 * K, 17 * K, 16 * K], fill=LICO_TM)
    d.rectangle([10 * K, 16 * K, 12 * K, 20 * K], fill=KANT)
    sdat(img, imya)


if __name__ == '__main__':
    prostoj('ulybka', 'tochka',   'ulybka')
    prostoj('smeh',   'shchelka', 'smeh')
    prostoj('grust',  'tochka',   'grust')
    prostoj('zloj',   'zlye',     'rovno')
    prostoj('podmig', 'podmig',   'ulybka')
    prostoj('udiv',   'shirokie', 'o')
    prostoj('yazyk',  'shchelka', 'yazyk')
    prostoj('spokoj', 'tochka',   'rovno')
    prostoj('son',    'shchelka', 'rovno')
    prostoj('ustal',  'krest',    'grust')
    sleza('plach')
    serdce('serdce')
    kubok('kubok')
    mech('mech')
    print('смайлов нарисовано:', len(os.listdir(OUT)))

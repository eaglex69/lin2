# -*- coding: utf-8 -*-
"""Детали верхней панели игрока по присланному макету.

Рисует четыре картинки в theme/g:
  hud_koltso.png  - тёмная оправа портрета с синими камнями;
  hud_uroven.png  - зубчатый значок под номер уровня;
  hud_plus.png    - шестигранная кнопка "+" у каждой валюты;
  hud_udacha.png  - монета удачи (Coin of Luck).

Всё рисуется в четырёхкратном размере и ужимается - так края выходят
гладкими без отдельной обводки. Запуск:  python3 theme/g/shapka.py
"""

import os
from PIL import Image, ImageDraw, ImageFilter

K = 4                                   # во сколько раз рисуем крупнее
TUT = os.path.dirname(os.path.abspath(__file__))


def holst(storona):
    im = Image.new('RGBA', (storona * K, storona * K), (0, 0, 0, 0))
    return im, ImageDraw.Draw(im)


def sohrani(im, imya, storona):
    im = im.resize((storona, storona), Image.LANCZOS)
    im.save(os.path.join(TUT, imya))
    print(imya, im.size)


def kamen(d, x, y, r, svet=(120, 200, 255), ten=(26, 60, 120)):
    """Синий камень-ромб."""
    d.polygon([(x, y - r), (x + r, y), (x, y + r), (x - r, y)], fill=ten)
    d.polygon([(x, y - r), (x + int(r * 0.55), y - int(r * 0.1)),
               (x, y + int(r * 0.35)), (x - int(r * 0.55), y - int(r * 0.1))], fill=svet)
    d.polygon([(x, y - r), (x + int(r * 0.3), y - int(r * 0.45)),
               (x, y - int(r * 0.15)), (x - int(r * 0.3), y - int(r * 0.45))],
              fill=(226, 245, 255))


# ---------------------------------------------------------------- оправа
def koltso(storona=96):
    im, d = holst(storona)
    c = storona * K / 2.0
    vnesh = c - 1.5 * K
    tolsh = 11.0 * K                    # толщина обода

    # тень под оправой
    d.ellipse([c - vnesh, c - vnesh, c + vnesh, c + vnesh], fill=(10, 10, 12, 220))

    # обод заливаем сплошняком: кольцо за кольцом, цвет идёт
    # тёмный - светлый - тёмный, получается круглый скос металла
    sloi = [(0.00, (26, 26, 31)), (0.16, (74, 76, 86)), (0.34, (132, 134, 146)),
            (0.52, (96, 98, 110)), (0.74, (52, 53, 62)), (1.00, (24, 24, 29))]
    shagov = int(tolsh)
    for i in range(shagov + 1):
        t = i / float(shagov)
        for j in range(len(sloi) - 1):
            if sloi[j][0] <= t <= sloi[j + 1][0]:
                a, b = sloi[j], sloi[j + 1]
                k = (t - a[0]) / max(1e-6, b[0] - a[0])
                cvet = tuple(int(a[1][n] + (b[1][n] - a[1][n]) * k) for n in range(3))
                break
        r = vnesh - i
        d.ellipse([c - r, c - r, c + r, c + r], fill=cvet + (255,))

    # блик сверху слева - по самому ободу
    blik = Image.new('RGBA', im.size, (0, 0, 0, 0))
    bd = ImageDraw.Draw(blik)
    bd.arc([c - vnesh + tolsh * 0.45, c - vnesh + tolsh * 0.45,
            c + vnesh - tolsh * 0.45, c + vnesh - tolsh * 0.45],
           start=190, end=305, fill=(255, 255, 255, 150), width=int(tolsh * 0.42))
    im.alpha_composite(blik.filter(ImageFilter.GaussianBlur(1.8 * K)))

    # внутреннее отверстие - прозрачное, туда встанет портрет
    dyra = vnesh - tolsh
    otv = Image.new('RGBA', im.size, (0, 0, 0, 0))
    ImageDraw.Draw(otv).ellipse([c - dyra, c - dyra, c + dyra, c + dyra],
                                fill=(255, 255, 255, 255))
    im.paste((0, 0, 0, 0), (0, 0), otv)
    d.ellipse([c - dyra, c - dyra, c + dyra, c + dyra], outline=(14, 14, 18, 255),
              width=int(1.6 * K))

    # камни: маленький сверху, крупный снизу
    kamen(d, c, c - vnesh + tolsh * 0.5, 4.2 * K)
    kamen(d, c, c + vnesh - tolsh * 0.5, 6.4 * K)
    sohrani(im, 'hud_koltso.png', storona)


# --------------------------------------------------------- значок уровня
def uroven(storona=48):
    im, d = holst(storona)
    c = storona * K / 2.0
    r = c - 2 * K
    zub = 14                             # зубцы по кругу
    import math
    tochki = []
    for i in range(zub * 2):
        ug = math.pi * 2 * i / (zub * 2) - math.pi / 2
        rr = r if i % 2 == 0 else r * 0.80
        tochki.append((c + rr * math.cos(ug), c + rr * math.sin(ug)))
    d.polygon(tochki, fill=(62, 62, 72, 255))
    d.polygon(tochki, outline=(158, 160, 172, 255), width=int(1.2 * K))

    vn = r * 0.74
    d.ellipse([c - vn, c - vn, c + vn, c + vn], fill=(26, 26, 33, 255),
              outline=(146, 148, 162, 255), width=int(1.8 * K))
    blik = Image.new('RGBA', im.size, (0, 0, 0, 0))
    ImageDraw.Draw(blik).arc([c - vn, c - vn, c + vn, c + vn], 200, 330,
                             fill=(255, 255, 255, 90), width=int(2 * K))
    im.alpha_composite(blik.filter(ImageFilter.GaussianBlur(1.2 * K)))
    sohrani(im, 'hud_uroven.png', storona)


# ------------------------------------------------------------ кнопка "+"
def plus(storona=36):
    import math
    im, d = holst(storona)
    c = storona * K / 2.0
    r = c - 1.5 * K
    shest = [(c + r * math.cos(math.pi / 3 * i), c + r * math.sin(math.pi / 3 * i))
             for i in range(6)]
    d.polygon(shest, fill=(214, 176, 60, 255))           # золотая кромка

    r2 = r - 2.2 * K
    vnut = [(c + r2 * math.cos(math.pi / 3 * i), c + r2 * math.sin(math.pi / 3 * i))
            for i in range(6)]
    d.polygon(vnut, fill=(126, 36, 148, 255))            # сиреневая середина
    verh = Image.new('RGBA', im.size, (0, 0, 0, 0))
    vd = ImageDraw.Draw(verh)
    vd.polygon(vnut, fill=(188, 70, 206, 255))
    vd.rectangle([0, c, im.size[0], im.size[1]], fill=(0, 0, 0, 0))
    im.alpha_composite(verh.filter(ImageFilter.GaussianBlur(1.0 * K)))

    # сам плюс
    tol = 2.6 * K
    dl = r2 * 0.62
    d.rectangle([c - dl, c - tol / 2, c + dl, c + tol / 2], fill=(255, 226, 96, 255))
    d.rectangle([c - tol / 2, c - dl, c + tol / 2, c + dl], fill=(255, 226, 96, 255))
    sohrani(im, 'hud_plus.png', storona)


# --------------------------------------------------------- монета удачи
def udacha(storona=32):
    im, d = holst(storona)
    c = storona * K / 2.0
    r = c - 1.2 * K
    d.ellipse([c - r, c - r, c + r, c + r], fill=(118, 124, 134, 255))
    r1 = r - 1.6 * K
    for i in range(int(r1)):
        t = i / float(r1)
        cvet = (int(236 - 96 * t), int(240 - 96 * t), int(246 - 92 * t))
        d.ellipse([c - r1 + i * 0.5, c - r1 + i * 0.5, c + r1 - i * 0.5, c + r1 - i * 0.5],
                  outline=cvet + (255,))
    r2 = r1 * 0.80
    d.ellipse([c - r2, c - r2, c + r2, c + r2], fill=(222, 228, 236, 255),
              outline=(150, 156, 166, 255), width=int(1.2 * K))

    # клевер: четыре лепестка-сердечка и стебель
    lep = r2 * 0.52
    d.line([c + lep * 0.30, c + lep * 0.30, c + lep * 1.05, c + lep * 1.15],
           fill=(34, 112, 42, 255), width=int(2.0 * K))
    for dx, dy in ((-1, -1), (1, -1), (1, 1), (-1, 1)):
        x = c + dx * lep * 0.50
        y = c + dy * lep * 0.50
        d.ellipse([x - lep * 0.62, y - lep * 0.62, x + lep * 0.62, y + lep * 0.62],
                  fill=(62, 186, 74, 255), outline=(26, 96, 36, 255), width=int(0.9 * K))
    d.ellipse([c - lep * 0.30, c - lep * 0.30, c + lep * 0.30, c + lep * 0.30],
              fill=(46, 150, 56, 255))
    blik = Image.new('RGBA', im.size, (0, 0, 0, 0))
    ImageDraw.Draw(blik).ellipse([c - r1 * 0.72, c - r1 * 0.86, c + r1 * 0.1, c - r1 * 0.2],
                                 fill=(255, 255, 255, 120))
    im.alpha_composite(blik.filter(ImageFilter.GaussianBlur(1.6 * K)))
    sohrani(im, 'hud_udacha.png', storona)


if __name__ == '__main__':
    koltso()
    uroven()
    plus()
    udacha()
    print('готово')

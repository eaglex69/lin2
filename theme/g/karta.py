# -*- coding: utf-8 -*-
"""Из присланной картинки карточки наград убираем только написанное внутри.

Сам рисунок не трогаем: корона с трубами, синяя лента, деревянная рамка,
побеги, звезда, круглые кнопки со стрелками и заклёпки остаются как были.
Стирается только содержимое листа: надписи YOU WIN, 3500, BEST: 20548,
значки монеты и самоцвета вместе с подписями x100 и x35 и полупрозрачная
плашка под ними. Освободившееся место заращивается: сначала поперечная и
продольная протяжка краёв дырки (патч Кунса), потом уравнение Лапласа -
так заплатка сходится с пергаментом и лентой без шва.

Дальше картинка режется на три полосы:
  pob_verh.png     - 0..266   корона, лента, верх листа (высота постоянная)
  pob_seredina.png - 266..300 чистая полоса без украшений, тянется по высоте
  pob_niz.png      - 300..447 низ листа, рамка и кнопки (высота постоянная)
Средняя полоска растягивается по вертикали, поэтому карточка подстраивается
под любое число строк с наградами, а углы и корона не искажаются.
"""
import os
import numpy as np
from PIL import Image, ImageFilter

ISTOK = '/tmp/arena-coding-uploads/2026-12-01_14-32-56-no-bg-preview (carve.photos).png'
PAPKA = '/home/user/lin2/theme/g/'

# что стираем: прямоугольники в координатах исходной картинки
STERET = [
    (116, 103, 327, 159),   # YOU WIN на ленте
    (187, 177, 314, 241),   # число 3500
    (138, 227, 316, 272),   # BEST: 20548
    (104, 272, 344, 348),   # плашка, монета, самоцвет, x100 и x35
]
# что стираем ради чистой заплатки, но потом возвращаем на место
VERNUT = [
    (130, 176, 188, 240),   # звезда слева от числа опыта
]
# линии разреза
REZ_A, REZ_B = 266, 300


def protyazhka(sl, dyra):
    """Патч Кунса: среднее поперечной и продольной протяжки краёв."""
    h, w = dyra.shape
    gor = sl.copy()
    for y in range(h):
        d = dyra[y]
        if d.any() and (~d).any():
            xs = np.arange(w)
            gor[y, d] = np.interp(xs[d], xs[~d], sl[y, ~d])
        elif d.any():
            gor[y, d] = np.nanmean(sl[~dyra]) if (~dyra).any() else 0.0
    ver = sl.copy()
    for x in range(w):
        d = dyra[:, x]
        if d.any() and (~d).any():
            ys = np.arange(h)
            ver[d, x] = np.interp(ys[d], ys[~d], sl[~d, x])
        elif d.any():
            ver[d, x] = gor[d, x]
    out = sl.copy()
    out[dyra] = 0.5 * gor[dyra] + 0.5 * ver[dyra]
    return out


def laplas(sl, dyra, shagov=1400):
    out = sl.copy()
    for _ in range(shagov):
        s = np.zeros_like(out)
        s[1:, :] += out[:-1, :]
        s[:-1, :] += out[1:, :]
        s[:, 1:] += out[:, :-1]
        s[:, :-1] += out[:, 1:]
        n = np.zeros_like(out)
        n[1:, :] += 1
        n[:-1, :] += 1
        n[:, 1:] += 1
        n[:, :-1] += 1
        out[dyra] = (s / n)[dyra]
    return out


def main():
    im = Image.open(ISTOK).convert('RGBA')
    a = np.array(im)
    h, w = a.shape[:2]
    print('исходник', w, 'x', h)

    steret = np.zeros((h, w), dtype=bool)
    for x0, y0, x1, y1 in STERET:
        steret[y0:y1, x0:x1] = True
    vernut = np.zeros((h, w), dtype=bool)
    for x0, y0, x1, y1 in VERNUT:
        vernut[y0:y1, x0:x1] = True
    dyra = steret | vernut
    print('площадь заплатки', int(dyra.sum()), 'точек')

    out = a.astype(np.float64).copy()
    for k in range(3):
        sl = protyazhka(out[:, :, k], dyra)
        out[:, :, k] = laplas(sl, dyra)
    # альфу в дырке тоже выравниваем, чтобы не осталось полупрозрачных следов
    alf = protyazhka(out[:, :, 3], dyra)
    out[:, :, 3] = np.round(laplas(alf, dyra, 200))
    chisto = np.clip(out, 0, 255).astype(np.uint8)

    # возвращаем звезду: сама звезда плюс окружающий её чистый пергамент,
    # стык прячем мягким переходом в несколько точек
    perehod = np.zeros((h, w), dtype=np.float32)
    perehod[vernut] = 1.0
    perehod = np.array(Image.fromarray((perehod * 255).astype(np.uint8), 'L')
                       .filter(ImageFilter.GaussianBlur(2.4)), dtype=np.float32) / 255.0
    perehod = perehod[:, :, None]
    chisto = np.clip(chisto * (1 - perehod) + a.astype(np.float32) * perehod, 0, 255).astype(np.uint8)

    gotovo = Image.fromarray(chisto, 'RGBA')
    gotovo.save(PAPKA + 'pob_karta.png', optimize=True)

    gotovo.crop((0, 0, w, REZ_A)).save(PAPKA + 'pob_verh.png', optimize=True)
    gotovo.crop((0, REZ_A, w, REZ_B)).save(PAPKA + 'pob_seredina.png', optimize=True)
    gotovo.crop((0, REZ_B, w, h)).save(PAPKA + 'pob_niz.png', optimize=True)

    for imya in ('pob_karta.png', 'pob_verh.png', 'pob_seredina.png', 'pob_niz.png'):
        p = PAPKA + imya
        print('%-18s %4d x %4d  %6d байт' % ((imya,) + Image.open(p).size + (os.path.getsize(p),)))


if __name__ == '__main__':
    main()

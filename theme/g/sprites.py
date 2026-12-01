# -*- coding: utf-8 -*-
"""Набор элементов оформления под присланный мокап.

Рисуем процедурно, а не генератором картинок: нужны точные размеры,
аккуратные фаски и бесшовные текстуры под border-image.
"""
import numpy as np
from PIL import Image, ImageDraw, ImageFilter

K = 4  # рисуем в 4 раза крупнее и ужимаем - так края получаются гладкими
OUT = '/home/user/lin2/theme/g/'

# --- палитра, снятая пипеткой с мокапа ---
FON       = (0x26, 0x28, 0x2c)   # холодный графит, фон страницы
KAMEN     = (0x3a, 0x36, 0x2c)   # тёплый камень панели
KAMEN_LT  = (0x4b, 0x46, 0x40)   # светлая грань камня
KAMEN_DK  = (0x2a, 0x26, 0x20)
NUTRO     = (0x19, 0x17, 0x13)   # почти чёрное нутро ячеек и полей
METALL    = (0x2d, 0x28, 0x21)
BRONZA    = (0x7a, 0x62, 0x43)
BRONZA_LT = (0xa8, 0x8a, 0x5e)
KRAS_LT   = (0xa8, 0x32, 0x1c)
KRAS      = (0x78, 0x16, 0x04)
KRAS_DK   = (0x4e, 0x10, 0x06)
BLIK      = (0x6d, 0x5a, 0x4b)   # светлая верхняя кромка кнопки


def shum(w, h, seed, mash=0.5):
    """Бесшовный шум: фильтруем белый шум в частотной области,
    поэтому он периодичен и тайлится без швов."""
    rng = np.random.default_rng(seed)
    f = np.fft.fft2(rng.normal(size=(h, w)))
    fy = np.fft.fftfreq(h)[:, None]
    fx = np.fft.fftfreq(w)[None, :]
    r = np.sqrt(fx ** 2 + fy ** 2)
    r[0, 0] = 1e-6
    f *= 1.0 / (r ** 1.1)
    a = np.real(np.fft.ifft2(f))
    a = (a - a.mean()) / (a.std() + 1e-9)
    return np.clip(0.5 + a * mash * 0.5, 0, 1)


def kamen_tile(w, h, cvet, seed=7, sila=0.30, zerno=0.055):
    """Текстура камня: крупные пятна + мелкое зерно."""
    krup = shum(w, h, seed, 0.9)
    melk = shum(w, h, seed + 101, 1.0)
    t = krup * (1 - zerno) + melk * zerno
    t = (t - 0.5) * sila + 1.0
    base = np.array(cvet, dtype=float)[None, None, :]
    img = np.clip(base * t[:, :, None], 0, 255).astype(np.uint8)
    return Image.fromarray(img, 'RGB')


def vert_grad(w, h, stops):
    """Вертикальный градиент по опорным точкам [(поз 0..1, цвет)]."""
    g = Image.new('RGB', (1, h))
    px = g.load()
    for y in range(h):
        t = y / max(1, h - 1)
        for i in range(len(stops) - 1):
            p0, c0 = stops[i]
            p1, c1 = stops[i + 1]
            if p0 <= t <= p1:
                k = 0 if p1 == p0 else (t - p0) / (p1 - p0)
                px[0, y] = tuple(int(c0[j] + (c1[j] - c0[j]) * k) for j in range(3))
                break
        else:
            px[0, y] = stops[-1][1]
    return g.resize((w, h))


def maska_rr(w, h, r, otstup=0):
    m = Image.new('L', (w, h), 0)
    ImageDraw.Draw(m).rounded_rectangle(
        [otstup, otstup, w - 1 - otstup, h - 1 - otstup], radius=r, fill=255)
    return m


def kontur(w, h, r, tolsh, otstup=0):
    """Маска только обводки."""
    vne = maska_rr(w, h, r, otstup)
    vnu = maska_rr(w, h, max(0, r - tolsh), otstup + tolsh)
    return Image.fromarray(np.clip(np.array(vne).astype(int) - np.array(vnu).astype(int), 0, 255).astype(np.uint8), 'L')


def knopka(w, h, verh, seredina, niz, krom_v, krom_n, r=5):
    """Кнопка как на мокапе: тёмная заливка с градиентом,
    светлая верхняя кромка, тёмный контур, внутренняя фаска."""
    W, H, R = w * K, h * K, r * K
    hol = Image.new('RGB', (W, H), FON)
    zal = vert_grad(W, H, [(0.0, verh), (0.18, seredina), (0.55, niz),
                           (0.86, tuple(max(0, c - 12) for c in niz)), (1.0, seredina)])
    # лёгкая шероховатость, чтобы не выглядело пластиком
    zal = Image.composite(zal, kamen_tile(W, H, niz, 21, 0.10), Image.new('L', (W, H), 215))
    hol.paste(zal, (0, 0), maska_rr(W, H, R))
    sl = Image.new('RGB', (W, H))
    # внутренняя фаска: светлая сверху, тёмная снизу
    sl.paste(vert_grad(W, H, [(0.0, krom_v), (0.45, tuple(c // 2 for c in krom_v)), (1.0, krom_n)]), (0, 0))
    hol.paste(sl, (0, 0), kontur(W, H, R - K, K, K))
    # внешний контур - почти чёрный
    hol.paste(Image.new('RGB', (W, H), (0x16, 0x12, 0x0f)), (0, 0), kontur(W, H, R, K))
    return hol.resize((w, h), Image.LANCZOS)


def plashka(w, h, r=3):
    """Плашка заголовка: утопленная полоса с тонкой рамкой."""
    W, H, R = w * K, h * K, r * K
    hol = Image.new('RGB', (W, H), FON)
    zal = vert_grad(W, H, [(0.0, (0x20, 0x1e, 0x19)), (0.5, (0x2f, 0x2b, 0x24)), (1.0, (0x26, 0x23, 0x1d))])
    zal = Image.blend(zal, kamen_tile(W, H, (0x2b, 0x28, 0x21), 33, 0.22), 0.45)
    hol.paste(zal, (0, 0), maska_rr(W, H, R))
    hol.paste(Image.new('RGB', (W, H), (0x15, 0x13, 0x10)), (0, 0), kontur(W, H, R, K))
    hol.paste(vert_grad(W, H, [(0.0, (0x5c, 0x52, 0x40)), (0.5, (0x3a, 0x34, 0x2a)), (1.0, (0x4a, 0x42, 0x34))]),
              (0, 0), kontur(W, H, R - K, K, K))
    # бронзовые засечки по краям плашки
    d = ImageDraw.Draw(hol)
    for x in (int(H * 0.52), W - int(H * 0.52)):
        rr = int(H * 0.15)
        d.polygon([(x, H // 2 - rr), (x + rr, H // 2), (x, H // 2 + rr), (x - rr, H // 2)], fill=BRONZA)
    return hol.resize((w, h), Image.LANCZOS)


def pole(w, h, r=3):
    """Поле ввода: утопленное, тёмное нутро, светлая нижняя кромка."""
    W, H, R = w * K, h * K, r * K
    hol = Image.new('RGB', (W, H), FON)
    zal = vert_grad(W, H, [(0.0, (0x0f, 0x0e, 0x0b)), (0.35, NUTRO), (1.0, (0x1f, 0x1c, 0x17))])
    hol.paste(zal, (0, 0), maska_rr(W, H, R))
    hol.paste(Image.new('RGB', (W, H), (0x12, 0x10, 0x0d)), (0, 0), kontur(W, H, R, K))
    hol.paste(vert_grad(W, H, [(0.0, (0x0a, 0x09, 0x07)), (1.0, (0x55, 0x4c, 0x3c))]), (0, 0), kontur(W, H, R - K, K, K))
    return hol.resize((w, h), Image.LANCZOS)


def yacheika(w, h, r=4):
    """Ячейка инвентаря: тёмный квадрат с фаской, как в мокапе."""
    W, H, R = w * K, h * K, r * K
    hol = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    zal = vert_grad(W, H, [(0.0, (0x14, 0x12, 0x0f)), (0.5, NUTRO), (1.0, (0x22, 0x1f, 0x19))]).convert('RGBA')
    hol.paste(zal, (0, 0), maska_rr(W, H, R))
    ob = Image.new('RGBA', (W, H), (0x3e, 0x38, 0x2d, 255))
    hol.paste(ob, (0, 0), kontur(W, H, R, K))
    hol.paste(Image.new('RGBA', (W, H), (0x0d, 0x0c, 0x0a, 255)), (0, 0), kontur(W, H, R - K, K, K))
    return hol.resize((w, h), Image.LANCZOS)


def ramka(size=64, sl=16, r=4):
    """Девятикусочная рамка панели: тёмный металл с бронзовой нитью
    и угловым ромбом - по мотивам углов из мокапа."""
    S, R = size * K, r * K
    hol = Image.new('RGBA', (S, S), (0, 0, 0, 0))
    pol = int(sl * K * 0.70)          # толщина металлической полосы
    # внешний корпус
    korp = kamen_tile(S, S, (0x35, 0x30, 0x27), 55, 0.26).convert('RGBA')
    hol.paste(korp, (0, 0), maska_rr(S, S, R))
    # вырезаем нутро, чтобы центр был прозрачным (его закроет фон панели)
    vnu = maska_rr(S - 2 * pol, S - 2 * pol, max(0, R - K), 0)
    hol.paste(Image.new('RGBA', (S - 2 * pol, S - 2 * pol), (0, 0, 0, 0)), (pol, pol), vnu)
    d = ImageDraw.Draw(hol)
    # контуры: снаружи чёрный, внутри бронзовая нить
    hol.paste(Image.new('RGBA', (S, S), (0x12, 0x10, 0x0d, 255)), (0, 0), kontur(S, S, R, K))
    hol.paste(Image.new('RGBA', (S, S), (0x57, 0x4c, 0x3a, 255)), (0, 0), kontur(S, S, R - K, K, K))
    vk = kontur(S - 2 * pol + 2 * K, S - 2 * pol + 2 * K, max(K, R - K), K)
    hol.paste(Image.new('RGBA', vk.size, (0x6b, 0x57, 0x3c, 255)), (pol - K, pol - K), vk)
    vk2 = kontur(S - 2 * pol, S - 2 * pol, max(K, R - 2 * K), K)
    hol.paste(Image.new('RGBA', vk2.size, (0x0d, 0x0c, 0x0a, 255)), (pol, pol), vk2)
    # угловые накладки с ромбом
    u = int(sl * K * 1.0)
    for (cx, cy) in ((0, 0), (S, 0), (0, S), (S, S)):
        x0, y0 = min(cx, S - u), min(cy, S - u)
        x0 = 0 if cx == 0 else S - u
        y0 = 0 if cy == 0 else S - u
        nak = Image.new('RGBA', (u, u), (0, 0, 0, 0))
        nd = ImageDraw.Draw(nak)
        nd.rounded_rectangle([0, 0, u - 1, u - 1], radius=R, fill=(0x3f, 0x39, 0x2e, 255))
        nd.rounded_rectangle([0, 0, u - 1, u - 1], radius=R, outline=(0x12, 0x10, 0x0d, 255), width=K)
        c = u // 2
        rr = int(u * 0.26)
        nd.polygon([(c, c - rr), (c + rr, c), (c, c + rr), (c - rr, c)], fill=BRONZA)
        nd.polygon([(c, c - rr // 2), (c + rr // 2, c), (c, c + rr // 2), (c - rr // 2, c)], fill=BRONZA_LT)
        hol.alpha_composite(nak, (x0, y0))
    return hol.resize((size, size), Image.LANCZOS)


def medalon(d=84):
    """Круглая оправа под портрет - медальон из шапки мокапа."""
    D = d * K
    hol = Image.new('RGBA', (D, D), (0, 0, 0, 0))
    dr = ImageDraw.Draw(hol)
    dr.ellipse([0, 0, D - 1, D - 1], fill=(0x20, 0x1d, 0x18, 255))
    kol = kamen_tile(D, D, (0x47, 0x3f, 0x31), 71, 0.30).convert('RGBA')
    m = Image.new('L', (D, D), 0)
    ImageDraw.Draw(m).ellipse([0, 0, D - 1, D - 1], fill=255)
    ImageDraw.Draw(m).ellipse([int(D * .11), int(D * .11), int(D * .89), int(D * .89)], fill=0)
    hol.paste(kol, (0, 0), m)
    dr.ellipse([0, 0, D - 1, D - 1], outline=(0x12, 0x10, 0x0d, 255), width=K)
    dr.ellipse([int(D * .105), int(D * .105), int(D * .895), int(D * .895)], outline=(0x6b, 0x57, 0x3c, 255), width=K)
    for ug in (0, 90, 180, 270):
        import math
        a = math.radians(ug)
        cx, cy = D / 2 + math.cos(a) * D * .445, D / 2 + math.sin(a) * D * .445
        rr = D * .055
        dr.polygon([(cx, cy - rr), (cx + rr, cy), (cx, cy + rr), (cx - rr, cy)], fill=BRONZA_LT)
    return hol.resize((d, d), Image.LANCZOS)


def polosa(w=8, h=14):
    """Тайл металлической перекладины для <hr> и разделителей."""
    W, H = w * K, h * K
    g = vert_grad(W, H, [(0.0, (0x16, 0x14, 0x11)), (0.14, (0x4e, 0x46, 0x38)),
                         (0.5, (0x2c, 0x28, 0x21)), (0.86, (0x3c, 0x35, 0x2b)), (1.0, (0x14, 0x12, 0x0f))])
    g = Image.blend(g, kamen_tile(W, H, (0x31, 0x2c, 0x24), 91, 0.18), 0.35)
    return g.resize((w, h), Image.LANCZOS)


if __name__ == '__main__':
    zapis = []

    def sohr(im, imya, p=False):
        if p:
            im = im.convert('P', palette=Image.ADAPTIVE, colors=128)
        im.save(OUT + imya, optimize=True)
        import os
        zapis.append('%-14s %-9s %6d Б' % (imya, '%dx%d' % im.size, os.path.getsize(OUT + imya)))

    # фон панели - бесшовная плитка камня
    sohr(kamen_tile(56, 56, (0x2d, 0x29, 0x22), 7, 0.17), 'panel.png', True)
    # кнопки: красная (основная, как LOGIN/ACCEPT) и каменная (как DECLINE)
    sohr(knopka(103, 24, KRAS_LT, KRAS, KRAS_DK, BLIK, (0x2a, 0x10, 0x08)), 'btn_sell.png')
    sohr(knopka(102, 24, (0xd0, 0x44, 0x22), (0xa8, 0x2a, 0x12), (0x74, 0x17, 0x07),
                (0x8a, 0x6e, 0x58), (0x30, 0x12, 0x09)), 'btn_buy.png')
    sohr(knopka(103, 24, (0x50, 0x49, 0x3c), (0x3b, 0x36, 0x2c), (0x2a, 0x26, 0x1f),
                (0x6a, 0x60, 0x4c), (0x1c, 0x19, 0x14)), 'btn_stone.png')
    sohr(plashka(320, 48), 'plaque.png', True)
    sohr(pole(350, 38), 'field.png')
    sohr(yacheika(62, 60), 'slot.png')
    sohr(ramka(64, 16), 'frame.png')   # 16 - ровно та нарезка, что в CSS
    sohr(medalon(84), 'medal.png')
    sohr(polosa(8, 14), 'bar.png')
    print('\n'.join(zapis))

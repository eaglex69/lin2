# -*- coding: utf-8 -*-
"""Детали интерфейса: шапка с полосами, плитки города, нижние кнопки.

Всё рисуется процедурно в четырёхкратном размере и ужимается.
Ни одного символа-картинки в разметке не остаётся: каждый значок -
обычный png.
"""
import math
import os
import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageChops

K = 4
OUT = '/home/user/lin2/theme/g/'

STAL_SV = (0xe4, 0xe9, 0xee)
STAL    = (0x9d, 0xa7, 0xb2)
STAL_TM = (0x5c, 0x65, 0x71)
STAL_NZ = (0x2b, 0x31, 0x39)
TEMA    = (0x1d, 0x1b, 0x17)
TEMA_SV = (0x3a, 0x36, 0x2c)
BRONZA    = (0x7a, 0x62, 0x43)
BRONZA_SV = (0xd2, 0xb4, 0x7c)
BRONZA_NZ = (0x3b, 0x2d, 0x18)
ZOL_SV = (0xff, 0xe9, 0x9a)
ZOL    = (0xf5, 0xbe, 0x33)
ZOL_TM = (0xb5, 0x79, 0x0d)
ZOL_NZ = (0x6d, 0x42, 0x04)
KRAS    = (0xc0, 0x30, 0x1a)
KRAS_SV = (0xff, 0x6a, 0x44)
ORANZH  = (0xe8, 0x8c, 0x1c)


def holst(w, h):
    return Image.new('RGBA', (w * K, h * K), (0, 0, 0, 0))


def sdat(img, w, h, imya):
    im = img.resize((w, h), Image.LANCZOS)
    im.save(OUT + imya, optimize=True)
    print('%-22s %3dx%-3d %6d байт' % (imya, w, h, os.path.getsize(OUT + imya)))
    return im


def grad(w, h, stops, gorizont=False):
    n = w if gorizont else h
    pol = np.zeros((n, 3), dtype=float)
    for i in range(n):
        t = i / max(1, n - 1)
        for j in range(len(stops) - 1):
            a, ca = stops[j]
            b, cb = stops[j + 1]
            if a <= t <= b:
                k = (t - a) / max(1e-9, b - a)
                pol[i] = [ca[q] + (cb[q] - ca[q]) * k for q in range(3)]
                break
        else:
            pol[i] = stops[-1][1]
    arr = np.repeat(pol[None, :, :], h, axis=0) if gorizont else np.repeat(pol[:, None, :], w, axis=1)
    return Image.fromarray(arr.astype(np.uint8), 'RGB')


def zalit(maska, stops, gorizont=False):
    w, h = maska.size
    g = grad(w, h, stops, gorizont).convert('RGBA')
    g.putalpha(maska)
    return g


def shum(w, h, seed, mash=0.5):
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


def tekstura(w, h, cvet, seed=3, sila=0.26):
    t = (shum(w, h, seed, 0.9) - 0.5) * sila + 1.0
    base = np.array(cvet, dtype=float)[None, None, :]
    return Image.fromarray(np.clip(base * t[:, :, None], 0, 255).astype(np.uint8), 'RGB')


def kant(maska, tolsh):
    mal = maska.filter(ImageFilter.MinFilter(tolsh * 2 + 1))
    return ImageChops.subtract(maska, mal)


# ======================================================================
#  ШАПКА БОЙЦА (третий макет)
# ======================================================================
def ramka_ava(n=88):
    """Стальная оправа портрета: восьмигранник с шипами и круглым окном."""
    img = holst(n, n)
    N = n * K
    d = ImageDraw.Draw(img)
    c = N / 2

    def vosmi(r, srez):
        p = []
        for i in range(8):
            a = math.pi / 8 + i * math.pi / 4
            rr = r if i % 2 == 0 else r * srez
            p.append((c + math.cos(a) * rr, c + math.sin(a) * rr))
        return p

    # шипы по диагоналям
    for i in range(4):
        a = math.pi / 4 + i * math.pi / 2
        dl = N * 0.50
        shir = 0.17
        d.polygon([(c + math.cos(a) * dl, c + math.sin(a) * dl),
                   (c + math.cos(a - shir) * N * 0.30, c + math.sin(a - shir) * N * 0.30),
                   (c + math.cos(a + shir) * N * 0.30, c + math.sin(a + shir) * N * 0.30)],
                  fill=STAL_TM + (255,), outline=STAL_NZ + (255,))

    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(vosmi(N * 0.47, 0.94), fill=255)
    img.alpha_composite(zalit(m, [(0, STAL_SV), (0.22, STAL), (0.62, STAL_TM), (1, STAL_NZ)]))
    kr = Image.new('RGBA', (N, N), STAL_NZ + (255,))
    kr.putalpha(kant(m, int(1.4 * K)))
    img.alpha_composite(kr)

    # внутреннее кольцо
    r2 = N * 0.355
    d.ellipse([c - r2, c - r2, c + r2, c + r2], fill=(0x14, 0x17, 0x1b, 255))
    d.ellipse([c - r2, c - r2, c + r2, c + r2], outline=STAL_SV + (255,), width=int(1.6 * K))
    r3 = N * 0.325
    d.ellipse([c - r3, c - r3, c + r3, c + r3], outline=STAL_NZ + (255,), width=int(1.2 * K))

    # заклёпки по сторонам
    for i in range(4):
        a = i * math.pi / 2
        px = c + math.cos(a) * N * 0.425
        py = c + math.sin(a) * N * 0.425
        rr = 2.6 * K
        d.ellipse([px - rr, py - rr, px + rr, py + rr], fill=STAL_NZ + (255,))
        d.ellipse([px - rr * 0.6, py - rr * 0.8, px + rr * 0.3, py + rr * 0.1], fill=STAL_SV + (255,))

    # дырка под портрет
    dyra = Image.new('L', (N, N), 255)
    ImageDraw.Draw(dyra).ellipse([c - N * 0.305, c - N * 0.305, c + N * 0.305, c + N * 0.305], fill=0)
    img.putalpha(Image.fromarray(np.minimum(np.array(img.getchannel('A')), np.array(dyra))))
    sdat(img, n, n, 'hud_ava.png')


def korpus_shkaly(size=48, sl=11):
    """Стальная оправа полос - девятью кусками, нутро точно по содержимому."""
    img = holst(size, size)
    W = size * K
    b = sl * K
    m = Image.new('L', (W, W), 0)
    ImageDraw.Draw(m).rounded_rectangle([0, 0, W - 1, W - 1], 4 * K, fill=255)
    img.alpha_composite(zalit(m, [(0, STAL_SV), (0.16, STAL), (0.48, STAL_TM), (0.54, STAL),
                                  (0.86, STAL_TM), (1, STAL_NZ)]))
    kr = Image.new('RGBA', (W, W), STAL_NZ + (255,))
    kr.putalpha(kant(m, int(1.2 * K)))
    img.alpha_composite(kr)
    # тёмная кромка вокруг окна
    vn = Image.new('L', (W, W), 0)
    ImageDraw.Draw(vn).rounded_rectangle([b - 3 * K, b - 3 * K, W - b + 3 * K, W - b + 3 * K],
                                         2 * K, fill=255)
    vnut = Image.new('L', (W, W), 0)
    ImageDraw.Draw(vnut).rounded_rectangle([b - 1 * K, b - 1 * K, W - b + 1 * K, W - b + 1 * K],
                                           1.5 * K, fill=255)
    kk = Image.new('RGBA', (W, W), (0x17, 0x1a, 0x1e, 255))
    kk.putalpha(ImageChops.subtract(vn, vnut))
    img.alpha_composite(kk)
    dyra = Image.new('L', (W, W), 255)
    ImageDraw.Draw(dyra).rounded_rectangle([b - 1 * K, b - 1 * K, W - b + 1 * K, W - b + 1 * K],
                                           1.5 * K, fill=0)
    img.putalpha(Image.fromarray(np.minimum(np.array(img.getchannel('A')), np.array(dyra))))
    sdat(img, size, size, 'hud_korpus.png')


def ostrie(w=24, h=44):
    """Остриё - украшение на правом конце полос."""
    img = holst(w, h)
    W, H = w * K, h * K
    d = ImageDraw.Draw(img)
    pts = [(0, H * 0.04), (W * 0.55, H * 0.30), (W, H * 0.5), (W * 0.55, H * 0.70), (0, H * 0.96),
           (W * 0.22, H * 0.5)]
    m = Image.new('L', (W, H), 0)
    ImageDraw.Draw(m).polygon(pts, fill=255)
    img.alpha_composite(zalit(m, [(0, STAL_SV), (0.3, STAL), (1, STAL_NZ)]))
    kr = Image.new('RGBA', (W, H), STAL_NZ + (255,))
    kr.putalpha(kant(m, int(1.2 * K)))
    img.alpha_composite(kr)
    d.line([(W * 0.12, H * 0.5), (W * 0.88, H * 0.5)], fill=STAL_SV + (200,), width=int(1.2 * K))
    sdat(img, w, h, 'hud_ostrie.png')


def zavitok(w=26, h=46):
    """Стальной завиток между портретом и полосами."""
    img = holst(w, h)
    W, H = w * K, h * K
    d = ImageDraw.Draw(img)
    pts = [(W * 0.10, 0), (W, H * 0.16), (W * 0.62, H * 0.5), (W, H * 0.84), (W * 0.10, H),
           (W * 0.42, H * 0.5)]
    m = Image.new('L', (W, H), 0)
    ImageDraw.Draw(m).polygon(pts, fill=255)
    img.alpha_composite(zalit(m, [(0, STAL_SV), (0.3, STAL), (1, STAL_NZ)]))
    kr = Image.new('RGBA', (W, H), STAL_NZ + (255,))
    kr.putalpha(kant(m, int(1.2 * K)))
    img.alpha_composite(kr)
    d.ellipse([W * 0.30, H * 0.42, W * 0.52, H * 0.58], fill=STAL_SV + (255,), outline=STAL_NZ + (255,))
    sdat(img, w, h, 'hud_zavitok.png')


# ======================================================================
#  ОБЩИЕ ЗНАЧКИ
# ======================================================================
def znachok(imya, risuj, n=32, svet=None):
    img = holst(n, n)
    N = n * K
    if svet:
        sl = Image.new('L', (N, N), 0)
        dd = ImageDraw.Draw(sl)
        for i in range(20, 0, -1):
            rr = N * 0.5 * i / 20
            dd.ellipse([N / 2 - rr, N / 2 - rr, N / 2 + rr, N / 2 + rr], fill=int(110 * (1 - i / 20) ** 2))
        g = Image.new('RGBA', (N, N), svet + (0,))
        g.putalpha(sl)
        img.alpha_composite(g)
    risuj(img, ImageDraw.Draw(img), N)
    sdat(img, n, n, imya)


def _mech(img, d, N):
    c = N / 2
    # клинок
    kl = [(c, N * 0.06), (c + N * 0.10, N * 0.20), (c + N * 0.08, N * 0.56),
          (c - N * 0.08, N * 0.56), (c - N * 0.10, N * 0.20)]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(kl, fill=255)
    img.alpha_composite(zalit(m, [(0, STAL_SV), (0.5, STAL), (1, STAL_TM)]))
    d.polygon(kl, outline=STAL_NZ + (255,), width=max(1, int(1.2 * K)))
    d.line([(c, N * 0.09), (c, N * 0.54)], fill=STAL_SV + (255,), width=max(1, int(1.1 * K)))
    # гарда и рукоять
    d.rounded_rectangle([c - N * 0.26, N * 0.56, c + N * 0.26, N * 0.65], N * 0.04,
                        fill=ZOL + (255,), outline=ZOL_NZ + (255,))
    d.rounded_rectangle([c - N * 0.055, N * 0.65, c + N * 0.055, N * 0.88], N * 0.03,
                        fill=(0x6b, 0x3f, 0x18, 255), outline=(0x2e, 0x1a, 0x08, 255))
    d.ellipse([c - N * 0.085, N * 0.86, c + N * 0.085, N * 0.97], fill=ZOL + (255,), outline=ZOL_NZ + (255,))


def _shit(img, d, N):
    c = N / 2
    sh = [(c, N * 0.06), (c + N * 0.37, N * 0.20), (c + N * 0.33, N * 0.62),
          (c, N * 0.95), (c - N * 0.33, N * 0.62), (c - N * 0.37, N * 0.20)]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(sh, fill=255)
    img.alpha_composite(zalit(m, [(0, (0x7f, 0xb6, 0xe8)), (0.35, (0x3f, 0x7f, 0xa8)), (1, (0x1b, 0x3e, 0x5c))]))
    d.polygon(sh, outline=(0x10, 0x25, 0x38, 255), width=max(1, int(1.4 * K)))
    d.line([(c, N * 0.12), (c, N * 0.88)], fill=(0xcf, 0xe4, 0xf6, 190), width=max(1, int(1.4 * K)))
    d.line([(c - N * 0.30, N * 0.34), (c + N * 0.30, N * 0.34)], fill=(0xcf, 0xe4, 0xf6, 150),
           width=max(1, int(1.2 * K)))


def _serdce(img, d, N):
    c = N / 2
    r = N * 0.21
    m = Image.new('L', (N, N), 0)
    dm = ImageDraw.Draw(m)
    dm.ellipse([c - r * 1.7, N * 0.20, c + r * 0.3, N * 0.20 + r * 2], fill=255)
    dm.ellipse([c - r * 0.3, N * 0.20, c + r * 1.7, N * 0.20 + r * 2], fill=255)
    dm.polygon([(c - r * 1.68, N * 0.46), (c + r * 1.68, N * 0.46), (c, N * 0.93)], fill=255)
    img.alpha_composite(zalit(m, [(0, KRAS_SV), (0.5, KRAS), (1, (0x6b, 0x13, 0x04))]))
    kr = Image.new('RGBA', (N, N), (0x3c, 0x09, 0x02, 255))
    kr.putalpha(kant(m, max(1, int(1.2 * K))))
    img.alpha_composite(kr)
    d.ellipse([c - r * 1.2, N * 0.26, c - r * 0.3, N * 0.44], fill=(255, 255, 255, 110))


def _kaplya(img, d, N):
    c = N / 2
    m = Image.new('L', (N, N), 0)
    dm = ImageDraw.Draw(m)
    dm.polygon([(c, N * 0.06), (c + N * 0.30, N * 0.50), (c - N * 0.30, N * 0.50)], fill=255)
    dm.ellipse([c - N * 0.30, N * 0.26, c + N * 0.30, N * 0.92], fill=255)
    img.alpha_composite(zalit(m, [(0, (0x9f, 0xdc, 0xff)), (0.45, (0x3f, 0x9f, 0xd8)), (1, (0x17, 0x44, 0x74))]))
    kr = Image.new('RGBA', (N, N), (0x0c, 0x2a, 0x49, 255))
    kr.putalpha(kant(m, max(1, int(1.2 * K))))
    img.alpha_composite(kr)
    d.ellipse([c - N * 0.19, N * 0.44, c - N * 0.02, N * 0.68], fill=(255, 255, 255, 120))


def _zvezda(img, d, N):
    c = N / 2
    R, r = N * 0.45, N * 0.19
    p = []
    for i in range(10):
        a = -math.pi / 2 + i * math.pi / 5
        rr = R if i % 2 == 0 else r
        p.append((c + math.cos(a) * rr, c + math.sin(a) * rr))
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(p, fill=255)
    img.alpha_composite(zalit(m, [(0, ZOL_SV), (0.4, ZOL), (1, ZOL_TM)]))
    d.polygon(p, outline=ZOL_NZ + (255,), width=max(1, int(1.3 * K)))


def _moneta(img, d, N):
    c = N / 2
    r = N * 0.43
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).ellipse([c - r, c - r, c + r, c + r], fill=255)
    img.alpha_composite(zalit(m, [(0, ZOL_SV), (0.36, ZOL), (1, ZOL_TM)]))
    d.ellipse([c - r, c - r, c + r, c + r], outline=ZOL_NZ + (255,), width=max(1, int(1.6 * K)))
    r2 = r * 0.70
    d.ellipse([c - r2, c - r2, c + r2, c + r2], outline=(0xd6, 0x9d, 0x24, 255), width=max(1, int(1.3 * K)))
    d.polygon([(c - r2 * 0.52, c + r2 * 0.40), (c - r2 * 0.52, c - r2 * 0.12),
               (c - r2 * 0.22, c + r2 * 0.14), (c, c - r2 * 0.44),
               (c + r2 * 0.22, c + r2 * 0.14), (c + r2 * 0.52, c - r2 * 0.12),
               (c + r2 * 0.52, c + r2 * 0.40)], fill=(0xa0, 0x6c, 0x0d, 255))
    d.ellipse([c - r * 0.60, c - r * 0.72, c - r * 0.06, c - r * 0.28], fill=(255, 255, 255, 110))


def _kristall(img, d, N):
    c = N / 2
    p = [(c, N * 0.05), (c + N * 0.32, N * 0.34), (c + N * 0.20, N * 0.92),
         (c - N * 0.20, N * 0.92), (c - N * 0.32, N * 0.34)]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(p, fill=255)
    img.alpha_composite(zalit(m, [(0, (0xa8, 0xf0, 0xff)), (0.4, (0x35, 0xb7, 0xe6)), (1, (0x11, 0x4e, 0x7a))]))
    d.polygon(p, outline=(0x08, 0x2c, 0x49, 255), width=max(1, int(1.4 * K)))
    d.polygon([(c, N * 0.05), (c + N * 0.10, N * 0.40), (c, N * 0.92), (c - N * 0.10, N * 0.40)],
              fill=(0xd8, 0xf7, 0xff, 150))


def _pismo(img, d, N):
    k = [N * 0.08, N * 0.22, N * 0.92, N * 0.78]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).rounded_rectangle(k, N * 0.06, fill=255)
    img.alpha_composite(zalit(m, [(0, (0xf2, 0xe6, 0xc6)), (1, (0xc2, 0xa9, 0x78))]))
    d.rounded_rectangle(k, N * 0.06, outline=(0x4a, 0x38, 0x18, 255), width=max(1, int(1.5 * K)))
    d.line([(k[0], k[1]), (N * 0.5, N * 0.58), (k[2], k[1])], fill=(0x6b, 0x51, 0x25, 255),
           width=max(1, int(1.6 * K)))
    d.ellipse([N * 0.40, N * 0.42, N * 0.60, N * 0.62], fill=KRAS + (255,), outline=(0x5e, 0x12, 0x06, 255))


def _vesti(img, d, N):
    """Свиток-указ с сургучной печатью - значок новостей рядом с почтой."""
    list_ = [N * 0.22, N * 0.12, N * 0.78, N * 0.88]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).rounded_rectangle(list_, N * 0.05, fill=255)
    img.alpha_composite(zalit(m, [(0, (0xf2, 0xe6, 0xc6)), (1, (0xc2, 0xa9, 0x78))]))
    d.rounded_rectangle(list_, N * 0.05, outline=(0x4a, 0x38, 0x18, 255), width=max(1, int(1.5 * K)))

    # строки текста на листе
    for i in range(3):
        d.rectangle([N * 0.32, N * (0.30 + i * 0.13), N * 0.62, N * (0.335 + i * 0.13)],
                    fill=(0x6b, 0x51, 0x25, 255))

    # свёрнутые края сверху и снизу
    for verh in (True, False):
        k = [N * 0.10, N * 0.06, N * 0.90, N * 0.24] if verh \
            else [N * 0.10, N * 0.76, N * 0.90, N * 0.94]
        mm = Image.new('L', (N, N), 0)
        ImageDraw.Draw(mm).rounded_rectangle(k, N * 0.09, fill=255)
        img.alpha_composite(zalit(mm, [(0, (0xe8, 0xd7, 0xac)), (1, (0xa8, 0x8e, 0x5e))]))
        d.rounded_rectangle(k, N * 0.09, outline=(0x4a, 0x38, 0x18, 255), width=max(1, int(1.5 * K)))

    # сургучная печать
    d.ellipse([N * 0.54, N * 0.52, N * 0.80, N * 0.78], fill=KRAS + (255,),
              outline=(0x5e, 0x12, 0x06, 255), width=max(1, int(1.2 * K)))
    d.ellipse([N * 0.62, N * 0.59, N * 0.72, N * 0.69], fill=KRAS_SV + (255,))


def _strelka_nazad(img, d, N):
    c = N / 2
    d.polygon([(c - N * 0.26, c), (c + N * 0.08, c - N * 0.26), (c + N * 0.08, c + N * 0.26)],
              fill=(0xf0, 0xe3, 0xc6, 255), outline=(0x3a, 0x2c, 0x12, 255))
    d.rectangle([c + N * 0.02, c - N * 0.10, c + N * 0.28, c + N * 0.10],
                fill=(0xf0, 0xe3, 0xc6, 255), outline=(0x3a, 0x2c, 0x12, 255))


def _voskl(img, d, N):
    c = N / 2
    r = N * 0.40
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).ellipse([c - r, c - r, c + r, c + r], fill=255)
    img.alpha_composite(zalit(m, [(0, (0xff, 0xc8, 0x55)), (0.45, ORANZH), (1, (0x8f, 0x44, 0x05))]))
    d.ellipse([c - r, c - r, c + r, c + r], outline=(0x4a, 0x21, 0x02, 255), width=max(1, int(1.6 * K)))
    d.rounded_rectangle([c - N * 0.07, c - N * 0.22, c + N * 0.07, c + N * 0.08], N * 0.05,
                        fill=(255, 255, 255, 255))
    d.ellipse([c - N * 0.075, c + N * 0.13, c + N * 0.075, c + N * 0.28], fill=(255, 255, 255, 255))


# ======================================================================
#  ПЛИТКИ ГОРОДА
# ======================================================================
def plita(imya, cvet_t, cvet_r, size=96, sl=22):
    """Оправа плитки под border-image: тёмное поле, бронзовый кант,
    скошенные углы и уголковые накладки."""
    img = holst(size, size)
    W = size * K
    b = sl * K
    d = ImageDraw.Draw(img)
    srez = 11 * K

    kont = [(srez, 0), (W - srez, 0), (W, srez), (W, W - srez), (W - srez, W),
            (srez, W), (0, W - srez), (0, srez)]
    m = Image.new('L', (W, W), 0)
    ImageDraw.Draw(m).polygon(kont, fill=255)
    img.alpha_composite(zalit(m, [(0, cvet_r[0]), (0.42, cvet_r[1]), (1, cvet_r[2])]))
    kr = Image.new('RGBA', (W, W), (0x0d, 0x0b, 0x08, 255))
    kr.putalpha(kant(m, int(1.6 * K)))
    img.alpha_composite(kr)

    # внутренний бронзовый кант
    vn = [(srez * 0.6 + 5 * K, 5 * K), (W - srez * 0.6 - 5 * K, 5 * K),
          (W - 5 * K, srez * 0.6 + 5 * K), (W - 5 * K, W - srez * 0.6 - 5 * K),
          (W - srez * 0.6 - 5 * K, W - 5 * K), (srez * 0.6 + 5 * K, W - 5 * K),
          (5 * K, W - srez * 0.6 - 5 * K), (5 * K, srez * 0.6 + 5 * K)]
    d.polygon(vn, outline=BRONZA + (255,), width=int(1.4 * K))

    # уголковые накладки
    for (sx, sy) in ((0, 0), (1, 0), (0, 1), (1, 1)):
        x0 = 2 * K if sx == 0 else W - b + 2 * K
        y0 = 2 * K if sy == 0 else W - b + 2 * K
        x1, y1 = x0 + b - 6 * K, y0 + b - 6 * K
        mm = Image.new('L', (W, W), 0)
        ImageDraw.Draw(mm).polygon([(x0 + 4 * K, y0), (x1, y0), (x1, y1 - 4 * K),
                                    (x1 - 4 * K, y1), (x0, y1), (x0, y0 + 4 * K)], fill=255)
        img.alpha_composite(zalit(mm, [(0, BRONZA_SV), (0.4, BRONZA), (1, BRONZA_NZ)]))
        kk = Image.new('RGBA', (W, W), (0x1a, 0x12, 0x07, 255))
        kk.putalpha(kant(mm, int(1.2 * K)))
        img.alpha_composite(kk)
        rr = 2.2 * K
        cx, cy = x0 + (x1 - x0) * 0.5, y0 + (y1 - y0) * 0.5
        d.ellipse([cx - rr, cy - rr, cx + rr, cy + rr], fill=BRONZA_NZ + (255,))
        d.ellipse([cx - rr * 0.6, cy - rr * 0.8, cx + rr * 0.3, cy + rr * 0.1], fill=BRONZA_SV + (255,))

    # вырезаем нутро
    dyra = Image.new('L', (W, W), 255)
    ImageDraw.Draw(dyra).rounded_rectangle([b - 4 * K, b - 4 * K, W - b + 4 * K, W - b + 4 * K],
                                           4 * K, fill=0)
    img.putalpha(Image.fromarray(np.minimum(np.array(img.getchannel('A')), np.array(dyra))))
    sdat(img, size, size, imya)


def plita_fon(imya, cvet, seed):
    """Запасная подложка плитки, когда своей картинки нет."""
    n = 128
    t = tekstura(n, n, cvet, seed, 0.34)
    arr = np.array(t).astype(float)
    y = np.linspace(0, 1, n)[:, None, None]
    arr *= (1.0 - y * 0.45)
    img = Image.fromarray(np.clip(arr, 0, 255).astype(np.uint8), 'RGB')
    img.save(OUT + imya, optimize=True)
    print('%-22s %3dx%-3d %6d байт' % (imya, n, n, os.path.getsize(OUT + imya)))


def lenta_tema(imya, n=96):
    """Тёмная бесшовная полоса для шапки и нижней панели."""
    t = tekstura(n, n, (0x22, 0x1f, 0x1a), 11, 0.22)
    arr = np.array(t).astype(float)
    y = np.linspace(0, 1, n)[:, None, None]
    arr *= (1.0 - (y - 0.5) ** 2 * 1.2)
    Image.fromarray(np.clip(arr, 0, 255).astype(np.uint8), 'RGB').save(OUT + imya, optimize=True)
    print('%-22s %3dx%-3d %6d байт' % (imya, n, n, os.path.getsize(OUT + imya)))


def medal_lvl(n=56):
    """Круглая медаль уровня в центре шапки."""
    img = holst(n, n)
    N = n * K
    d = ImageDraw.Draw(img)
    c = N / 2
    r = N * 0.46
    for i in range(16):
        a = i * math.pi / 8
        d.polygon([(c + math.cos(a) * r * 1.10, c + math.sin(a) * r * 1.10),
                   (c + math.cos(a - 0.11) * r * 0.92, c + math.sin(a - 0.11) * r * 0.92),
                   (c + math.cos(a + 0.11) * r * 0.92, c + math.sin(a + 0.11) * r * 0.92)],
                  fill=BRONZA + (255,), outline=BRONZA_NZ + (255,))
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).ellipse([c - r, c - r, c + r, c + r], fill=255)
    img.alpha_composite(zalit(m, [(0, BRONZA_SV), (0.3, BRONZA), (1, BRONZA_NZ)]))
    d.ellipse([c - r, c - r, c + r, c + r], outline=(0x24, 0x19, 0x0a, 255), width=int(1.6 * K))
    r2 = r * 0.74
    d.ellipse([c - r2, c - r2, c + r2, c + r2], fill=(0x24, 0x20, 0x18, 255),
              outline=BRONZA_SV + (255,), width=int(1.4 * K))
    sdat(img, n, n, 'top_medal.png')


def nav_knopka(imya, stops, n=52):
    """Круглая кнопка нижней панели."""
    img = holst(n, n)
    N = n * K
    d = ImageDraw.Draw(img)
    c = N / 2
    r = N * 0.44
    for i in range(12):
        a = i * math.pi / 6 + math.pi / 12
        d.polygon([(c + math.cos(a) * r * 1.13, c + math.sin(a) * r * 1.13),
                   (c + math.cos(a - 0.13) * r * 0.95, c + math.sin(a - 0.13) * r * 0.95),
                   (c + math.cos(a + 0.13) * r * 0.95, c + math.sin(a + 0.13) * r * 0.95)],
                  fill=stops[2] + (255,))
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).ellipse([c - r, c - r, c + r, c + r], fill=255)
    img.alpha_composite(zalit(m, [(0, stops[0]), (0.34, stops[1]), (1, stops[2])]))
    d.ellipse([c - r, c - r, c + r, c + r], outline=(0x16, 0x11, 0x08, 255), width=int(1.8 * K))
    r2 = r * 0.78
    d.ellipse([c - r2, c - r2, c + r2, c + r2], fill=(0x1b, 0x18, 0x12, 255))
    d.ellipse([c - r2, c - r2, c + r2, c + r2], outline=stops[0] + (160,), width=int(1.2 * K))
    sdat(img, n, n, imya)


# ======================================================================
#  ЭМБЛЕМЫ РАЗДЕЛОВ (золото на прозрачном)
# ======================================================================
def _zoloto(img, maska):
    img.alpha_composite(zalit(maska, [(0, ZOL_SV), (0.34, ZOL), (1, ZOL_TM)]))
    kr = Image.new('RGBA', maska.size, (0x3d, 0x25, 0x02, 255))
    kr.putalpha(kant(maska, max(1, int(1.1 * K))))
    img.alpha_composite(kr)


def emblema(imya, risuj, n=36):
    img = holst(n, n)
    N = n * K
    m = Image.new('L', (N, N), 0)
    risuj(ImageDraw.Draw(m), N)
    _zoloto(img, m)
    sdat(img, n, n, imya)


def _znamya(d, N):
    d.rectangle([N * 0.12, N * 0.06, N * 0.20, N * 0.94], fill=255)
    d.polygon([(N * 0.20, N * 0.12), (N * 0.88, N * 0.12), (N * 0.72, N * 0.40),
               (N * 0.88, N * 0.68), (N * 0.20, N * 0.68)], fill=255)


def _vorota(d, N):
    d.rectangle([N * 0.06, N * 0.34, N * 0.26, N * 0.94], fill=255)
    d.rectangle([N * 0.74, N * 0.34, N * 0.94, N * 0.94], fill=255)
    d.polygon([(N * 0.06, N * 0.34), (N * 0.16, N * 0.14), (N * 0.26, N * 0.34)], fill=255)
    d.polygon([(N * 0.74, N * 0.34), (N * 0.84, N * 0.14), (N * 0.94, N * 0.34)], fill=255)
    d.rectangle([N * 0.26, N * 0.54, N * 0.74, N * 0.64], fill=255)
    d.pieslice([N * 0.30, N * 0.60, N * 0.70, N * 1.10], 180, 360, fill=255)
    d.rectangle([N * 0.30, N * 0.84, N * 0.70, N * 0.94], fill=255)


def _sumka(d, N):
    d.rounded_rectangle([N * 0.12, N * 0.34, N * 0.88, N * 0.94], N * 0.12, fill=255)
    d.arc([N * 0.28, N * 0.08, N * 0.72, N * 0.56], 180, 360, fill=255, width=int(3.2 * K))
    d.rectangle([N * 0.40, N * 0.52, N * 0.60, N * 0.70], fill=0)


def _replika(d, N):
    d.rounded_rectangle([N * 0.06, N * 0.14, N * 0.94, N * 0.70], N * 0.14, fill=255)
    d.polygon([(N * 0.26, N * 0.66), (N * 0.48, N * 0.66), (N * 0.24, N * 0.94)], fill=255)
    for i in range(3):
        d.ellipse([N * (0.26 + i * 0.19), N * 0.38, N * (0.34 + i * 0.19), N * 0.46], fill=0)


def _svitok(d, N):
    d.rounded_rectangle([N * 0.18, N * 0.08, N * 0.82, N * 0.92], N * 0.08, fill=255)
    for i in range(4):
        d.rectangle([N * 0.30, N * (0.24 + i * 0.16), N * 0.70, N * (0.29 + i * 0.16)], fill=0)


def _rupor(d, N):
    d.polygon([(N * 0.72, N * 0.06), (N * 0.72, N * 0.94), (N * 0.30, N * 0.68),
               (N * 0.30, N * 0.32)], fill=255)
    d.rectangle([N * 0.08, N * 0.40, N * 0.32, N * 0.60], fill=255)
    d.ellipse([N * 0.02, N * 0.36, N * 0.16, N * 0.64], fill=255)
    for i, r in enumerate((0.10, 0.18)):
        d.arc([N * (0.76 - r * 0.2), N * (0.5 - r - 0.12), N * (0.76 + r * 1.6), N * (0.5 + r + 0.12)],
              300, 60, fill=255, width=int(2.4 * K))


def _kubok(d, N):
    d.polygon([(N * 0.24, N * 0.10), (N * 0.76, N * 0.10), (N * 0.64, N * 0.58),
               (N * 0.36, N * 0.58)], fill=255)
    d.arc([N * 0.04, N * 0.14, N * 0.32, N * 0.48], 100, 260, fill=255, width=int(2.8 * K))
    d.arc([N * 0.68, N * 0.14, N * 0.96, N * 0.48], 280, 80, fill=255, width=int(2.8 * K))
    d.rectangle([N * 0.45, N * 0.56, N * 0.55, N * 0.74], fill=255)
    d.polygon([(N * 0.30, N * 0.92), (N * 0.70, N * 0.92), (N * 0.62, N * 0.74),
               (N * 0.38, N * 0.74)], fill=255)


def _lapa(d, N):
    d.ellipse([N * 0.26, N * 0.46, N * 0.74, N * 0.92], fill=255)
    for (cx, cy, r) in ((0.18, 0.36, 0.13), (0.40, 0.20, 0.14), (0.62, 0.20, 0.14), (0.84, 0.36, 0.13)):
        d.ellipse([N * (cx - r), N * (cy - r), N * (cx + r), N * (cy + r)], fill=255)


def _kniga(d, N):
    d.polygon([(N * 0.50, N * 0.26), (N * 0.08, N * 0.16), (N * 0.08, N * 0.84),
               (N * 0.50, N * 0.94)], fill=255)
    d.polygon([(N * 0.50, N * 0.26), (N * 0.92, N * 0.16), (N * 0.92, N * 0.84),
               (N * 0.50, N * 0.94)], fill=255)
    for i in range(3):
        y = 0.40 + i * 0.15
        d.line([(N * 0.16, N * (y - 0.03)), (N * 0.42, N * y)], fill=0, width=int(1.6 * K))
        d.line([(N * 0.58, N * y), (N * 0.84, N * (y - 0.03))], fill=0, width=int(1.6 * K))
    d.rectangle([N * 0.47, N * 0.26, N * 0.53, N * 0.94], fill=255)


def _shlem(d, N):
    d.pieslice([N * 0.12, N * 0.08, N * 0.88, N * 0.84], 180, 360, fill=255)
    d.rectangle([N * 0.12, N * 0.46, N * 0.88, N * 0.70], fill=255)
    d.polygon([(N * 0.12, N * 0.70), (N * 0.88, N * 0.70), (N * 0.72, N * 0.92),
               (N * 0.28, N * 0.92)], fill=255)
    d.rectangle([N * 0.26, N * 0.46, N * 0.46, N * 0.64], fill=0)
    d.rectangle([N * 0.54, N * 0.46, N * 0.74, N * 0.64], fill=0)
    d.rectangle([N * 0.44, N * 0.02, N * 0.56, N * 0.46], fill=255)
    d.rectangle([N * 0.30, N * 0.76, N * 0.70, N * 0.82], fill=0)


def _mech_zol(d, N):
    d.polygon([(N * 0.50, N * 0.02), (N * 0.62, N * 0.18), (N * 0.58, N * 0.56),
               (N * 0.42, N * 0.56), (N * 0.38, N * 0.18)], fill=255)
    d.rounded_rectangle([N * 0.18, N * 0.56, N * 0.82, N * 0.66], N * 0.04, fill=255)
    d.rectangle([N * 0.44, N * 0.66, N * 0.56, N * 0.88], fill=255)
    d.ellipse([N * 0.40, N * 0.84, N * 0.60, N * 0.98], fill=255)


def _shesteryonka(d, N):
    import math as _m
    c = N / 2
    for i in range(8):
        a = i * _m.pi / 4
        d.polygon([(c + _m.cos(a - 0.19) * N * 0.30, c + _m.sin(a - 0.19) * N * 0.30),
                   (c + _m.cos(a - 0.13) * N * 0.48, c + _m.sin(a - 0.13) * N * 0.48),
                   (c + _m.cos(a + 0.13) * N * 0.48, c + _m.sin(a + 0.13) * N * 0.48),
                   (c + _m.cos(a + 0.19) * N * 0.30, c + _m.sin(a + 0.19) * N * 0.30)], fill=255)
    d.ellipse([c - N * 0.33, c - N * 0.33, c + N * 0.33, c + N * 0.33], fill=255)
    d.ellipse([c - N * 0.13, c - N * 0.13, c + N * 0.13, c + N * 0.13], fill=0)


def _molniya(img, d, N):
    p = [(N * 0.56, N * 0.04), (N * 0.20, N * 0.56), (N * 0.44, N * 0.56),
         (N * 0.36, N * 0.96), (N * 0.80, N * 0.40), (N * 0.54, N * 0.40)]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(p, fill=255)
    img.alpha_composite(zalit(m, [(0, (0xff, 0xf3, 0xb0)), (0.45, (0xf5, 0xbe, 0x33)), (1, (0xb0, 0x6c, 0x05))]))
    d.polygon(p, outline=(0x5e, 0x37, 0x02, 255), width=max(1, int(1.2 * K)))



if __name__ == '__main__':
    ramka_ava()
    korpus_shkaly()
    ostrie()
    zavitok()
    znachok('ik_mech.png', _mech)
    znachok('ik_shit.png', _shit)
    znachok('ik_serdce.png', _serdce)
    znachok('ik_kaplya.png', _kaplya)
    znachok('ik_zvezda.png', _zvezda)
    znachok('top_moneta.png', _moneta)
    znachok('top_kristall.png', _kristall)
    znachok('top_pismo.png', _pismo)
    znachok('top_vesti.png', _vesti)
    znachok('top_nazad.png', _strelka_nazad, 28)
    znachok('vosklic.png', _voskl, 24)
    znachok('ik_molniya.png', _molniya, 28)
    plita('plita_a.png', None, [(0x6b, 0x5a, 0x3e), (0x44, 0x38, 0x25), (0x23, 0x1c, 0x12)])
    plita('plita_b.png', None, [(0x45, 0x5f, 0x62), (0x28, 0x3b, 0x3e), (0x13, 0x1e, 0x20)])
    plita_fon('plita_fon_a.png', (0x4a, 0x3a, 0x26), 31)
    plita_fon('plita_fon_b.png', (0x26, 0x38, 0x3c), 47)
    lenta_tema('lenta_tema.png')
    medal_lvl()
    nav_knopka('nav_knopka.png', [(0x6b, 0x5a, 0x3e), (0x3c, 0x31, 0x20), (0x1d, 0x17, 0x0e)])
    nav_knopka('nav_knopka_on.png', [(0xe7, 0xc2, 0x72), BRONZA, (0x4a, 0x35, 0x14)])
    for imya, f in (('em_shlem.png', _shlem), ('em_znamya.png', _znamya), ('em_vorota.png', _vorota),
                    ('em_sumka.png', _sumka), ('em_replika.png', _replika), ('em_svitok.png', _svitok),
                    ('em_rupor.png', _rupor), ('em_kubok.png', _kubok), ('em_lapa.png', _lapa),
                    ('em_kniga.png', _kniga), ('em_mech.png', _mech_zol),
                    ('em_shesteryonka.png', _shesteryonka)):
        emblema(imya, f)
    print('готово')

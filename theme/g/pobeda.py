# -*- coding: utf-8 -*-
"""Значки наград для карточки победы.

ВАЖНО. Сама карточка больше отсюда не собирается: её рисунок -
присланная игроком картинка, её готовит theme/g/karta.py (стирает
текст внутри и режет на три полосы pob_verh / pob_seredina / pob_niz).
Из этого файла в игре остались только значки строк добычи:
pob_moneta, pob_kamen, pob_slitok, pob_klever, pob_meshok, pob_zvezda.
Остальное (корона, лента, рамка, пергамент, кнопки) рисуется по
старому и в движке не используется - оставлено на случай, если
понадобится собрать карточку без присланного рисунка.

Рисуем процедурно в четырёхкратном размере и ужимаем - так края
получаются гладкими, а размеры точные.
"""
import math
import numpy as np
from PIL import Image, ImageDraw, ImageFilter

K = 4
OUT = '/home/user/lin2/theme/g/'

# --- палитра, снятая с макета ---
ZOL_SV = (0xff, 0xe9, 0x9a)
ZOL    = (0xf5, 0xbe, 0x33)
ZOL_TM = (0xb5, 0x79, 0x0d)
ZOL_NZ = (0x7a, 0x4a, 0x05)
SIN_SV = (0x5f, 0xb4, 0xf0)
SIN    = (0x2b, 0x80, 0xd6)
SIN_TM = (0x14, 0x52, 0x97)
SIN_NZ = (0x0c, 0x33, 0x63)
DER_SV = (0x8f, 0x63, 0x36)
DER    = (0x6b, 0x47, 0x24)
DER_TM = (0x45, 0x2b, 0x13)
OBVOD  = (0x2a, 0x1a, 0x0e)
BUM_SV = (0xf3, 0xe4, 0xbb)
BUM    = (0xe9, 0xd6, 0xa6)
BUM_TM = (0xc9, 0xaf, 0x75)
ZEL_SV = (0x9a, 0xd8, 0x4f)
ZEL    = (0x6a, 0xb0, 0x25)
ZEL_TM = (0x3c, 0x73, 0x10)
LIST   = (0x4e, 0x8f, 0x2a)
FIOL   = (0xd8, 0x6a, 0xe8)
FIOL_TM= (0x8c, 0x27, 0xa6)


def holst(w, h):
    return Image.new('RGBA', (w * K, h * K), (0, 0, 0, 0))


def sdat(img, w, h, imya):
    im = img.resize((w, h), Image.LANCZOS)
    im.save(OUT + imya, optimize=True)
    import os
    print('%-22s %3dx%-3d %6d байт' % (imya, w, h, os.path.getsize(OUT + imya)))
    return im


def grad(w, h, stops, gorizont=False):
    """Градиент по опорным точкам [(0..1, цвет)]."""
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
    if gorizont:
        arr = np.repeat(pol[None, :, :], h, axis=0)
    else:
        arr = np.repeat(pol[:, None, :], w, axis=1)
    return Image.fromarray(arr.astype(np.uint8), 'RGB')


def zalit(maska, stops, gorizont=False):
    """Раскрасить маску вертикальным градиентом."""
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


def obvesti(maska, tolsh, cvet, naruzhu=True):
    """Контур вокруг маски."""
    if naruzhu:
        big = maska.filter(ImageFilter.MaxFilter(tolsh * 2 + 1))
        kol = Image.new('RGBA', maska.size, cvet + (255,))
        kol.putalpha(big)
        return kol
    mal = maska.filter(ImageFilter.MinFilter(tolsh * 2 + 1))
    import PIL.ImageChops as C
    kol = Image.new('RGBA', maska.size, cvet + (255,))
    kol.putalpha(C.subtract(maska, mal))
    return kol


def svechenie(w, h, cx, cy, r, cvet, sila=255):
    """Мягкое круглое свечение."""
    sl = Image.new('L', (w, h), 0)
    d = ImageDraw.Draw(sl)
    shag = 26
    for i in range(shag, 0, -1):
        rr = r * i / shag
        a = int(sila * (1 - i / shag) ** 2.1)
        d.ellipse([cx - rr, cy - rr, cx + rr, cy + rr], fill=a)
    out = Image.new('RGBA', (w, h), cvet + (0,))
    out.putalpha(sl)
    return out


# ======================================================================
#  пергамент - бесшовная заливка нутра карточки
# ======================================================================
def bumaga(n=128):
    krup = shum(n, n, 21, 0.9)
    melk = shum(n, n, 77, 1.0)
    t = krup * 0.72 + melk * 0.28
    t = (t - 0.5) * 0.11 + 1.0
    base = np.array(BUM, dtype=float)[None, None, :]
    arr = np.clip(base * t[:, :, None], 0, 255).astype(np.uint8)
    img = Image.fromarray(arr, 'RGB').convert('RGBA')
    img.save(OUT + 'pob_bumaga.png', optimize=True)
    import os
    print('%-22s %3dx%-3d %6d байт' % ('pob_bumaga.png', n, n, os.path.getsize(OUT + 'pob_bumaga.png')))


# ======================================================================
#  деревянная рамка под border-image (9 частей)
# ======================================================================
def ramka(size=96, sl=28):
    w = size * K
    b = sl * K
    img = holst(size, size)
    d = ImageDraw.Draw(img)
    r = 10 * K

    # тёмный контур
    d.rounded_rectangle([0, 0, w - 1, w - 1], r + 2 * K, fill=OBVOD + (255,))

    # доска
    m = Image.new('L', (w, w), 0)
    ImageDraw.Draw(m).rounded_rectangle([3 * K, 3 * K, w - 1 - 3 * K, w - 1 - 3 * K], r, fill=255)
    doska = zalit(m, [(0, DER_SV), (0.18, DER), (0.75, DER_TM), (1, (0x33, 0x1f, 0x0d))])
    # слои древесины
    sl_tex = shum(w, w, 5, 1.0)
    pol = np.array(doska)
    volna = (np.sin(np.linspace(0, 26, w))[:, None] * 0.5 + 0.5)
    t = (sl_tex * 0.55 + np.repeat(volna, w, axis=1) * 0.45 - 0.5) * 0.30 + 1.0
    pol[:, :, :3] = np.clip(pol[:, :, :3] * t[:, :, None], 0, 255).astype(np.uint8)
    doska = Image.fromarray(pol, 'RGBA')
    img.alpha_composite(doska)

    # внутренняя фаска
    vn = Image.new('L', (w, w), 0)
    ImageDraw.Draw(vn).rounded_rectangle([b - 4 * K, b - 4 * K, w - 1 - b + 4 * K, w - 1 - b + 4 * K], 6 * K, fill=255)
    vnut = Image.new('L', (w, w), 0)
    ImageDraw.Draw(vnut).rounded_rectangle([b - 1 * K, b - 1 * K, w - 1 - b + 1 * K, w - 1 - b + 1 * K], 4 * K, fill=255)
    import PIL.ImageChops as C
    kant = C.subtract(vn, vnut)
    k = Image.new('RGBA', (w, w), (0x3a, 0x23, 0x0f, 255))
    k.putalpha(kant)
    img.alpha_composite(k)
    # вырезаем нутро
    dyra = Image.new('L', (w, w), 255)
    ImageDraw.Draw(dyra).rounded_rectangle([b - 1 * K, b - 1 * K, w - 1 - b + 1 * K, w - 1 - b + 1 * K], 4 * K, fill=0)
    al = img.getchannel('A')
    img.putalpha(Image.fromarray(np.minimum(np.array(al), np.array(dyra))))

    # стальные уголки с заклёпками
    ug = b - 6 * K
    for (sx, sy) in ((0, 0), (1, 0), (0, 1), (1, 1)):
        x0 = 3 * K if sx == 0 else w - 1 - ug
        y0 = 3 * K if sy == 0 else w - 1 - ug
        x1 = x0 + ug - 3 * K
        y1 = y0 + ug - 3 * K
        mm = Image.new('L', (w, w), 0)
        ImageDraw.Draw(mm).rounded_rectangle([x0, y0, x1, y1], 7 * K, fill=255)
        st = zalit(mm, [(0, (0x8d, 0x97, 0xa2)), (0.25, (0x5c, 0x64, 0x6e)), (1, (0x2b, 0x30, 0x37))])
        img.alpha_composite(st)
        d2 = ImageDraw.Draw(img)
        d2.rounded_rectangle([x0, y0, x1, y1], 7 * K, outline=(0x1b, 0x1e, 0x23, 255), width=K)
        # одна заклёпка в углу плашки
        cx = x0 + (x1 - x0) * (0.33 if sx == 0 else 0.67)
        cy = y0 + (y1 - y0) * (0.33 if sy == 0 else 0.67)
        rr = 2.4 * K
        d2.ellipse([cx - rr, cy - rr, cx + rr, cy + rr], fill=(0x24, 0x29, 0x2f, 255))
        d2.ellipse([cx - rr + K * 0.5, cy - rr + K * 0.5, cx + rr - K * 0.8, cy + rr - K * 0.8],
                   fill=(0x8b, 0x95, 0xa0, 255))

    sdat(img, size, size, 'pob_ramka.png')


# ======================================================================
#  побеги с цветками по углам карточки
# ======================================================================
def vetka(w=74, h=150, zerkalo=False):
    img = holst(w, h)
    d = ImageDraw.Draw(img)
    W, H = w * K, h * K

    def steb(tochki, tolsh, cvet):
        d.line(tochki, fill=cvet + (255,), width=int(tolsh), joint='curve')

    # основной побег - дуга снизу вверх
    osn = []
    for i in range(50):
        t = i / 49
        x = W * (0.86 - 0.70 * math.sin(t * 1.5))
        y = H * (1.0 - t * 0.98)
        osn.append((x, y))
    steb(osn, 5.0 * K, (0x2a, 0x52, 0x14))
    steb([(x + 1.2 * K, y) for x, y in osn], 2.4 * K, LIST)

    def listok(cx, cy, ug, dl):
        pts = []
        for i in range(22):
            t = i / 21
            a = ug + math.sin(t * math.pi) * 0.55
            rr = dl * math.sin(t * math.pi) * 0.42
            pts.append((cx + math.cos(ug) * dl * t - math.sin(a) * rr,
                        cy + math.sin(ug) * dl * t + math.cos(a) * rr))
        for i in range(22):
            t = 1 - i / 21
            a = ug - math.sin(t * math.pi) * 0.55
            rr = dl * math.sin(t * math.pi) * 0.42
            pts.append((cx + math.cos(ug) * dl * t + math.sin(a) * rr,
                        cy + math.sin(ug) * dl * t - math.cos(a) * rr))
        d.polygon(pts, fill=(0x3f, 0x7a, 0x20, 255), outline=(0x24, 0x47, 0x10, 255))
        d.line([(cx, cy), (cx + math.cos(ug) * dl, cy + math.sin(ug) * dl)],
               fill=(0x6d, 0xb0, 0x34, 255), width=max(1, int(0.8 * K)))

    for i, t in enumerate((0.10, 0.24, 0.38, 0.52, 0.66, 0.80, 0.92)):
        idx = int(t * 49)
        cx, cy = osn[idx]
        ug = -2.4 + (i % 2) * 1.9
        listok(cx, cy, ug, (15 - i * 1.1) * K)

    def cvetok(cx, cy, rr, cvet):
        for i in range(5):
            a = -math.pi / 2 + i * 2 * math.pi / 5
            px = cx + math.cos(a) * rr * 0.62
            py = cy + math.sin(a) * rr * 0.62
            d.ellipse([px - rr * 0.5, py - rr * 0.5, px + rr * 0.5, py + rr * 0.5],
                      fill=cvet + (255,), outline=(0x7a, 0x1d, 0x30, 255))
        d.ellipse([cx - rr * 0.33, cy - rr * 0.33, cx + rr * 0.33, cy + rr * 0.33],
                  fill=ZOL + (255,), outline=ZOL_NZ + (255,))

    cvetok(osn[12][0] - 3 * K, osn[12][1], 5.0 * K, (0xe4, 0x53, 0x6a))
    cvetok(osn[30][0] + 4 * K, osn[30][1], 4.2 * K, (0xef, 0x7d, 0x55))
    cvetok(osn[45][0] - 2 * K, osn[45][1], 3.6 * K, (0xe4, 0x53, 0x6a))

    if zerkalo:
        img = img.transpose(Image.FLIP_LEFT_RIGHT)
    sdat(img, w, h, 'pob_vetka_p.png' if zerkalo else 'pob_vetka_l.png')


# ======================================================================
#  корона с трубами - венчает карточку
# ======================================================================
def korona(w=300, h=124):
    img = holst(w, h)
    W, H = w * K, h * K
    d = ImageDraw.Draw(img)

    # лучи света за короной
    luchi = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    dl = ImageDraw.Draw(luchi)
    cx, cy = W / 2, H * 0.62
    for i in range(18):
        a = -math.pi / 2 + (i - 8.5) * 0.14
        dlina = H * (1.25 if i % 2 == 0 else 0.95)
        shir = 0.030
        p = [(cx, cy),
             (cx + math.cos(a - shir) * dlina, cy + math.sin(a - shir) * dlina),
             (cx + math.cos(a + shir) * dlina, cy + math.sin(a + shir) * dlina)]
        dl.polygon(p, fill=(0xff, 0xe3, 0x8a, 90))
    luchi = luchi.filter(ImageFilter.GaussianBlur(2.5 * K))
    img.alpha_composite(luchi)
    img.alpha_composite(svechenie(W, H, cx, cy - H * 0.12, H * 0.62, (0xff, 0xd9, 0x6e), 150))

    # свиток-подложка (два листа за короной)
    for znak in (-1, 1):
        lx = cx + znak * W * 0.145
        pts = [(lx - 34 * K, cy - 20 * K), (lx + 34 * K, cy - 28 * K),
               (lx + 36 * K, cy - 8 * K), (lx - 32 * K, cy - 2 * K)]
        d.polygon(pts, fill=(0xf0, 0xe6, 0xcd, 255), outline=(0x9a, 0x8c, 0x6d, 255))
        d.line([pts[0], pts[3]], fill=(0xcb, 0xbe, 0x9e, 255), width=int(1.4 * K))
        d.line([pts[1], pts[2]], fill=(0xcb, 0xbe, 0x9e, 255), width=int(1.4 * K))

    # трубы: по две с каждой стороны
    def truba(bx, by, ug, dlina, mash):
        ca, sa = math.cos(ug), math.sin(ug)
        shir = 3.4 * K * mash
        hv = (bx - ca * dlina, by - sa * dlina)
        d.line([hv, (bx, by)], fill=ZOL_TM + (255,), width=int(shir * 2))
        d.line([(hv[0], hv[1] - 0.7 * K), (bx, by - 0.7 * K)], fill=ZOL + (255,), width=int(shir))
        # раструб
        rr = 11 * K * mash
        kol = [(bx + ca * 2 * K - sa * shir, by + sa * 2 * K + ca * shir),
               (bx + ca * 2 * K + sa * shir, by + sa * 2 * K - ca * shir),
               (bx + ca * 14 * K * mash + sa * rr, by + sa * 14 * K * mash - ca * rr),
               (bx + ca * 14 * K * mash - sa * rr, by + sa * 14 * K * mash + ca * rr)]
        d.polygon(kol, fill=ZOL + (255,), outline=ZOL_NZ + (255,))
        d.polygon([(kol[2][0], kol[2][1]), (kol[3][0], kol[3][1]),
                   (kol[3][0] - ca * 3 * K, kol[3][1] - sa * 3 * K),
                   (kol[2][0] - ca * 3 * K, kol[2][1] - sa * 3 * K)],
                  fill=ZOL_SV + (255,))
        # флажок на трубе
        d.polygon([(bx - ca * dlina * 0.45, by - sa * dlina * 0.45),
                   (bx - ca * dlina * 0.45 + 15 * K * mash, by - sa * dlina * 0.45 + 4 * K),
                   (bx - ca * dlina * 0.45 + 12 * K * mash, by - sa * dlina * 0.45 + 15 * K * mash),
                   (bx - ca * dlina * 0.45 - 2 * K, by - sa * dlina * 0.45 + 12 * K * mash)],
                  fill=(0xf0, 0xe6, 0xcd, 255), outline=(0x9a, 0x8c, 0x6d, 255))

    truba(cx - W * 0.23, cy - H * 0.30, math.radians(205), 48 * K, 1.0)
    truba(cx - W * 0.31, cy - H * 0.08, math.radians(179), 44 * K, 0.86)
    truba(cx + W * 0.23, cy - H * 0.30, math.radians(-25), 48 * K, 1.0)
    truba(cx + W * 0.31, cy - H * 0.08, math.radians(1), 44 * K, 0.86)

    # сама корона
    kw = W * 0.34
    kh = H * 0.66
    kx0, ky1 = cx - kw / 2, cy + H * 0.18
    ky0 = ky1 - kh
    zub = [(kx0, ky1), (kx0, ky0 + kh * 0.30),
           (kx0 + kw * 0.17, ky0 + kh * 0.62), (kx0 + kw * 0.28, ky0 + kh * 0.06),
           (kx0 + kw * 0.50, ky0 + kh * 0.46), (kx0 + kw * 0.72, ky0 + kh * 0.06),
           (kx0 + kw * 0.83, ky0 + kh * 0.62), (kx0 + kw, ky0 + kh * 0.30),
           (kx0 + kw, ky1)]
    m = Image.new('L', (W, H), 0)
    ImageDraw.Draw(m).polygon(zub, fill=255)
    kor = zalit(m, [(0, ZOL_SV), (0.30, ZOL), (0.68, ZOL_TM), (1, ZOL_NZ)])
    img.alpha_composite(kor)
    d.line(zub + [zub[0]], fill=(0x6b, 0x3f, 0x02, 255), width=int(1.6 * K))

    # обруч короны
    ob = [kx0 - 2 * K, ky1 - kh * 0.30, kx0 + kw + 2 * K, ky1]
    mo = Image.new('L', (W, H), 0)
    ImageDraw.Draw(mo).rounded_rectangle(ob, 4 * K, fill=255)
    img.alpha_composite(zalit(mo, [(0, ZOL_SV), (0.35, ZOL), (1, ZOL_TM)]))
    d.rounded_rectangle(ob, 4 * K, outline=(0x6b, 0x3f, 0x02, 255), width=int(1.6 * K))

    # камни на зубцах и шарики
    for (rx, cvet) in ((0.28, (0xff, 0x5b, 0x4a)), (0.50, (0x6a, 0xd0, 0xff)), (0.72, (0xff, 0x5b, 0x4a))):
        bx = kx0 + kw * rx
        by = ky0 + kh * 0.02
        rr = 4.2 * K
        d.ellipse([bx - rr, by - rr, bx + rr, by + rr], fill=ZOL_SV + (255,), outline=ZOL_NZ + (255,))
    for rx in (0.22, 0.50, 0.78):
        bx = kx0 + kw * rx
        by = ky1 - kh * 0.15
        rr = 4.6 * K
        d.ellipse([bx - rr, by - rr, bx + rr, by + rr], fill=cvet_kamnya(rx) + (255,),
                  outline=(0x6b, 0x3f, 0x02, 255))
        d.ellipse([bx - rr * 0.45, by - rr * 0.55, bx + rr * 0.1, by - rr * 0.05],
                  fill=(255, 255, 255, 150))

    # блик на короне
    bl = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    ImageDraw.Draw(bl).polygon([(kx0 + kw * 0.06, ky1 - kh * 0.34), (kx0 + kw * 0.94, ky1 - kh * 0.34),
                                (kx0 + kw * 0.90, ky1 - kh * 0.22), (kx0 + kw * 0.10, ky1 - kh * 0.22)],
                               fill=(0xff, 0xf6, 0xd5, 120))
    img.alpha_composite(bl.filter(ImageFilter.GaussianBlur(1.2 * K)))

    sdat(img, w, h, 'pob_korona.png')


def cvet_kamnya(rx):
    if rx < 0.35:
        return (0x3e, 0xc4, 0xff)
    if rx < 0.65:
        return (0xff, 0x4d, 0x3c)
    return (0x3e, 0xc4, 0xff)


# ======================================================================
#  синяя лента с надписью
# ======================================================================
def lenta(w=340, h=74):
    img = holst(w, h)
    W, H = w * K, h * K
    d = ImageDraw.Draw(img)
    vy0, vy1 = H * 0.17, H * 0.80
    hvost = W * 0.085

    # хвосты по краям (уходят вниз и назад)
    for znak in (-1, 1):
        if znak < 0:
            pts = [(0, vy0 + H * 0.12), (hvost * 1.9, vy0 + H * 0.02),
                   (hvost * 1.9, vy1 + H * 0.10), (0, vy1 + H * 0.20),
                   (hvost * 0.62, (vy0 + vy1) / 2 + H * 0.16)]
        else:
            pts = [(W, vy0 + H * 0.12), (W - hvost * 1.9, vy0 + H * 0.02),
                   (W - hvost * 1.9, vy1 + H * 0.10), (W, vy1 + H * 0.20),
                   (W - hvost * 0.62, (vy0 + vy1) / 2 + H * 0.16)]
        m = Image.new('L', (W, H), 0)
        ImageDraw.Draw(m).polygon(pts, fill=255)
        img.alpha_composite(zalit(m, [(0, SIN_TM), (0.5, SIN_NZ), (1, (0x08, 0x25, 0x4b))]))
        d.polygon(pts, outline=(0x06, 0x1c, 0x38, 255), width=int(1.6 * K))

    # основное полотно
    m = Image.new('L', (W, H), 0)
    ImageDraw.Draw(m).rounded_rectangle([hvost, vy0, W - hvost, vy1], 3 * K, fill=255)
    img.alpha_composite(zalit(m, [(0, SIN_SV), (0.16, SIN), (0.52, SIN), (0.60, SIN_TM), (1, (0x10, 0x3f, 0x79))]))
    d.rounded_rectangle([hvost, vy0, W - hvost, vy1], 3 * K,
                        outline=(0x06, 0x1c, 0x38, 255), width=int(1.8 * K))
    # верхний блик
    bl = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    ImageDraw.Draw(bl).rounded_rectangle([hvost + 3 * K, vy0 + 2.5 * K, W - hvost - 3 * K, vy0 + H * 0.17],
                                         2 * K, fill=(0xcf, 0xec, 0xff, 110))
    img.alpha_composite(bl.filter(ImageFilter.GaussianBlur(1.0 * K)))
    # складки у краёв полотна
    for znak in (-1, 1):
        x = hvost if znak < 0 else W - hvost
        sk = Image.new('RGBA', (W, H), (0, 0, 0, 0))
        ImageDraw.Draw(sk).polygon([(x, vy0), (x + znak * 9 * K, vy0 + 3 * K),
                                    (x + znak * 9 * K, vy1 - 3 * K), (x, vy1)],
                                   fill=(0x07, 0x2a, 0x55, 120))
        img.alpha_composite(sk.filter(ImageFilter.GaussianBlur(1.6 * K)))

    sdat(img, w, h, 'pob_lenta.png')


# ======================================================================
#  значки наград
# ======================================================================
def znachki():
    def kadr(n=44):
        return holst(n, n), n * K

    # монета
    img, N = kadr()
    d = ImageDraw.Draw(img)
    pol = N * 0.5
    r = N * 0.43
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).ellipse([pol - r, pol - r, pol + r, pol + r], fill=255)
    img.alpha_composite(zalit(m, [(0, ZOL_SV), (0.38, ZOL), (1, ZOL_TM)]))
    d.ellipse([pol - r, pol - r, pol + r, pol + r], outline=ZOL_NZ + (255,), width=int(1.8 * K))
    r2 = r * 0.72
    d.ellipse([pol - r2, pol - r2, pol + r2, pol + r2], outline=(0xd3, 0x9b, 0x22, 255), width=int(1.4 * K))
    # знак внутри - маленькая корона
    kk = [(pol - r2 * 0.58, pol + r2 * 0.42), (pol - r2 * 0.58, pol - r2 * 0.10),
          (pol - r2 * 0.28, pol + r2 * 0.14), (pol, pol - r2 * 0.44),
          (pol + r2 * 0.28, pol + r2 * 0.14), (pol + r2 * 0.58, pol - r2 * 0.10),
          (pol + r2 * 0.58, pol + r2 * 0.42)]
    d.polygon(kk, fill=(0xa0, 0x6c, 0x0d, 255))
    d.ellipse([pol - r * 0.62, pol - r * 0.74, pol - r * 0.06, pol - r * 0.30], fill=(255, 255, 255, 110))
    sdat(img, 44, 44, 'pob_moneta.png')

    # самоцвет
    img, N = kadr()
    d = ImageDraw.Draw(img)
    c = N * 0.5
    r = N * 0.42
    verh = [(c, c - r), (c + r * 0.88, c - r * 0.22), (c + r * 0.55, c + r * 0.85),
            (c - r * 0.55, c + r * 0.85), (c - r * 0.88, c - r * 0.22)]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(verh, fill=255)
    img.alpha_composite(zalit(m, [(0, (0xf2, 0xa8, 0xff)), (0.4, FIOL), (1, FIOL_TM)]))
    d.polygon(verh, outline=(0x5e, 0x12, 0x74, 255), width=int(1.8 * K))
    d.polygon([(c, c - r), (c + r * 0.34, c - r * 0.06), (c, c + r * 0.3), (c - r * 0.34, c - r * 0.06)],
              fill=(0xf7, 0xc7, 0xff, 190))
    d.polygon([(c, c + r * 0.3), (c + r * 0.34, c - r * 0.06), (c + r * 0.55, c + r * 0.85)],
              fill=(0x9d, 0x33, 0xb8, 220))
    sdat(img, 44, 44, 'pob_kamen.png')

    # слиток
    img, N = kadr()
    d = ImageDraw.Draw(img)
    verh = [(N * 0.30, N * 0.34), (N * 0.70, N * 0.34), (N * 0.84, N * 0.52), (N * 0.16, N * 0.52)]
    bok = [(N * 0.16, N * 0.52), (N * 0.84, N * 0.52), (N * 0.84, N * 0.74), (N * 0.16, N * 0.74)]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(bok, fill=255)
    img.alpha_composite(zalit(m, [(0, ZOL), (1, ZOL_NZ)]))
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(verh, fill=255)
    img.alpha_composite(zalit(m, [(0, ZOL_SV), (1, ZOL)]))
    d.polygon(verh, outline=ZOL_NZ + (255,), width=int(1.6 * K))
    d.polygon(bok, outline=ZOL_NZ + (255,), width=int(1.6 * K))
    sdat(img, 44, 44, 'pob_slitok.png')

    # мешок добычи
    img, N = kadr()
    d = ImageDraw.Draw(img)
    telo = [N * 0.14, N * 0.34, N * 0.86, N * 0.92]
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).rounded_rectangle(telo, N * 0.30, fill=255)
    img.alpha_composite(zalit(m, [(0, (0xb0, 0x82, 0x4a)), (0.4, (0x8a, 0x5f, 0x2e)), (1, (0x4e, 0x33, 0x14))]))
    d.rounded_rectangle(telo, N * 0.30, outline=(0x33, 0x20, 0x0c, 255), width=int(1.8 * K))
    d.rectangle([N * 0.30, N * 0.22, N * 0.70, N * 0.40], fill=(0x6b, 0x47, 0x1f, 255),
                outline=(0x33, 0x20, 0x0c, 255), width=int(1.6 * K))
    d.line([(N * 0.24, N * 0.33), (N * 0.76, N * 0.33)], fill=(0xd8, 0xb0, 0x5c, 255), width=int(2.6 * K))
    d.ellipse([N * 0.40, N * 0.52, N * 0.60, N * 0.72], fill=ZOL + (255,), outline=ZOL_NZ + (255,))
    sdat(img, 44, 44, 'pob_meshok.png')

    # клевер удачи
    img, N = kadr()
    d = ImageDraw.Draw(img)
    c = N * 0.5
    for i in range(4):
        a = math.pi / 4 + i * math.pi / 2
        px = c + math.cos(a) * N * 0.19
        py = c + math.sin(a) * N * 0.19 - N * 0.04
        rr = N * 0.20
        d.ellipse([px - rr, py - rr, px + rr, py + rr], fill=ZEL + (255,), outline=ZEL_TM + (255,))
        d.ellipse([px - rr * 0.8, py - rr * 0.8, px + rr * 0.2, py + rr * 0.2], fill=ZEL_SV + (120,))
    d.line([(c, c + N * 0.14), (c + N * 0.10, c + N * 0.42)], fill=ZEL_TM + (255,), width=int(2.4 * K))
    sdat(img, 44, 44, 'pob_klever.png')

    # звезда опыта
    img, N = kadr()
    img.alpha_composite(svechenie(N, N, N * 0.5, N * 0.5, N * 0.52, (0xff, 0xd1, 0x4f), 120))
    d = ImageDraw.Draw(img)
    c = N * 0.5
    R, r = N * 0.46, N * 0.20
    pts = []
    for i in range(10):
        a = -math.pi / 2 + i * math.pi / 5
        rr = R if i % 2 == 0 else r
        pts.append((c + math.cos(a) * rr, c + math.sin(a) * rr))
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).polygon(pts, fill=255)
    img.alpha_composite(zalit(m, [(0, (0xff, 0xf3, 0xc0)), (0.35, ZOL), (1, (0xd9, 0x8a, 0x10))]))
    d.polygon(pts, outline=(0x8a, 0x55, 0x05, 255), width=int(1.8 * K))
    d.polygon([(c, c - R * 0.86), (c + r * 0.5, c - r * 0.1), (c, c + r * 0.25), (c - r * 0.5, c - r * 0.1)],
              fill=(0xff, 0xfa, 0xe4, 170))
    sdat(img, 44, 44, 'pob_zvezda.png')


# ======================================================================
#  круглые кнопки карточки
# ======================================================================
def knopka(imya, stops, glif, n=72):
    img = holst(n, n)
    N = n * K
    d = ImageDraw.Draw(img)
    c = N / 2
    r = N * 0.46
    # тёмный обод
    d.ellipse([c - r - 2.5 * K, c - r - 2.5 * K, c + r + 2.5 * K, c + r + 2.5 * K],
              fill=(0x1b, 0x23, 0x2c, 255))
    m = Image.new('L', (N, N), 0)
    ImageDraw.Draw(m).ellipse([c - r, c - r, c + r, c + r], fill=255)
    img.alpha_composite(zalit(m, stops))
    # внутренняя тень снизу
    tn = Image.new('RGBA', (N, N), (0, 0, 0, 0))
    ImageDraw.Draw(tn).ellipse([c - r, c - r * 0.1, c + r, c + r * 1.5], fill=(0, 0, 0, 90))
    tn = tn.filter(ImageFilter.GaussianBlur(4 * K))
    tn.putalpha(Image.fromarray(np.minimum(np.array(tn.getchannel('A')), np.array(m))))
    img.alpha_composite(tn)
    # блик сверху
    bl = Image.new('RGBA', (N, N), (0, 0, 0, 0))
    ImageDraw.Draw(bl).ellipse([c - r * 0.78, c - r * 0.86, c + r * 0.78, c - r * 0.06],
                               fill=(255, 255, 255, 105))
    bl = bl.filter(ImageFilter.GaussianBlur(2.2 * K))
    img.alpha_composite(bl)

    bel = (255, 255, 255, 255)
    if glif == 'strelka':
        tol = N * 0.115
        d.line([(c - N * 0.17, c), (c + N * 0.10, c)], fill=bel, width=int(tol))
        d.polygon([(c + N * 0.26, c), (c + N * 0.02, c - N * 0.17), (c + N * 0.02, c + N * 0.17)], fill=bel)
    elif glif == 'krug':
        tol = N * 0.105
        rr = N * 0.235
        d.arc([c - rr, c - rr, c + rr, c + rr], 125, 60, fill=bel, width=int(tol))
        d.polygon([(c + rr * 0.44, c - rr * 1.30), (c + rr * 1.32, c - rr * 1.02),
                   (c + rr * 0.72, c - rr * 0.32)], fill=bel)
    elif glif == 'dom':
        kr = [(c, c - N * 0.26), (c + N * 0.28, c - N * 0.01), (c - N * 0.28, c - N * 0.01)]
        d.polygon(kr, fill=bel)
        d.rectangle([c - N * 0.19, c - N * 0.03, c + N * 0.19, c + N * 0.24], fill=bel)
        d.rectangle([c - N * 0.07, c + N * 0.06, c + N * 0.07, c + N * 0.24],
                    fill=(0x1b, 0x23, 0x2c, 255))
    sdat(img, n, n, imya)


if __name__ == '__main__':
    bumaga()
    ramka()
    vetka()
    vetka(zerkalo=True)
    korona()
    lenta()
    znachki()
    knopka('pob_knopka_zel.png', [(0, ZEL_SV), (0.35, ZEL), (1, ZEL_TM)], 'strelka')
    knopka('pob_knopka_sin.png', [(0, SIN_SV), (0.35, SIN), (1, SIN_TM)], 'dom')
    print('готово')

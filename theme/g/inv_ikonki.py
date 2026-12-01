# -*- coding: utf-8 -*-
"""Иконки разделов инвентаря.

Рисуем их сами, в том же золотом стиле, что и эмблемы em_*.png:
картинок предметов (shmot/) в репозитории нет, а у плиточного
инвентаря должны быть свои значки, которые точно есть на сервере.

Запуск:  python3 theme/g/inv_ikonki.py
Результат: theme/g/inv/*.png, 44x44, прозрачный фон.
"""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

import interfejs as I  # noqa: E402  (путь дополняем выше)

PAPKA = 'inv/'
RAZMER = 44


def sdat(imya, risuj):
    """Золотой силуэт 44x44 рядом с остальной графикой темы."""
    I.emblema(PAPKA + imya, risuj, RAZMER)


# --- силуэты: рисуем белым по маске, вырезаем нулём -------------------

def _shit(d, N):
    d.polygon([(N * 0.50, N * 0.03), (N * 0.91, N * 0.15), (N * 0.88, N * 0.47),
               (N * 0.77, N * 0.71), (N * 0.50, N * 0.97), (N * 0.23, N * 0.71),
               (N * 0.12, N * 0.47), (N * 0.09, N * 0.15)], fill=255)
    d.ellipse([N * 0.39, N * 0.34, N * 0.61, N * 0.56], fill=0)
    d.line([(N * 0.50, N * 0.12), (N * 0.50, N * 0.34)], fill=0, width=int(1.6 * I.K))
    d.line([(N * 0.50, N * 0.56), (N * 0.50, N * 0.88)], fill=0, width=int(1.6 * I.K))


def _dospeh(d, N):
    d.polygon([(N * 0.30, N * 0.12), (N * 0.50, N * 0.24), (N * 0.70, N * 0.12),
               (N * 0.88, N * 0.24), (N * 0.82, N * 0.60), (N * 0.70, N * 0.94),
               (N * 0.30, N * 0.94), (N * 0.18, N * 0.60), (N * 0.12, N * 0.24)], fill=255)
    d.ellipse([N * 0.38, N * 0.04, N * 0.62, N * 0.24], fill=0)
    d.rectangle([N * 0.20, N * 0.62, N * 0.80, N * 0.68], fill=0)
    d.line([(N * 0.50, N * 0.28), (N * 0.50, N * 0.60)], fill=0, width=int(1.5 * I.K))


def _shtany(d, N):
    d.rectangle([N * 0.20, N * 0.08, N * 0.80, N * 0.26], fill=255)
    d.polygon([(N * 0.20, N * 0.26), (N * 0.47, N * 0.26), (N * 0.45, N * 0.94),
               (N * 0.22, N * 0.94)], fill=255)
    d.polygon([(N * 0.53, N * 0.26), (N * 0.80, N * 0.26), (N * 0.78, N * 0.94),
               (N * 0.55, N * 0.94)], fill=255)
    d.polygon([(N * 0.47, N * 0.26), (N * 0.53, N * 0.26), (N * 0.50, N * 0.44)], fill=255)
    d.rectangle([N * 0.20, N * 0.14, N * 0.80, N * 0.19], fill=0)


def _rukavicy(d, N):
    d.rounded_rectangle([N * 0.22, N * 0.28, N * 0.80, N * 0.74], N * 0.12, fill=255)
    for x in (0.26, 0.43, 0.60):
        d.rounded_rectangle([N * x, N * 0.10, N * (x + 0.14), N * 0.34], N * 0.06, fill=255)
    d.ellipse([N * 0.06, N * 0.42, N * 0.30, N * 0.66], fill=255)
    d.rounded_rectangle([N * 0.20, N * 0.74, N * 0.82, N * 0.92], N * 0.05, fill=255)
    d.line([(N * 0.22, N * 0.76), (N * 0.80, N * 0.76)], fill=0, width=int(1.5 * I.K))


def _sapogi(d, N):
    d.rounded_rectangle([N * 0.26, N * 0.06, N * 0.60, N * 0.64], N * 0.05, fill=255)
    d.polygon([(N * 0.26, N * 0.60), (N * 0.60, N * 0.60), (N * 0.90, N * 0.78),
               (N * 0.90, N * 0.92), (N * 0.26, N * 0.92)], fill=255)
    d.line([(N * 0.28, N * 0.86), (N * 0.88, N * 0.86)], fill=0, width=int(1.6 * I.K))
    d.line([(N * 0.28, N * 0.18), (N * 0.58, N * 0.18)], fill=0, width=int(1.5 * I.K))


def _plash(d, N):
    d.polygon([(N * 0.30, N * 0.08), (N * 0.70, N * 0.08), (N * 0.76, N * 0.24),
               (N * 0.24, N * 0.24)], fill=255)
    d.polygon([(N * 0.24, N * 0.22), (N * 0.76, N * 0.22), (N * 0.94, N * 0.94),
               (N * 0.70, N * 0.86), (N * 0.50, N * 0.96), (N * 0.30, N * 0.86),
               (N * 0.06, N * 0.94)], fill=255)
    d.ellipse([N * 0.44, N * 0.10, N * 0.56, N * 0.22], fill=0)
    d.line([(N * 0.50, N * 0.30), (N * 0.50, N * 0.84)], fill=0, width=int(1.4 * I.K))


def _amulet(d, N):
    d.arc([N * 0.10, N * 0.02, N * 0.90, N * 0.70], 180, 360, fill=255, width=int(2.4 * I.K))
    d.polygon([(N * 0.50, N * 0.30), (N * 0.80, N * 0.58), (N * 0.50, N * 0.98),
               (N * 0.20, N * 0.58)], fill=255)
    d.line([(N * 0.26, N * 0.58), (N * 0.74, N * 0.58)], fill=0, width=int(1.2 * I.K))
    d.line([(N * 0.50, N * 0.34), (N * 0.50, N * 0.58)], fill=0, width=int(1.2 * I.K))


def _serga(d, N):
    d.ellipse([N * 0.28, N * 0.04, N * 0.72, N * 0.48], fill=255)
    d.ellipse([N * 0.36, N * 0.12, N * 0.64, N * 0.40], fill=0)
    d.polygon([(N * 0.50, N * 0.42), (N * 0.68, N * 0.64), (N * 0.50, N * 0.96),
               (N * 0.32, N * 0.64)], fill=255)


def _kolco(d, N):
    d.ellipse([N * 0.16, N * 0.32, N * 0.84, N * 0.96], fill=255)
    d.ellipse([N * 0.29, N * 0.45, N * 0.71, N * 0.87], fill=0)
    d.polygon([(N * 0.50, N * 0.04), (N * 0.68, N * 0.24), (N * 0.50, N * 0.46),
               (N * 0.32, N * 0.24)], fill=255)
    d.line([(N * 0.36, N * 0.24), (N * 0.64, N * 0.24)], fill=0, width=int(1.3 * I.K))


def _soulshot(d, N):
    d.polygon([(N * 0.50, N * 0.02), (N * 0.74, N * 0.26), (N * 0.74, N * 0.72),
               (N * 0.50, N * 0.98), (N * 0.26, N * 0.72), (N * 0.26, N * 0.26)], fill=255)
    d.line([(N * 0.28, N * 0.27), (N * 0.72, N * 0.27)], fill=0, width=int(1.3 * I.K))
    d.line([(N * 0.28, N * 0.71), (N * 0.72, N * 0.71)], fill=0, width=int(1.3 * I.K))
    d.line([(N * 0.50, N * 0.28), (N * 0.50, N * 0.70)], fill=0, width=int(1.3 * I.K))


def _resursy(d, N):
    d.polygon([(N * 0.28, N * 0.18), (N * 0.68, N * 0.18), (N * 0.78, N * 0.44),
               (N * 0.18, N * 0.44)], fill=255)
    d.polygon([(N * 0.08, N * 0.52), (N * 0.92, N * 0.52), (N * 0.98, N * 0.90),
               (N * 0.02, N * 0.90)], fill=255)
    d.line([(N * 0.50, N * 0.54), (N * 0.50, N * 0.88)], fill=0, width=int(1.8 * I.K))
    d.line([(N * 0.22, N * 0.22), (N * 0.64, N * 0.22)], fill=0, width=int(1.4 * I.K))


if __name__ == '__main__':
    os.makedirs(I.OUT + PAPKA, exist_ok=True)
    # часть значков уже нарисована для эмблем - берём их готовыми
    sdat('oruzhie.png', I._mech_zol)
    sdat('shlem.png', I._shlem)
    sdat('recept.png', I._svitok)
    sdat('shema.png', I._shesteryonka)
    sdat('pitomec.png', I._lapa)
    sdat('shit.png', _shit)
    sdat('dospeh.png', _dospeh)
    sdat('shtany.png', _shtany)
    sdat('rukavicy.png', _rukavicy)
    sdat('sapogi.png', _sapogi)
    sdat('plash.png', _plash)
    sdat('amulet.png', _amulet)
    sdat('serga.png', _serga)
    sdat('kolco.png', _kolco)
    sdat('soulshot.png', _soulshot)
    sdat('resursy.png', _resursy)
    print('готово')

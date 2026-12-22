#!/usr/bin/env python3
"""Build app/views/partials/hero_scene.php: the animated hero illustration.

The brand mark (public/_bk/img/mark.svg, two potrace paths) is split into its
subpaths and re-projected into scene coordinates so each piece (cover + arrow,
pages, bars, dollar) can be animated on its own. Everything else in the scene
is drawn here by hand in the same flat style as the header artwork.

    python3 tools/build_hero_scene.py
"""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
MARK = (ROOT / 'public/_bk/img/mark.svg').read_text()

W, H = 720, 540
S, OX, OY = 0.34, 178, 62           # mark scale + offset inside the scene
SPINE = (OX + 584 * S, OY + 818 * S)

BLUE, BLUE_DK, NAVY, GREEN, GREEN_DK = '#036E9A', '#0A4F78', '#0B2B40', '#7BC73E', '#4E9A1F'
SKY, SKY2, LINE = '#F2F8FC', '#E3F0F8', '#CFE2EE'


def proj(d):
    out, nums = [], iter(re.findall(r'[A-Za-z]|-?\d+\.?\d*', d))
    toggle = 0
    for tok in nums:
        if tok.isalpha():
            out.append(tok); toggle = 0; continue
        v = float(tok)
        v = OX + v * S if toggle == 0 else OY + v * S
        toggle ^= 1
        out.append(f'{v:.1f}')
    return ' '.join(out).replace(' Z', 'Z')


subs = []
for fill, d in re.findall(r'<path fill="([^"]+)" fill-rule="evenodd" d="([^"]+)"', MARK):
    for sp in re.findall(r'M[^M]*', d):
        subs.append((fill, proj(sp.strip())))
# index map (see tools note): 0 lower-right green page, 1 tall bar, 2 green page,
# 3 mid bar, 4 short bar, 5 cover + arrow, 6 inner blue page, 7 blue page,
# 8 dollar body, 9/10 dollar counters
P = {i: d for i, (f, d) in enumerate(subs)}


def leaf(x, y, w, h, r):
    """Rect with rounded top-left + bottom-right, sharp top-right + bottom-left."""
    return (f'M{x},{y + r} Q{x},{y} {x + r},{y} H{x + w} V{y + h - r} '
            f'Q{x + w},{y + h} {x + w - r},{y + h} H{x} Z')


def lines(x, y, widths, gap=13, color=LINE, sw=6):
    return ''.join(f'<path d="M{x},{y + i * gap} h{w}" stroke="{color}" stroke-width="{sw}" stroke-linecap="round"/>'
                   for i, w in enumerate(widths))


def leaf_shape(cx, cy, length, width, angle, cls):
    # almond leaf with a midrib, drawn pointing up then rotated
    l, w = length, width
    d = f'M0,0 C{w},{-l * .3} {w * .8},{-l * .8} 0,{-l} C{-w * .8},{-l * .8} {-w},{-l * .3} 0,0Z'
    return (f'<g transform="translate({cx} {cy}) rotate({angle})"><g class="{cls}">'
            f'<path d="{d}" fill="{GREEN}"/><path d="M0,-4 L0,{-l * .82}" stroke="#5FAE2A" stroke-width="2.4" stroke-linecap="round" fill="none"/></g></g>')


svg = []
a = svg.append
a(f'<svg class="scene" viewBox="0 0 {W} {H}" xmlns="http://www.w3.org/2000/svg" role="img" aria-labelledby="scene-t">')
a('<title id="scene-t">An open ledger growing into a bar chart, with bookkeeper profiles under a magnifying glass</title>')
a(f'<defs><radialGradient id="sg" cx="55%" cy="45%" r="60%"><stop offset="0" stop-color="#fff"/><stop offset=".6" stop-color="{SKY2}"/><stop offset="1" stop-color="{SKY2}" stop-opacity="0"/></radialGradient>'
  f'<filter id="sh" x="-20%" y="-20%" width="140%" height="160%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="{NAVY}" flood-opacity=".12"/></filter></defs>')

# backdrop
a(f'<ellipse class="s-bg" cx="380" cy="290" rx="330" ry="250" fill="url(#sg)"/>')
a(f'<ellipse class="s-floor" cx="390" cy="506" rx="250" ry="16" fill="{NAVY}" fill-opacity=".07"/>')

# report cards (left, behind the mark)
a('<g class="s-rep s-rep1"><g class="fl fl-a">')
a(f'<path d="{leaf(28, 150, 168, 118, 18)}" fill="#fff" filter="url(#sh)"/>')
a(f'<circle cx="74" cy="208" r="28" fill="{BLUE}"/>')
a(f'<path class="s-pie" d="M74,208 L74,180 A28,28 0 0 1 100.6,199.3Z" fill="{GREEN}"/>')
a(lines(116, 192, [58, 46, 52], 15, '#BFD8E8'))
a('</g></g>')
a('<g class="s-rep s-rep2"><g class="fl fl-b">')
a(f'<path d="{leaf(52, 284, 176, 128, 18)}" fill="#fff" filter="url(#sh)"/>')
a(lines(72, 306, [70, 48], 14, '#BFD8E8'))
a(f'<path d="M72,396 h136" stroke="{LINE}" stroke-width="2"/>')
a(f'<polyline class="s-trend" points="76,384 106,366 132,374 160,350 188,338 204,326" fill="none" stroke="{BLUE}" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" pathLength="1"/>')
for x, y in [(106, 366), (132, 374), (160, 350), (188, 338)]:
    a(f'<circle class="s-dot" cx="{x}" cy="{y}" r="5" fill="#fff" stroke="{BLUE}" stroke-width="3"/>')
a('</g></g>')

# the mark: cover swings open, pages fan, bars rise, dollar pops
a('<g class="s-mark">')
for i in (0, 7, 2, 6):  # right-hand pages, back to front
    fill = GREEN if i in (0, 2) else BLUE
    a(f'<path class="s-page s-page{i}" d="{P[i]}" fill="{fill}" fill-rule="evenodd"/>')
a(f'<path class="s-cover" d="{P[5]}" fill="{BLUE}" fill-rule="evenodd"/>')
for n, i in enumerate((4, 3, 1)):
    a(f'<path class="s-bar s-bar{n}" d="{P[i]}" fill="{GREEN}" fill-rule="evenodd"/>')
a(f'<g class="s-dollar"><path d="{P[8]}" fill="{BLUE}" fill-rule="evenodd"/><path d="{P[9]}" fill="{BLUE}"/><path d="{P[10]}" fill="{BLUE}"/></g>')
tip = (OX + 662 * S, OY + 10 * S)
a(f'<circle class="s-ping" cx="{tip[0]:.1f}" cy="{tip[1]:.1f}" r="16" fill="none" stroke="{GREEN}" stroke-width="3"/>')
a('</g>')

# open ledger book (front)
a('<g class="s-ledger">')
a(f'<path d="M248,412 Q312,396 384,420 L384,500 Q312,478 236,492Z" fill="#fff" stroke="{BLUE}" stroke-width="5" stroke-linejoin="round"/>')
a(f'<path d="M384,420 Q456,396 520,412 L532,492 Q456,478 384,500Z" fill="#fff" stroke="{BLUE}" stroke-width="5" stroke-linejoin="round"/>')
for k in range(1, 5):
    t = k / 5
    a(f'<path d="M{248 - 12 * t:.1f},{412 + 80 * t:.1f} Q{312},{396 + 82 * t:.1f} 384,{420 + 80 * t:.1f}" fill="none" stroke="{LINE}" stroke-width="1.6"/>')
    a(f'<path d="M384,{420 + 80 * t:.1f} Q{456},{396 + 82 * t:.1f} {520 + 12 * t:.1f},{412 + 80 * t:.1f}" fill="none" stroke="{LINE}" stroke-width="1.6"/>')
for x in (290, 336, 432, 478):
    a(f'<path d="M{x},{404 + (6 if x in (336, 432) else 0)} L{x - 4 if x < 384 else x + 4},{488}" stroke="{LINE}" stroke-width="1.6"/>')
a(f'<path d="M384,420 V500" stroke="{BLUE_DK}" stroke-width="3"/>')
a(f'<path class="s-ribbon" d="M404,494 v30 l9,-8 l9,8 v-32" fill="{GREEN}"/>')
a('</g>')

# bookkeeper profile cards (right)
def profile(x, y, cls, avatar):
    g = [f'<g class="s-prof {cls}"><g class="fl {"fl-c" if cls == "s-profA" else "fl-d"}">',
         f'<path d="{leaf(x, y, 168, 92, 18)}" fill="#fff" filter="url(#sh)"/>',
         f'<circle cx="{x + 38}" cy="{y + 46}" r="24" fill="{avatar}"/>',
         f'<circle cx="{x + 38}" cy="{y + 39}" r="9" fill="#fff"/>',
         f'<path d="M{x + 22},{y + 63} q16,-20 32,0" fill="#fff"/>',
         lines(x + 76, y + 33, [72, 56, 40], 13, '#BFD8E8')]
    return g


for part in profile(530, 136, 's-profA', BLUE):
    a(part)
a('</g></g>')
for part in profile(544, 250, 's-profB', GREEN):
    a(part)
a(f'<g class="s-match"><circle cx="700" cy="258" r="15" fill="{GREEN_DK}"/><path d="M693,258 l5,5 l9,-10" fill="none" stroke="#fff" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></g>')
a('</g></g>')

# calculator
a(f'<g class="s-calc"><g transform="rotate(-8 600 456)">')
a(f'<path d="{leaf(548, 392, 112, 136, 16)}" fill="{BLUE}" filter="url(#sh)"/>')
a(f'<rect x="562" y="406" width="84" height="26" rx="5" fill="#DDEFFA"/>')
a(f'<path class="s-calc-n" d="M600,420 h36" stroke="{BLUE_DK}" stroke-width="5" stroke-linecap="round"/>')
for r in range(3):
    for c in range(4):
        x, y = 562 + c * 22, 442 + r * 26
        fill = GREEN if (r, c) == (2, 3) else '#8EC3E3'
        a(f'<rect x="{x}" y="{y}" width="16" height="18" rx="4" fill="{fill}"/>')
a('</g></g>')

# leaves
a('<g class="s-leaves">')
a(leaf_shape(224, 470, 58, 22, -32, 'lf lf1'))
a(leaf_shape(232, 474, 44, 17, 8, 'lf lf2'))
a(leaf_shape(690, 140, 46, 18, 24, 'lf lf3'))
a(leaf_shape(676, 142, 34, 13, -18, 'lf lf4'))
a('</g>')

# magnifier: arrives, checks card A, settles on card B
a('<g class="s-mag" transform="translate(584 296)"><g class="s-mag-move">')
a(f'<rect x="-6" y="30" width="13" height="54" rx="6.5" fill="{GREEN}" transform="rotate(-40)"/>')
a(f'<circle r="34" fill="#fff" fill-opacity=".35" stroke="{BLUE}" stroke-width="8"/>')
a(f'<path d="M-18,-14 a22,22 0 0 1 14,-10" stroke="#fff" stroke-width="5" stroke-linecap="round" fill="none" opacity=".9"/>')
a('</g></g>')

a('</svg>')

php = ('<?php /* Generated by tools/build_hero_scene.py. Edit the script, not this file. */ ?>\n'
       + '\n'.join(svg) + '\n')
out = ROOT / 'app/views/partials/hero_scene.php'
out.write_text(php)
print('wrote', out, len(php), 'bytes; spine', SPINE)

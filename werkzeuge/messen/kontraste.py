#!/usr/bin/env python3
"""Kontrastverhältnisse (WCAG 2.x) der Farbpaare, die axe nicht selbst entscheiden kann.

Betrifft die gezeichnete Übersichtskarte (SVG) und Tabellenzellen in waagerecht scrollbaren
Bereichen am Telefon. Aufruf: kontraste.py <ausgabe.json>
"""
import json
import sys


def leuchtdichte(hex_farbe):
    werte = [int(hex_farbe[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    lin = [w / 12.92 if w <= 0.04045 else ((w + 0.055) / 1.055) ** 2.4 for w in werte]
    return 0.2126 * lin[0] + 0.7152 * lin[1] + 0.0722 * lin[2]


def kontrast(a, b):
    la, lb = sorted((leuchtdichte(a), leuchtdichte(b)), reverse=True)
    return round((la + 0.05) / (lb + 0.05), 2)


PAARE = [
    ("Karte: Ortsnamen auf der Kreisfläche", "#4a5659", "#e4eee1", 4.5),
    ("Karte: Ortsnamen auf dem Kartenhintergrund", "#4a5659", "#f6faf4", 4.5),
    ("Karte: Nummer auf Standort-Punkt", "#ffffff", "#0b5866", 4.5),
    ("Karte: Nummer auf nicht hervorgehobenem Punkt", "#ffffff", "#5a6a6d", 4.5),
    ("Karte: Kreisgrenze gegen Hintergrund (Grafik, 3:1)", "#6b7b7e", "#f6faf4", 3.0),
    ("Tabelle: Text auf Weiß", "#1b2426", "#ffffff", 4.5),
    ("Tabelle: Text auf Zebrastreifen", "#1b2426", "#f6f9f9", 4.5),
    ("Tabelle: Verweis auf Zebrastreifen", "#0b5866", "#f6f9f9", 4.5),
    ("Tabelle: Kopfzeile Weiß auf Petrol", "#ffffff", "#0b5866", 4.5),
    ("Etikett „offen“", "#ffffff", "#1d5e33", 4.5),
    ("Etikett „beendet“", "#2c3436", "#e6e9ea", 4.5),
    ("Etikett „Intern“", "#ffffff", "#5b2e83", 4.5),
]

ergebnis = [{"paar": n, "vorne": v, "hinten": h, "verhaeltnis": kontrast(v, h), "mindestens": m, "ok": kontrast(v, h) >= m} for n, v, h, m in PAARE]
with open(sys.argv[1], "w", encoding="utf-8") as f:
    json.dump(ergebnis, f, indent=1, ensure_ascii=False)
for e in ergebnis:
    print(f"{e['verhaeltnis']:5.2f}:1  {'ok ' if e['ok'] else 'NEIN'}  {e['paar']}")

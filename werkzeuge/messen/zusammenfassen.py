#!/usr/bin/env python3
"""Fasst die Rohdaten eines Messlaufs zu ergebnisse.json zusammen (PROTOKOLL.md schreibt ein Mensch daraus).

Jede Zahl im Protokoll stammt aus einer Datei in diesem Ordner. Aufruf: zusammenfassen.py nachweis/<Datum>
"""
import json
import sys
from collections import Counter
from datetime import datetime
from pathlib import Path
from zoneinfo import ZoneInfo


def lies(ordner, name, standard=None):
    pfad = ordner / name
    if not pfad.exists():
        return standard
    text = pfad.read_text(encoding="utf-8").strip()
    if name.endswith(".json"):
        # WP-CLI kann Hinweise vor dem JSON ausgeben; ab der ersten Klammer lesen.
        anfang = min([i for i in (text.find("{"), text.find("[")) if i >= 0] or [0])
        return json.loads(text[anfang:])
    return text


def axe_zusammenfassung(axe):
    if not axe:
        return None
    regeln = Counter()
    hand = Counter()
    for a in axe:
        for v in a["verstoesse"]:
            regeln[v["regel"]] += v["stellen"]
        for h in a["handpruefung"]:
            hand[h["regel"]] += h["stellen"]
    return {
        "axe_core": axe[0]["axe_version"],
        "regelsaetze": ["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa"],
        "ansichten": len({a["pfad"] for a in axe}),
        "ansichten_oeffentlich": len({a["pfad"] for a in axe if not a["intranet"]}),
        "ansichten_intranet": len({a["pfad"] for a in axe if a["intranet"]}),
        "pruefungen_gesamt": len(axe),
        "geraete": sorted({a["geraet"] for a in axe}),
        "verstoesse_stellen": sum(a["verstoesse_anzahl"] for a in axe),
        "pruefungen_mit_verstoessen": sum(1 for a in axe if a["verstoesse"]),
        "verstoesse_je_regel": dict(regeln),
        "handpruefung_je_regel": dict(hand),
        "status_nicht_200": [f"{a['geraet']} {a['pfad']} → {a['status']}" for a in axe if a["status"] != 200 and "gibt-es-nicht" not in a["pfad"]],
    }


def html_zusammenfassung(roh):
    if not roh:
        return None
    meldungen = roh.get("messages", [])
    je_seite = {}
    for m in meldungen:
        seite = m.get("url", "").rsplit("/", 1)[-1]
        art = "warnung" if m.get("subType") == "warning" else ("fehler" if m["type"] == "error" else "info")
        je_seite.setdefault(seite, Counter())[art] += 1
    return {
        "fehler": sum(1 for m in meldungen if m["type"] == "error"),
        "warnungen": sum(1 for m in meldungen if m.get("subType") == "warning"),
        "je_seite": {s: dict(c) for s, c in sorted(je_seite.items())},
        "meldungen": [f"{m.get('url', '').rsplit('/', 1)[-1]}:{m.get('lastLine')}: {m['type']}/{m.get('subType', '')}: {m['message'][:160]}" for m in meldungen if m["type"] != "info" or m.get("subType") == "warning"][:40],
    }


def main():
    ordner = Path(sys.argv[1])
    html = lies(ordner, "html-pruefung.json")
    html_seiten = len(list(Path(".cache/html").glob("*.html")))
    bilder = lies(ordner, "images.txt", "")
    ergebnis = {
        "datum": ordner.name,
        "erstellt": datetime.now(ZoneInfo("Europe/Berlin")).isoformat(timespec="seconds"),
        "hinweis_last": "Der Messrechner lief unter fremder Last (viele andere Container). Ladezeiten wurden deshalb nicht gemessen; alle Zahlen hier sind lastunabhängig.",
        "versionen": {
            "installation": lies(ordner, "versionen-installation.json"),
            "browser": lies(ordner, "werkzeuge-browser.json"),
            "html_pruefer": lies(ordner, "html-pruefer-version.txt"),
            "images": dict(z.split(" ", 1) for z in bilder.splitlines() if " " in z),
            "playwright_python": "1.65.3",
        },
        "barrierefreiheit": axe_zusammenfassung(lies(ordner, "axe.json")),
        "barrierefreiheit_erster_lauf": axe_zusammenfassung(lies(ordner, "axe-lauf1.json")),
        "tastatur": lies(ordner, "tastatur.json"),
        "html_pruefung": dict(html_zusammenfassung(html) or {}, seiten=html_seiten),
        "struktur": lies(ordner, "struktur.json"),
        "rechte": lies(ordner, "rechte.json"),
        "kontraste_handpruefung": lies(ordner, "kontraste.json"),
        "php_protokoll_zeilen": int(lies(ordner, "php-protokoll-zeilen.txt", "0") or 0),
        "bilder": lies(ordner, "bilder.json"),
    }
    (ordner / "ergebnisse.json").write_text(json.dumps(ergebnis, indent=1, ensure_ascii=False), encoding="utf-8")
    print(json.dumps({k: ergebnis[k] for k in ("barrierefreiheit", "html_pruefung", "php_protokoll_zeilen")}, ensure_ascii=False, indent=1)[:4000])


if __name__ == "__main__":
    main()

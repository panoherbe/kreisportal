#!/usr/bin/env python3
"""Messlauf des Kreisportals: Barrierefreiheit (axe-core), Tastatur, Struktur, Datenschutz, Bilder.

Läuft im offiziellen Playwright-Container mit dem Netz des Rechners (die Website lauscht
nur auf 127.0.0.1). Aufruf über werkzeuge/messen/messen.sh, nicht direkt.

Ausgabe: <aus>/axe.json, tastatur.json, struktur.json, html/*.html (für den HTML-Prüfer)
und Bilder in <medien>.
"""
import argparse
import json
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

from playwright.sync_api import sync_playwright

# (Name, Pfad, im Intranet angemeldet?)
ANSICHTEN = [
    ("Startseite", "/", False),
    ("Dienstleistungen A bis Z", "/dienstleistungen/", False),
    ("Dienstleistungen gefiltert", "/dienstleistungen/?q=auto&lebenslage=auto-verkehr", False),
    ("Dienstleistung", "/dienstleistungen/fahrzeug-zulassen/", False),
    ("Lebenslage", "/lebenslagen/familie-kinder/", False),
    ("Suche mit Treffern", "/?s=Auto+anmelden", False),
    ("Suche mit Filter", "/?s=antrag&typ=dienstleistung&lebenslage=bauen-wohnen", False),
    ("Suche ohne Treffer mit Vorschlag", "/?s=Fuererschein", False),
    ("Ansprechpersonen", "/ansprechpersonen/", False),
    ("Ansprechperson", "/ansprechpersonen/nora-normal/", False),
    ("Verwaltung und Organigramm", "/verwaltung/", False),
    ("Organisationseinheit", "/verwaltung/landraetin/dezernat-2/strassenverkehrsamt/", False),
    ("Fachbereich", "/fachbereiche/bauen-umwelt/", False),
    ("Standorte mit Karte", "/standorte/", False),
    ("Standort", "/standorte/kreishaus-haselfurt/", False),
    ("Aktuelles und Presse", "/aktuelles/", False),
    ("Pressemitteilung", "/presse/haushalt-2027/", False),
    ("Veranstaltungen", "/veranstaltungen/", False),
    ("Veranstaltung", "/veranstaltungen/kreistag-sitzung/", False),
    ("Stellenangebote", "/stellen/", False),
    ("Stellenangebot", "/stellen/sachbearbeitung-kfz-zulassung/", False),
    ("Ausschreibungen", "/ausschreibungen/", False),
    ("Ausschreibung", "/ausschreibungen/unterhaltsreinigung-kreishaus/", False),
    ("Downloads", "/downloads/", False),
    ("Standardseite mit Tabelle", "/ueber-den-landkreis/kreistag/", False),
    ("Erklärung zur Barrierefreiheit", "/barrierefreiheit/", False),
    ("Leichte Sprache", "/leichte-sprache/", False),
    ("Gebärdensprache", "/gebaerdensprache/", False),
    ("English", "/en/", False),
    ("Dolnoserbski (Muster)", "/dsb/", False),
    ("Seite nicht gefunden (404)", "/diese-seite-gibt-es-nicht/", False),
    ("Anmeldung (WordPress-Kern)", "/wp-login.php", False),
    ("Intranet: Start", "/intranet/", True),
    ("Intranet: Telefonverzeichnis", "/intranet/telefonverzeichnis/", True),
    ("Intranet: Telefonverzeichnis gesucht", "/intranet/telefonverzeichnis/?q=it", True),
    ("Intranet: Organigramm", "/intranet/organigramm/", True),
    ("Intranet: Wissensdatenbank", "/intranet/wissen/", True),
    ("Intranet: Wissensartikel", "/intranet/wissen/gleitzeit/", True),
    ("Intranet: Meldungen", "/intranet/meldungen/", True),
    ("Intranet: Meldung", "/intranet/meldungen/phishing-warnung/", True),
    ("Intranet: Dokumente", "/intranet/dokumente/", True),
    ("Intranet: Termine und Fortbildungen", "/intranet/termine/", True),
    ("Intranet: Stellen intern", "/intranet/stellen/", True),
    ("Intranet: Neu im Haus (Checkliste)", "/intranet/neu-im-haus/", True),
    ("Intranet: Fachbereichsseite", "/intranet/fachbereiche/bauen-umwelt/", True),
    ("Intranet: interne Ansprechperson", "/ansprechpersonen/theo-testfall/", True),
]

GERAETE = {
    "desktop": {"viewport": {"width": 1280, "height": 800}, "device_scale_factor": 1},
    "mobil": {"viewport": {"width": 390, "height": 844}, "device_scale_factor": 2, "is_mobile": True, "has_touch": True},
}

AXE_TAGS = ["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa"]


def kontext(browser, geraet, basis, anmeldung=None):
    ktx = browser.new_context(locale="de-DE", timezone_id="Europe/Berlin", **GERAETE[geraet])
    if anmeldung:
        seite = ktx.new_page()
        seite.goto(basis + "/wp-login.php", wait_until="networkidle")
        seite.fill("#user_login", anmeldung[0])
        seite.fill("#user_pass", anmeldung[1])
        seite.click("#wp-submit")
        seite.wait_for_load_state("networkidle")
        seite.close()
    return ktx


def axe_lauf(browser, basis, axe_js, anmeldung):
    ergebnisse = []
    for geraet in GERAETE:
        ktx_oeffentlich = kontext(browser, geraet, basis)
        ktx_intern = kontext(browser, geraet, basis, anmeldung)
        for name, pfad, intern in ANSICHTEN:
            ktx = ktx_intern if intern else ktx_oeffentlich
            seite = ktx.new_page()
            antwort = seite.goto(basis + pfad, wait_until="networkidle")
            seite.add_script_tag(content=axe_js)
            roh = seite.evaluate(
                "async (tags) => await axe.run(document, {runOnly: {type: 'tag', values: tags}, resultTypes: ['violations', 'incomplete']})",
                AXE_TAGS,
            )
            verstoesse = [
                {
                    "regel": v["id"],
                    "wirkung": v["impact"],
                    "hilfe": v["help"],
                    "stellen": len(v["nodes"]),
                    "beispiele": [n["target"] for n in v["nodes"][:3]],
                    "zusammenfassung": (v["nodes"][0].get("failureSummary") or "")[:300],
                }
                for v in roh["violations"]
            ]
            ergebnisse.append(
                {
                    "ansicht": name,
                    "pfad": pfad,
                    "intranet": intern,
                    "geraet": geraet,
                    "status": antwort.status if antwort else None,
                    "endadresse": seite.url.replace(basis, ""),
                    "verstoesse": verstoesse,
                    "verstoesse_anzahl": sum(v["stellen"] for v in verstoesse),
                    "handpruefung": [
                        {
                            "regel": i["id"],
                            "stellen": len(i["nodes"]),
                            "beispiele": [n["target"] for n in i["nodes"][:3]],
                            "grund": ((i["nodes"][0].get("any") or [{}])[0].get("message") or "")[:200],
                        }
                        for i in roh["incomplete"]
                    ],
                    "axe_version": roh["testEngine"]["version"],
                }
            )
            seite.close()
        ktx_oeffentlich.close()
        ktx_intern.close()
    return ergebnisse


def fokus_info(seite):
    return seite.evaluate(
        """() => {
        const el = document.activeElement;
        if (!el || el === document.body) return {tag: 'body'};
        const s = getComputedStyle(el);
        const r = el.getBoundingClientRect();
        const landmark = el.closest('header, nav, main, footer, [role=search]');
        return {
            tag: el.tagName.toLowerCase(),
            text: (el.getAttribute('aria-label') || el.innerText || el.value || el.id || '').trim().slice(0, 60),
            bereich: landmark ? (landmark.getAttribute('aria-label') || landmark.tagName.toLowerCase()) : '',
            sichtbar_markiert: (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none',
            im_bild: r.width > 0 && r.height > 0,
        };
    }"""
    )


def tastatur(browser, basis):
    ergebnis = {}
    # 1. Sprunglink und Tab-Reihenfolge am Desktop
    ktx = kontext(browser, "desktop", basis)
    seite = ktx.new_page()
    seite.goto(basis + "/", wait_until="networkidle")
    seite.keyboard.press("Tab")
    erster = fokus_info(seite)
    sprung_sichtbar = seite.evaluate("() => document.activeElement.getBoundingClientRect().top >= 0")
    seite.keyboard.press("Enter")
    seite.wait_for_timeout(200)
    nach_sprung = seite.evaluate("() => ({hash: location.hash, aktiv: document.activeElement.id || document.activeElement.tagName})")
    seite.keyboard.press("Tab")
    in_main = seite.evaluate("() => !!document.activeElement.closest('main')")
    ergebnis["sprunglink"] = {
        "erster_tab": erster,
        "sichtbar_bei_fokus": sprung_sichtbar,
        "nach_enter": nach_sprung,
        "naechster_tab_im_hauptbereich": in_main,
    }

    # 2. Ganze Startseite durchtabben: Reihenfolge, Fokusmarkierung, keine Falle
    seite.close()
    seite = ktx.new_page()
    seite.goto(basis + "/", wait_until="networkidle")
    stopps = []
    for _ in range(250):
        seite.keyboard.press("Tab")
        info = fokus_info(seite)
        if info["tag"] == "body" or (stopps and info == stopps[0]):
            break
        stopps.append(info)
    ergebnis["startseite_tab_durchlauf"] = {
        "stopps": len(stopps),
        "mit_sichtbarer_fokusmarkierung": sum(1 for s in stopps if s["sichtbar_markiert"]),
        "ohne_markierung": [s for s in stopps if not s["sichtbar_markiert"]][:10],
        "erste_15": [f"{s['tag']}: {s['text']} [{s['bereich']}]" for s in stopps[:15]],
        "endet_ohne_falle": len(stopps) < 250,
    }

    # 3. Suche nur mit Tastatur: Tippfehler, Vorschlag, Synonym
    seite.close()
    seite = ktx.new_page()
    seite.goto(basis + "/", wait_until="networkidle")
    seite.focus("main input[type=search]")
    seite.keyboard.type("Fuererschein")
    seite.keyboard.press("Enter")
    seite.wait_for_url("**/?s=*")
    seite.wait_for_load_state("networkidle")
    vorschlag = seite.locator(".kp-vorschlag a").first.inner_text() if seite.locator(".kp-vorschlag a").count() else ""
    seite.close()
    seite = ktx.new_page()
    seite.goto(basis + "/", wait_until="networkidle")
    seite.focus("main input[type=search]")
    seite.keyboard.type("Auto anmelden")
    seite.keyboard.press("Enter")
    seite.wait_for_url("**/?s=*")
    seite.wait_for_load_state("networkidle")
    erster_treffer = seite.locator(".kp-treffer-titel").first.inner_text() if seite.locator(".kp-treffer-titel").count() else ""
    ergebnis["suche_tastatur"] = {"tippfehler_fuererschein_vorschlag": vorschlag, "auto_anmelden_erster_treffer": erster_treffer}
    ktx.close()

    # 4. Menü am Telefon: Knopf, aria-expanded, Escape
    ktx = kontext(browser, "mobil", basis)
    seite = ktx.new_page()
    seite.goto(basis + "/dienstleistungen/", wait_until="networkidle")
    knopf = seite.locator(".kp-menueknopf")
    vorher = {"knopf_sichtbar": knopf.is_visible(), "aria_expanded": knopf.get_attribute("aria-expanded"), "menue_sichtbar": seite.locator("#kp-hauptmenue").is_visible()}
    gefunden = False
    for _ in range(40):
        seite.keyboard.press("Tab")
        if seite.evaluate("() => document.activeElement.classList.contains('kp-menueknopf')"):
            gefunden = True
            break
    seite.keyboard.press("Enter")
    offen = {"aria_expanded": knopf.get_attribute("aria-expanded"), "menue_sichtbar": seite.locator("#kp-hauptmenue").is_visible()}
    seite.keyboard.press("Tab")
    naechster = fokus_info(seite)
    seite.keyboard.press("Escape")
    zu = {
        "aria_expanded": knopf.get_attribute("aria-expanded"),
        "menue_sichtbar": seite.locator("#kp-hauptmenue").is_visible(),
        "fokus_zurueck_auf_knopf": seite.evaluate("() => document.activeElement.classList.contains('kp-menueknopf')"),
    }
    ergebnis["menue_mobil"] = {"vorher": vorher, "knopf_per_tab_erreicht": gefunden, "nach_enter": offen, "naechster_tab": naechster, "nach_escape": zu}

    # 5. Ohne JavaScript: Menü bleibt nutzbar
    ktx_ohne = browser.new_context(java_script_enabled=False, locale="de-DE", **GERAETE["mobil"])
    seite = ktx_ohne.new_page()
    seite.goto(basis + "/dienstleistungen/", wait_until="networkidle")
    ergebnis["ohne_javascript"] = {
        "menue_sichtbar": seite.locator("#kp-hauptmenue").is_visible(),
        "menueknopf_versteckt": not seite.locator(".kp-menueknopf").is_visible(),
        "suche_liefert_treffer": None,
    }
    seite.goto(basis + "/?s=Wohngeld", wait_until="networkidle")
    ergebnis["ohne_javascript"]["suche_liefert_treffer"] = seite.locator(".kp-treffer > li").count()
    ktx_ohne.close()
    ktx.close()
    return ergebnis


def holen(url, ohne_umleitung=False):
    class KeineUmleitung(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *args, **kwargs):
            return None

    oeffner = urllib.request.build_opener(KeineUmleitung) if ohne_umleitung else urllib.request.build_opener()
    try:
        with oeffner.open(url, timeout=60) as a:
            return a.status, dict(a.headers), a.read()
    except urllib.error.HTTPError as f:
        return f.code, dict(f.headers), f.read()


def json_ld(html):
    typen = []
    for block in re.findall(r'<script type="application/ld\+json">(.*?)</script>', html, re.S):
        daten = json.loads(block)
        for knoten in daten.get("@graph", [daten]):
            typen.append(knoten.get("@type"))
    return typen


def struktur(browser, basis, anmeldung, html_ordner):
    e = {}
    # Strukturierte Daten je Seitentyp
    erwartet = {
        "/": ["GovernmentOrganization", "WebSite"],
        "/dienstleistungen/fahrzeug-zulassen/": ["GovernmentService", "BreadcrumbList"],
        "/veranstaltungen/kreistag-sitzung/": ["Event", "BreadcrumbList"],
        "/stellen/sachbearbeitung-kfz-zulassung/": ["JobPosting", "BreadcrumbList"],
        "/verwaltung/landraetin/dezernat-2/strassenverkehrsamt/": ["GovernmentOrganization", "BreadcrumbList"],
        "/standorte/kreishaus-haselfurt/": ["GovernmentOffice", "BreadcrumbList"],
        "/ansprechpersonen/nora-normal/": ["Person", "BreadcrumbList"],
        "/aktuelles/": ["BreadcrumbList"],
    }
    e["json_ld"] = {}
    for pfad, typen in erwartet.items():
        status, _, roh = holen(basis + pfad)
        gefunden = json_ld(roh.decode("utf-8"))
        e["json_ld"][pfad] = {"gefunden": gefunden, "erwartet": typen, "ok": all(t in gefunden for t in typen)}

    # Sprachen: lang-Attribut und hreflang
    e["sprachen"] = {}
    for pfad in ["/", "/en/", "/dsb/", "/leichte-sprache/"]:
        _, _, roh = holen(basis + pfad)
        html = roh.decode("utf-8")
        lang = re.search(r"<html[^>]*\slang=\"([^\"]+)\"", html)
        e["sprachen"][pfad] = {
            "html_lang": lang.group(1) if lang else None,
            "hreflang": sorted(set(re.findall(r'rel="alternate" hreflang="([^"]+)"', html))),
        }

    # Sitemap: Anzahl Adressen, keine Intranet-Adressen
    _, _, roh = holen(basis + "/wp-sitemap.xml")
    teile = re.findall(r"<loc>([^<]+)</loc>", roh.decode("utf-8"))
    adressen = []
    for teil in teile:
        _, _, r = holen(teil)
        adressen += re.findall(r"<loc>([^<]+)</loc>", r.decode("utf-8"))
    e["sitemap"] = {"teil_sitemaps": len(teile), "adressen": len(adressen), "intranet_adressen": [a for a in adressen if "/intranet" in a]}

    # llms.txt
    status, kopf, roh = holen(basis + "/llms.txt", ohne_umleitung=True)
    e["llms_txt"] = {"status": status, "typ": kopf.get("Content-Type"), "zeilen": roh.decode("utf-8").count("\n")}

    # Schnittstellen
    _, _, roh = holen(basis + "/wp-json/kreisportal/v1/dienstleistungen")
    dl = json.loads(roh)
    status, kopf, roh = holen(basis + "/wp-json/kreisportal/v1/dienstleistungen?format=csv")
    csv_zeilen = roh.decode("utf-8-sig").strip().splitlines()
    _, _, roh = holen(basis + "/wp-json/kreisportal/v1/ansprechpersonen")
    ap = json.loads(roh)
    e["schnittstellen"] = {
        "dienstleistungen_json": dl["anzahl"],
        "dienstleistungen_csv": {"status": status, "typ": kopf.get("Content-Type"), "zeilen_ohne_kopf": len(csv_zeilen) - 1, "kopf": csv_zeilen[0][:200]},
        "ansprechpersonen_json": ap["anzahl"],
        "interne_person_in_export": any("Testfall" in p["name"] for p in ap["eintraege"]),
    }

    # Schutz des Intranets ohne Anmeldung
    def ziel(pfad):
        status, kopf, roh = holen(basis + pfad, ohne_umleitung=True)
        return {"status": status, "weiter_nach": (kopf.get("Location") or "").replace(basis, "")[:80]}

    _, _, roh = holen(basis + "/wp-json/wp/v2/kp_meldung")
    rest_meldungen = json.loads(roh)
    _, _, roh = holen(basis + "/wp-json/wp/v2/kp_person?search=Testfall")
    rest_person = json.loads(roh)
    _, _, roh = holen(basis + "/?s=Testfall")
    suche_intern = roh.decode("utf-8").count('class="kp-treffer-titel"')
    e["intranet_ohne_anmeldung"] = {
        "/intranet/": ziel("/intranet/"),
        "/intranet/telefonverzeichnis/": ziel("/intranet/telefonverzeichnis/"),
        "/intranet/meldungen/phishing-warnung/": ziel("/intranet/meldungen/phishing-warnung/"),
        "/intranet/datei/dienstanweisung-it.pdf": ziel("/intranet/datei/dienstanweisung-it.pdf"),
        "/wp-content/kreisportal-intern/dienstanweisung-it.pdf": ziel("/wp-content/kreisportal-intern/dienstanweisung-it.pdf"),
        "/ansprechpersonen/theo-testfall/ (interne Person)": ziel("/ansprechpersonen/theo-testfall/"),
        "REST kp_meldung Einträge": len(rest_meldungen) if isinstance(rest_meldungen, list) else rest_meldungen,
        "REST interne Person gefunden": len(rest_person) if isinstance(rest_person, list) else rest_person,
        "Suche nach interner Person, Treffer": suche_intern,
    }

    # Mit Anmeldung (Mitarbeitende)
    ktx = kontext(browser, "desktop", basis, anmeldung)
    seite = ktx.new_page()
    a = seite.goto(basis + "/intranet/", wait_until="networkidle")
    datei = ktx.request.get(basis + "/intranet/datei/dienstanweisung-it.pdf")
    admin = seite.goto(basis + "/wp-admin/", wait_until="networkidle")
    e["intranet_mit_anmeldung"] = {
        "/intranet/ status": a.status,
        "Datei status": datei.status,
        "Datei typ": datei.headers.get("content-type"),
        "wp-admin landet auf": seite.url.replace(basis, ""),
    }
    ktx.close()

    # Datenschutz: fremde Anfragen, Cookies, Seitengewicht (unabhängig von der Last)
    ktx = kontext(browser, "desktop", basis)
    fremd = []
    gewicht = {}
    for pfad in ["/", "/dienstleistungen/", "/dienstleistungen/fahrzeug-zulassen/", "/standorte/", "/?s=Wohngeld"]:
        seite = ktx.new_page()
        anfragen = []
        seite.on("request", lambda r: anfragen.append(r.url))
        seite.goto(basis + pfad, wait_until="networkidle")
        fremd += [u for u in anfragen if not u.startswith(basis) and not u.startswith("data:")]
        groessen = seite.evaluate(
            "() => performance.getEntriesByType('resource').reduce((s, r) => s + (r.transferSize || 0), 0) + (performance.getEntriesByType('navigation')[0].transferSize || 0)"
        )
        gewicht[pfad] = {"anfragen": len(anfragen), "uebertragen_kb": round(groessen / 1024, 1)}
        seite.close()
    e["datenschutz"] = {"fremde_anfragen": fremd, "cookies_nach_5_seiten": len(ktx.cookies())}
    e["seitengewicht"] = gewicht
    ktx.close()

    # Rohes HTML für den HTML-Prüfer
    html_ordner.mkdir(parents=True, exist_ok=True)
    for name, pfad in [
        ("startseite", "/"), ("dienstleistungen", "/dienstleistungen/"), ("dienstleistung", "/dienstleistungen/fahrzeug-zulassen/"),
        ("suche", "/?s=Fuererschein"), ("ansprechperson", "/ansprechpersonen/nora-normal/"), ("verwaltung", "/verwaltung/"),
        ("standorte", "/standorte/"), ("veranstaltung", "/veranstaltungen/kreistag-sitzung/"), ("stelle", "/stellen/sachbearbeitung-kfz-zulassung/"),
        ("ausschreibungen", "/ausschreibungen/"), ("aktuelles", "/aktuelles/"), ("leichte-sprache", "/leichte-sprache/"), ("dsb", "/dsb/"),
    ]:
        _, _, roh = holen(basis + pfad)
        (html_ordner / f"{name}.html").write_bytes(roh)
    return e


def bilder(browser, basis, anmeldung, medien):
    medien.mkdir(parents=True, exist_ok=True)
    auftraege = [
        ("startseite-desktop", "desktop", "/", None, False),
        ("startseite-mobil", "mobil", "/", None, False),
        ("dienstleistung-desktop", "desktop", "/dienstleistungen/fahrzeug-zulassen/", None, False),
        ("dienstleistung-mobil", "mobil", "/dienstleistungen/fahrzeug-zulassen/", None, False),
        ("dienstleistungen-a-z-desktop", "desktop", "/dienstleistungen/", None, False),
        ("suche-vorschlag-desktop", "desktop", "/?s=Fuererschein", None, False),
        ("standorte-desktop", "desktop", "/standorte/", None, False),
        ("menue-mobil", "mobil", "/dienstleistungen/", "menue", False),
        ("intranet-start-desktop", "desktop", "/intranet/", None, True),
        ("intranet-telefonverzeichnis-desktop", "desktop", "/intranet/telefonverzeichnis/", None, True),
        ("intranet-organigramm-desktop", "desktop", "/intranet/organigramm/", None, True),
        ("intranet-checkliste-mobil", "mobil", "/intranet/neu-im-haus/", None, True),
    ]
    ergebnis = []
    kontexte = {}
    for name, geraet, pfad, aktion, intern in auftraege:
        schluessel = (geraet, intern)
        if schluessel not in kontexte:
            kontexte[schluessel] = kontext(browser, geraet, basis, anmeldung if intern else None)
        seite = kontexte[schluessel].new_page()
        seite.goto(basis + pfad, wait_until="networkidle")
        if aktion == "menue":
            seite.click(".kp-menueknopf")
        datei = medien / f"{name}.jpg"
        for qualitaet in (82, 72, 62):
            seite.screenshot(path=str(datei), type="jpeg", quality=qualitaet)
            if datei.stat().st_size < 400 * 1024:
                break
        daten = datei.read_bytes()
        ergebnis.append({"datei": datei.name, "kb": round(len(daten) / 1024), "qualitaet": qualitaet, "exif": b"Exif" in daten[:4096]})
        seite.close()
    for k in kontexte.values():
        k.close()

    # Redaktion: Eingabemaske einer Dienstleistung im Block-Editor (Konto „redaktion“)
    _, _, roh = holen(basis + "/wp-json/wp/v2/kp_dienstleistung?slug=fahrzeug-zulassen&_fields=id")
    beitrag = json.loads(roh)[0]["id"]
    ktx = browser.new_context(locale="de-DE", timezone_id="Europe/Berlin", viewport={"width": 1440, "height": 900})
    seite = ktx.new_page()
    seite.goto(basis + "/wp-login.php", wait_until="networkidle")
    seite.fill("#user_login", "redaktion")
    seite.fill("#user_pass", anmeldung[1])
    seite.click("#wp-submit")
    seite.wait_for_load_state("networkidle")
    seite.goto(f"{basis}/wp-admin/post.php?post={beitrag}&action=edit", wait_until="networkidle")
    seite.wait_for_timeout(4000)
    seite.keyboard.press("Escape")
    seite.wait_for_timeout(500)
    # Bereich mit dem Kasten „Angaben“ hochziehen, damit die Felder sichtbar sind
    griff = seite.locator(".edit-post-meta-boxes-main__presenter, .edit-post-meta-boxes-main [role=separator]").first
    if griff.count():
        kasten = griff.bounding_box()
        seite.mouse.move(kasten["x"] + kasten["width"] / 2, kasten["y"] + kasten["height"] / 2)
        seite.mouse.down()
        seite.mouse.move(kasten["x"] + kasten["width"] / 2, 330, steps=12)
        seite.mouse.up()
        seite.wait_for_timeout(800)
    datei = medien / "redaktion-desktop.jpg"
    seite.screenshot(path=str(datei), type="jpeg", quality=80)
    daten = datei.read_bytes()
    ergebnis.append({"datei": datei.name, "kb": round(len(daten) / 1024), "qualitaet": 80, "exif": b"Exif" in daten[:4096]})
    ktx.close()
    return ergebnis


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--basis", default="http://127.0.0.1:18480")
    ap.add_argument("--aus", required=True)
    ap.add_argument("--medien", required=True)
    ap.add_argument("--html", required=True)
    ap.add_argument("--axe", required=True)
    ap.add_argument("--nutzer", default="mitarbeiterin")
    ap.add_argument("--passwort", required=True)
    ap.add_argument("--nur", default="axe,tastatur,struktur,bilder")
    args = ap.parse_args()
    aus = Path(args.aus)
    aus.mkdir(parents=True, exist_ok=True)
    teile = args.nur.split(",")
    anmeldung = (args.nutzer, args.passwort)
    with sync_playwright() as p:
        browser = p.chromium.launch()
        info = {"playwright": p.chromium.name, "chromium": browser.version}
        (aus / "werkzeuge-browser.json").write_text(json.dumps(info, indent=1))
        if "axe" in teile:
            start = time.time()
            axe = axe_lauf(browser, args.basis, Path(args.axe).read_text(), anmeldung)
            (aus / "axe.json").write_text(json.dumps(axe, indent=1, ensure_ascii=False))
            summe = sum(a["verstoesse_anzahl"] for a in axe)
            print(f"axe: {len(axe)} Ansichten, {summe} Verstöße ({time.time() - start:.0f} s)")
            for a in axe:
                if a["verstoesse"]:
                    print(f"  {a['geraet']:7} {a['ansicht']}: " + ", ".join(f"{v['regel']}×{v['stellen']}" for v in a["verstoesse"]))
        if "tastatur" in teile:
            t = tastatur(browser, args.basis)
            (aus / "tastatur.json").write_text(json.dumps(t, indent=1, ensure_ascii=False))
            print("tastatur:", json.dumps(t, ensure_ascii=False)[:1500])
        if "struktur" in teile:
            s = struktur(browser, args.basis, anmeldung, Path(args.html))
            (aus / "struktur.json").write_text(json.dumps(s, indent=1, ensure_ascii=False))
            print("struktur:", json.dumps(s, ensure_ascii=False)[:3000])
        if "bilder" in teile:
            b = bilder(browser, args.basis, anmeldung, Path(args.medien))
            (aus / "bilder.json").write_text(json.dumps(b, indent=1))
            print("bilder:", b)
        browser.close()


if __name__ == "__main__":
    sys.exit(main())

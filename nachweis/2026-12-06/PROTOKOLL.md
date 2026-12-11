# Messprotokoll vom 06.12.2026

> **Hinweis 11.12.2026:** Skripte (`werkzeuge/`) und statische Vorschau (`demo/`) gehören zum vollen Stand und sind
> in der Demo-Version dieses Repositorys nicht enthalten; die Messdateien in diesem Ordner sind unverändert.

Gemessen wurde der Stand von Commit `40eaae5`, Messlauf beendet am 06.12.2026 um 21:04 Uhr
(Zeitstempel `erstellt` in `ergebnisse.json`). Danach nur noch geändert: Commit `1ccd781` lässt bei
Abrufen für die statische Vorschau die Versionsangabe `?ver=` an Stilvorlage und Skript weg; die
laufende Website ist dadurch unverändert. Jede Zahl unten steht
in einer Datei dieses Ordners; `ergebnisse.json` fasst sie zusammen.

**Hinweis zur Last:** Der Messrechner lief unter fremder Last (viele andere Container). Ladezeiten
wurden deshalb nicht gemessen und stehen nirgends. Alle Zahlen hier hängen nicht von der Last ab:
Prüfregeln, Tastaturbedienung, HTML, Antwortcodes, Rechte, Anzahl und Größe übertragener Dateien.

Alle Inhalte sind erfunden (Landkreis Lindenheide, Orte, Personen, Kosten, Fristen).

## Werkzeuge und Versionen

| Werkzeug | Version | Quelle |
|---|---|---|
| WordPress | 7.1.5 | `versionen-installation.json` |
| PHP | 8.6.0 | `versionen-installation.json` |
| MariaDB | 12.3.4 (LTS-Reihe 12.3) | `versionen-installation.json` |
| WP-CLI | 2.12.0 (Image `wordpress:cli-2.12.0-php8.6`) | `images.txt` |
| axe-core | 4.14.1, aus der npm-Registry mit geprüfter SHA-512-Summe | `axe.json`, `werkzeuge/messen/axe_laden.py` |
| Playwright (Python) | 1.65.3, Chromium 159.0.8154.6 | `werkzeuge-browser.json` |
| Nu Html Checker | 26.11.28 (a0cdb41) | `html-pruefer-version.txt` |

Die genauen Image-Prüfsummen stehen in `images.txt`.

## 1 Barrierefreiheit: axe-core mit den Regeln für WCAG 2.0, 2.1 und 2.2 (A und AA)

Regelsätze `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`. Jede Ansicht zweimal geprüft: am
Computer (1280 × 800) und am Telefon (390 × 844, doppelte Pixeldichte, Touch). Intranet-Ansichten
angemeldet als Testkonto „mitarbeiterin“ (Rolle Mitarbeitende).

| | Ergebnis |
|---|---|
| Ansichten | 46 (32 Website, 14 Intranet), Liste in `werkzeuge/messen/pruefen.py` |
| Prüfungen | 92 |
| Verstöße | **0** in allen 92 Prüfungen (`axe.json`) |
| Seiten mit anderem Status als 200 | keine; die 404-Seite antwortet absichtlich mit 404 |
| Stellen zur Handprüfung | 153, alle Regel `color-contrast` |

**Die 153 Stellen, die axe nicht selbst entscheiden kann**, sind 32 Beschriftungen der gezeichneten
Übersichtskarte (SVG, je 8 auf zwei Seiten in zwei Größen) und 121 Tabellenzellen in waagerecht
scrollbaren Tabellen am Telefon (Telefonverzeichnis, Ausschreibungen): axe kann dort die
Hintergrundfarbe nicht bestimmen. Dieselben Tabellen am Computer haben keinen Befund. Die Farbpaare
wurden nachgerechnet (`kontraste.json`, Formel nach WCAG 2.x):

| Farbpaar | Verhältnis | verlangt |
|---|---|---|
| Karte: Ortsnamen auf der Kreisfläche | 6,37 : 1 | 4,5 : 1 |
| Karte: Ortsnamen auf dem Kartenhintergrund | 7,19 : 1 | 4,5 : 1 |
| Karte: Nummer auf Standort-Punkt | 8,07 : 1 | 4,5 : 1 |
| Karte: Nummer auf nicht hervorgehobenem Punkt | 5,65 : 1 | 4,5 : 1 |
| Karte: Kreisgrenze (Grafik) | 4,18 : 1 | 3 : 1 |
| Tabelle: Text auf Weiß / auf Zebrastreifen | 15,83 : 1 / 14,95 : 1 | 4,5 : 1 |
| Tabelle: Verweis auf Zebrastreifen | 7,62 : 1 | 4,5 : 1 |
| Tabelle: Kopfzeile | 8,07 : 1 | 4,5 : 1 |
| Etiketten „offen“, „beendet“, „Intern“ | 7,77 / 10,42 / 9,71 : 1 | 4,5 : 1 |

**Verlauf.** Der erste Lauf am selben Tag (`axe-lauf1.json`, vor den Korrekturen) hatte ebenfalls 0
Verstöße, aber 179 Stellen zur Handprüfung. Zwischen den Läufen behoben:

- Auf schmalen Karten ragten lange E-Mail-Adressen über den Rand; axe konnte dort den Hintergrund
  nicht bestimmen (24 Stellen auf Ansprechpersonen-, Organisations- und Fachbereichsseiten). Jetzt
  brechen die Adressen um, die Stellen sind weg.
- Die Sprachauswahl auf der WordPress-Anmeldeseite (2 Stellen) ist ausgeblendet; die Oberfläche ist
  deutsch.
- Nicht hervorgehobene Kartenpunkte dunkler: jetzt 5,65 : 1 (vorher etwa 4,4 : 1, von Hand gerechnet).
- Nicht von axe gefunden, aber vom Tastaturtest (Abschnitt 2): Das Menü am Telefon blieb sichtbar,
  obwohl der Knopf „zugeklappt“ meldete, weil eine Stilregel das `hidden`-Attribut überschrieb.
  Behoben. Die Rohdatei dieses ersten Tastaturlaufs wurde überschrieben; der Befund steht nur hier.

## 2 Bedienung mit der Tastatur (`tastatur.json`)

| Prüfung | Ergebnis |
|---|---|
| Erster Tabulator auf der Startseite | „Zum Inhalt springen“, sichtbar markiert |
| Enter auf dem Sprunglink | Adresse `#inhalt`, Fokus im Hauptbereich; nächster Tabulator bleibt im Hauptbereich |
| Startseite ganz durchgetabbt | 65 Stopps, alle 65 mit sichtbarer Fokusmarkierung, keine Tastaturfalle |
| Suche nur mit Tastatur, Tippfehler „Fuererschein“ | Vorschlag „Meinten Sie Führerschein?“ |
| Suche „Auto anmelden“ | erster Treffer „Fahrzeug zulassen“ (über das Feld Suchbegriffe) |
| Menü am Telefon | zu Beginn zu (`aria-expanded="false"`, Liste verborgen); per Tabulator erreicht; Enter öffnet (`true`, sichtbar); nächster Tabulator auf „Dienstleistungen“; Escape schließt und setzt den Fokus zurück auf den Knopf |
| Ohne JavaScript (Telefon) | Menü als Liste sichtbar, Knopf versteckt; Suche „Wohngeld“ liefert 2 Treffer |

## 3 HTML-Prüfung (Nu Html Checker, `html-pruefung.json`)

13 Seiten als rohes HTML vom Server geprüft (Startseite, Dienstleistungen A bis Z, Dienstleistung,
Suche mit Vorschlag, Ansprechperson, Verwaltung, Standorte, Veranstaltung, Stellenangebot,
Ausschreibungen, Aktuelles, Leichte Sprache, Niedersorbisch-Muster): **0 Fehler, 0 Warnungen**.
59 Hinweise der Stufe „info“, alle derselbe: „Trailing slash on void elements has no effect“ (Schreibweise
`<meta … />` aus dem WordPress-Kern).

## 4 Struktur, Auffindbarkeit und Schnittstellen (`struktur.json`)

| Prüfung | Ergebnis |
|---|---|
| JSON-LD je Seitentyp | 8 von 8 Seitentypen mit den erwarteten Typen: `GovernmentOrganization` + `WebSite` (Startseite), `GovernmentService`, `Event`, `JobPosting`, `GovernmentOrganization`, `GovernmentOffice`, `Person`, je mit `BreadcrumbList`; Aktuelles mit `BreadcrumbList` |
| Sprachen | `lang="de"` (Startseite, Leichte Sprache), `lang="en"` (/en/), `lang="dsb"` (/dsb/); hreflang `de`, `en`, `dsb`, `x-default` |
| XML-Sitemap | 13 Teil-Sitemaps, 121 Adressen, 0 Adressen aus dem Intranet |
| `/llms.txt` | Status 200, `text/plain; charset=utf-8`, 49 Zeilen |
| Export Dienstleistungen | JSON 26 Einträge; CSV Status 200, `text/csv; charset=utf-8`, 26 Zeilen plus Kopfzeile |
| Export Ansprechpersonen | JSON 23 Einträge (nur öffentliche); intern geführte Person im Export: nein |

Geprüft wurde, ob die Typen vorhanden und als JSON lesbar sind, nicht die Bewertung durch einzelne
Suchmaschinen.

## 5 Schutz des Intranets und Rechte

Ohne Anmeldung (`struktur.json`, `intranet_ohne_anmeldung`):

| Adresse | Antwort |
|---|---|
| `/intranet/`, `/intranet/telefonverzeichnis/`, `/intranet/meldungen/phishing-warnung/` | 302 zur Anmeldeseite |
| `/intranet/datei/dienstanweisung-it.pdf` | 302 zur Anmeldeseite |
| dieselbe Datei direkt im Ordner `/wp-content/kreisportal-intern/` | 403 |
| interne Ansprechperson `/ansprechpersonen/theo-testfall/` | 404 |
| REST-API interne Meldungen / interne Person | 0 / 0 Einträge |
| Website-Suche nach der internen Person | 0 Treffer |

Angemeldet als Mitarbeitende: `/intranet/` 200, interne Datei 200 als `application/pdf`; der Aufruf von
`/wp-admin/` landet im Intranet.

Rechte der Testkonten, geprüft mit WordPress selbst (`user_can`, `rechte.json`):

| Darf … | Administration | Zentrale Redaktion | Fachredaktion (Bauen) | Mitarbeitende | nicht angemeldet |
|---|---|---|---|---|---|
| Dienstleistung „Bauantrag“ bearbeiten (Fachbereich Bauen) | ja | ja | ja | nein | nein |
| Dienstleistung „Fahrzeug zulassen“ bearbeiten (Fachbereich Ordnung) | ja | ja | **nein** | nein | nein |
| Inhalte veröffentlichen | ja | ja | **nein** | nein | nein |
| Interne Meldung lesen | ja | ja | ja | ja | nein |
| Interne Meldung (Zentrale Dienste) bearbeiten | ja | ja | nein | nein | nein |
| Wissensartikel (Fachbereich Bauen) bearbeiten | ja | ja | ja | nein | nein |
| Lebenslagen und Fachbereiche pflegen | ja | ja | nein | nein | nein |
| Plugins oder Theme ändern | ja | nein | nein | nein | nein |
| Benutzerkonten verwalten | ja | nein | nein | nein | nein |

## 6 Datenschutz und Seitengewicht (`struktur.json`)

Fünf Seiten nacheinander ohne Anmeldung aufgerufen (Startseite, Dienstleistungen A bis Z,
Dienstleistung, Standorte, Suche): **0 Anfragen an andere Server, 0 Cookies.**

Übertragene Datenmenge laut Browser (komprimiert, ohne Zwischenspeicher bei der ersten Seite):
Startseite 16,8 KB in 3 Anfragen (HTML, Stilvorlage, Menü-Skript); die folgenden Seiten 8,2 bis 9,4 KB,
weil Stilvorlage und Skript dann im Zwischenspeicher liegen.

## 7 PHP-Protokoll

`wp-content/debug.log` vor dem Messlauf geleert; danach **0 Zeilen** (`php-protokoll-zeilen.txt`):
keine Fehler, Warnungen oder Deprecation-Hinweise von WordPress 7.1.5, Theme und Plugin unter PHP 8.6.0
während aller 92 Prüfungen und der übrigen Abrufe.

Beobachtet, nicht gezählt: WP-CLI 2.12.0 gibt unter PHP 8.6 beim Einrichten einen Deprecation-Hinweis
aus seiner eigenen Bibliothek aus („Using null as an array offset“ in `php-cli-tools`). Das betrifft
nur das Kommandozeilenwerkzeug, nicht die Website.

## 8 Bilder (`bilder.json`)

13 Bildschirmfotos in `medien/`, direkt aus dem Browser als JPEG (Qualität 80 bis 82), 76 bis 141 KB,
alle unter 400 KB, ohne EXIF-Block. Schrift ist die Systemschrift des Mess-Containers; auf anderen
Rechnern sieht die Schrift leicht anders aus.

## 9 Was offen oder negativ ist

- Ladezeiten und Lasttests: nicht gemessen (fremde Last auf dem Messrechner).
- Keine Prüfung durch Menschen mit Vorleseprogramm und keine BITV-Prüfung durch eine Prüfstelle;
  automatische Prüfungen finden nur einen Teil möglicher Barrieren.
- Die Beispiel-PDFs sind einfache Dateien ohne Struktur-Tags (in der Erklärung zur Barrierefreiheit genannt).
- JSON-LD nur auf Vorhandensein und Lesbarkeit geprüft.
- Die statische Vorschau (`demo/`, 122 Seiten) ist nicht eigens mit axe geprüft; sie ist ein Abzug derselben Seiten.

## Wiederholen

```sh
werkzeuge/einrichten.sh            # Installation mit Beispieldaten (mehrfach ausführbar)
werkzeuge/messen/messen.sh         # schreibt nachweis/<Datum>/ und medien/
werkzeuge/exportieren.sh           # statische Vorschau nach demo/
```

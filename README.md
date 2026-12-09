# Kreisportal

**Website und Intranet für einen Landkreis, gebaut mit WordPress: Bürgerinnen und Bürger finden jede
Dienstleistung mit Unterlagen, Kosten und Termin in wenigen Klicks, Beschäftigte finden Telefonnummern,
Vorlagen und Neuigkeiten an einem Ort, und die Redaktion pflegt alles ohne Programmierkenntnisse.**
Der Prototyp läuft (Stand 06.12.2026). Landkreis, Orte, Personen, Kosten und Fristen darin sind erfunden; die
Messwerte unten sind echt gemessen.

| Gemessen am 06.12.2026 | |
|---|---|
| **0 automatisch gefundene Verstöße** gegen die Barrierefreiheitsregeln (WCAG 2.2, Stufen A und AA) | 92 automatische Prüfungen: 46 Seiten aus Website und Intranet, je am Computer und am Telefon |
| **0 Anfragen** an fremde Server, **0 Cookies** für Besucher | keine fremden Schriften, Karten- oder Statistikdienste (5 öffentliche Seiten geprüft) |
| **16,8 KB** für die Startseite | 3 Dateien, komprimiert übertragen; wenig Daten auch bei schwachem Netz |

Alle Zahlen stehen mit Messweg im [Messprotokoll](nachweis/2026-12-06/PROTOKOLL.md) und in der [Nachmessung](nachweis/2026-12-06-nach-pruefer-c/PROTOKOLL.md).

![Startseite am Computer: große Suche, häufige Suchbegriffe, Menü](medien/startseite-desktop.jpg)

<p>
<img src="medien/startseite-mobil.jpg" width="250" alt="Startseite am Telefon mit Menü-Knopf und großer Suche">
<img src="medien/dienstleistung-mobil.jpg" width="250" alt="Dienstleistung „Fahrzeug zulassen“ am Telefon mit dem Kasten „Auf einen Blick“">
<img src="medien/menue-mobil.jpg" width="250" alt="Aufgeklapptes Menü am Telefon">
</p>

![Dienstleistung „Fahrzeug zulassen“: Kosten, Dauer, Knöpfe für Termin und Online-Antrag](medien/dienstleistung-desktop.jpg)

![Intranet-Startseite: Begrüßung, Schnellzugriff, interne Meldungen und Termine](medien/intranet-start-desktop.jpg)

<details>
<summary>Weitere Bilder: Dienstleistungen A bis Z, Suche mit Vorschlag, Standorte, Telefonverzeichnis, Organigramm, Checkliste, Redaktion</summary>

![Dienstleistungen von A bis Z mit Filter nach Lebenslage und Fachbereich](medien/dienstleistungen-a-z-desktop.jpg)
![Suche mit Tippfehler: „Meinten Sie Führerschein?“](medien/suche-vorschlag-desktop.jpg)
![Standorte mit gezeichneter Übersichtskarte, ohne fremden Kartendienst](medien/standorte-desktop.jpg)
![Telefonverzeichnis im Intranet mit Suche, Kurzwahl und Raum](medien/intranet-telefonverzeichnis-desktop.jpg)
![Organigramm im Intranet als Liste, automatisch aus den Organisationseinheiten](medien/intranet-organigramm-desktop.jpg)
<img src="medien/intranet-checkliste-mobil.jpg" width="250" alt="Checkliste „Neu im Haus“ am Telefon">

![Redaktion: Dienstleistung im WordPress-Editor mit dem Kasten „Angaben“](medien/redaktion-desktop.jpg)
</details>

## In zwei Minuten selbst prüfen

**Im Browser, ohne Installation:** [Vorschau auf panoherbe.com](https://www.panoherbe.com/projekte/kreisportal)

**Ohne Installation:** oben auf dieser Seite „Code“ → „Download ZIP“ wählen, entpacken und `demo/index.html` im
Browser öffnen. Das ist eine statische Vorschau der Website mit 122 Seiten. Suche, Filter und Intranet brauchen den Server; die Seiten
sagen das selbst.

**Mit Docker** (Docker Desktop oder Docker Engine mit Compose):

```sh
git clone https://github.com/panoherbe/kreisportal.git
cd kreisportal
werkzeuge/einrichten.sh
```

Dann im Browser öffnen:

| Was | Adresse | Anmeldung |
|---|---|---|
| Website | http://127.0.0.1:18480/ | keine |
| Intranet | http://127.0.0.1:18480/intranet/ | `mitarbeiterin` |
| Redaktion | http://127.0.0.1:18480/wp-admin/ | `redaktion` (alle Bereiche) oder `fachredaktion` (nur Bauen) |

Das Passwort der Testkonten steht in `.env.beispiel` (`KP_DEMO_PASSWORT`). Es sind Testwerte für den
eigenen Rechner; die Website lauscht nur dort (127.0.0.1).

Zum Ausprobieren: in der Suche „Auto anmelden“ oder „Fuererschein“ eingeben; im Intranet die
Checkliste „Neu im Haus“ abhaken; als `fachredaktion` versuchen, „Fahrzeug zulassen“ zu bearbeiten
(geht nicht, anderer Fachbereich).

Messlauf wiederholen: `werkzeuge/messen/messen.sh` (schreibt `nachweis/<Datum>/` und `medien/`).

## Was Sie brauchen → läuft hier schon

| Was eine Kreisverwaltung braucht | So ist es im Prototyp |
|---|---|
| Barrierefreiheit nach BITV 2.0 bzw. Landesrecht (EN 301 549, WCAG) | 0 automatisch gefundene Verstöße in 92 Prüfungen; Startseite ganz mit der Tastatur bedienbar (66 von 66 Stationen sichtbar markiert); „Zum Inhalt springen“; Muster der Erklärung zur Barrierefreiheit mit „Barriere melden“ |
| Suche über alles und Suche nach Dienstleistungen | eine Suche mit Filtern nach Bereich, Lebenslage und Fachbereich; versteht Alltagswörter („Auto anmelden“ findet „Fahrzeug zulassen“) und Tippfehler („Fuererschein“ → „Meinten Sie Führerschein?“); funktioniert auch ohne JavaScript |
| Dienstleistungen mit allen Angaben | 26 Beispiel-Dienstleistungen: Voraussetzungen, Unterlagen, Kosten, Dauer, Fristen, zuständige Stelle, Ansprechperson, Rechtsgrundlagen |
| Lebenslagen | 8 Lebenslagen als Kacheln auf der Startseite |
| Online-Termine | Knopf „Termin online buchen“ je Dienstleistung, führt zum Terminsystem der Verwaltung (im Prototyp eine Muster-Adresse) |
| Ansprechpersonen und Organisationseinheiten | 23 Ansprechpersonen, 19 Organisationseinheiten; Organigramm als lesbare Liste statt als Bild |
| Standorte und Orientierung | Standortseiten mit Öffnungszeiten, Anfahrt und Barrierefreiheit vor Ort; Übersichtskarte ohne fremden Kartendienst; Brotkrumen („Sie sind hier“) auf jeder Unterseite |
| Aktuelles und Presse, Veranstaltungen, Stellen, Ausschreibungen | je eine Übersicht und Einzelseiten; Termine nach Monaten; Ausschreibungen mit Status „offen“ oder „beendet“ |
| Gut gefunden werden (Suchmaschinen und KI-Suche) | strukturierte Daten auf 8 von 8 geprüften Seitentypen (Dienstleistung, Veranstaltung, Stelle, Behörde u. a.); Sitemap mit 121 Adressen; `llms.txt` für KI-Suchsysteme |
| Mehrere Sprachen, auch Regional- und Minderheitensprachen | Deutsch, Englisch, Leichte Sprache; Muster für eine Regional- oder Minderheitensprache (hier Niedersorbisch), sauber als eigene Sprache gekennzeichnet; Platz für Gebärdensprache-Videos |
| Offene Schnittstellen | Dienstleistungen, Ansprechpersonen und Organisationseinheiten als JSON und CSV ([Beschreibung](docs/SCHNITTSTELLEN.md)) |
| Intranet | Startseite mit Meldungen und Terminen; Telefonverzeichnis mit Suche; Organigramm; Seiten der 5 Fachbereiche; Richtlinien, Vorlagen und Formulare; interne Termine, Fortbildungen und Stellen; Checkliste „Neu im Haus“, die sich den Fortschritt merkt; Wissensdatenbank mit 11 Antworten |
| Rollen und Rechte | Administration, zentrale Redaktion, Fachredaktion (nur der eigene Fachbereich, neue Seiten gehen zur Freigabe), Mitarbeitende (nur lesen); mit WordPress selbst geprüft |
| Internes bleibt intern | ohne Anmeldung führen alle geprüften Intranet-Adressen zur Anmeldeseite; interne Dateien, interne Personen und Meldungen sind über Suche und Schnittstellen nicht zu finden |
| Pflege ohne Programmierung | WordPress-Editor mit einem Kasten „Angaben“ für jede Dienstleistung, Person oder Veranstaltung; Website und Intranet nutzen dieselben Daten |

## Was der Prototyp noch nicht ist

- **Keine Übernahme der bisherigen Website.** Bei einer Einführung kommen dazu: Bestandsaufnahme der Inhalte,
  Übernahme per Skript, Weiterleitungen der alten Adressen.
- **Keine Anmeldung über das Verzeichnis der Verwaltung** (Single Sign-on, Active Directory). Der
  Prototyp nutzt Testkonten in WordPress.
- **Kein eigenes Terminsystem.** Der Knopf führt zur Adresse eines vorhandenen Terminsystems; freie
  Termine direkt auf der Seite hängen von dessen Schnittstelle ab.
- **Übersetzungen nur als Beispiel.** Englisch gibt es für die Startseite; die niedersorbische Seite ist
  ein Platzhalter. Die Texte schreibt der Sprachdienst der Verwaltung. Die Leichte-Sprache-Seite ist
  nicht von einer Prüfgruppe geprüft. Videos in Gebärdensprache fehlen.
- **Barrierefreiheit automatisch geprüft, nicht von einer Prüfstelle.** 153 Stellen konnte das
  Prüfwerkzeug nicht selbst entscheiden (gezeichnete Karte, Tabellen am Telefon); sie sind von Hand
  nachgerechnet und erfüllen die Kontrastregeln. Die Beispiel-PDFs haben keine Struktur-Tags.
- **Freigabe von Änderungen:** Neue Seiten der Fachredaktion gehen zur Freigabe an die zentrale
  Redaktion; Änderungen an schon veröffentlichten Seiten des eigenen Bereichs gehen sofort online
  (mit Versionsgeschichte). Ein Vier-Augen-Ablauf auch dafür kommt bei einer Einführung dazu.
- **Menüs und interne Dateiliste sind im Prototyp fest eingestellt**; bei einer Einführung pflegt die Redaktion
  beides selbst.
- **Die Karte ist eine Zeichnung.** Eine echte Karte kommt bei einer Einführung von einem eigenen Kartenserver,
  damit keine Daten an fremde Dienste gehen.
- **Kein Betrieb:** Hosting, Sicherung, Updates, Lasttests und Ladezeiten unter echter Last sind nicht
  Teil des Prototyps. Ladezeiten wurden nicht gemessen, weil der Messrechner unter fremder Last lief.

## Kontakt

Panagiotis Herbe · [panoherbe.com](https://panoherbe.com)

---

## Technik für die IT

**Aufbau.** Drei Container (`docker-compose.yml`): WordPress 7.1.5 mit PHP 8.6.0 und Apache, MariaDB
12.3.4 (LTS-Reihe), WP-CLI 2.12.0 nur für Einrichtung und Pflege. Die Website bindet nur an
`127.0.0.1:${KP_PORT}` (Vorgabe 18480). Daten liegen in den Volumes `kreisportal-db` und
`kreisportal-wp`. Fehler gehen nur in ein Protokoll außerhalb des Web-Verzeichnisses (`/tmp/kreisportal-debug.log` im Container),
nie auf die Seite.

**Theme `wp-content/themes/kreisportal`.** Block-Theme mit `theme.json` (Farben mit geprüften
Kontrasten, Grundschrift 18 px, Systemschrift statt Web-Fonts), Vorlagen in `templates/`, Kopf und
Fuß in `parts/`, Bausteine der Startseite in `patterns/`. Kopf, Menü und Sprunglink rendert der Server;
das einzige Skript klappt das Menü am Telefon auf (ohne Skript bleibt die Liste sichtbar). Emoji-Skript,
Generator-Angabe, Profilbilder (Gravatar) und Verweise auf fremde Server sind abgeschaltet; die
Benutzer-Schnittstelle der REST-API antwortet nur Angemeldeten.

**Plugin `wp-content/plugins/kreisportal-inhalte`.** Ohne kostenpflichtige Zusatz-Plugins:

- Inhaltstypen Dienstleistung, Ansprechperson, Organisationseinheit (hierarchisch), Standort,
  Veranstaltung, Stellenangebot, Ausschreibung; im Intranet Meldung, Wissensartikel, Intranet-Seite.
  Taxonomien Lebenslage, Fachbereich, Veranstaltungsart, Wissensbereich. Felder als WordPress-Metadaten
  mit eigenem Eingabekasten (`includes/felder.php`).
- Dynamische Blöcke `kreisportal/…` (Suche, A bis Z, Organigramm, Telefonverzeichnis, Checkliste …),
  serverseitig gerendert, im Editor mit Vorschau.
- Suche: Filter über GET-Parameter, Synonymfeld im SQL der Kern-Suche, Dienstleistungen zuerst,
  Vorschläge per `datalist`, „Meinten Sie“ über Editierdistanz (`includes/suche.php`).
- JSON-LD, Beschreibung, Sitemap-Filter (`includes/seo.php`); Sprachfassungen mit `lang` und
  `hreflang` (`includes/sprachen.php`); JSON/CSV-Exporte und `/llms.txt` (`includes/schnittstellen.php`).

**Warum das Intranet in derselben Installation läuft.** Organisationseinheiten und Personen werden
einmal gepflegt und speisen Website, Telefonverzeichnis und Organigramm; es gibt ein Rechtemodell,
eine Anmeldung und ein Update statt zwei. Interne Einträge haben den WordPress-Status „privat“: Der
Kern blendet sie dann in Abfragen, Suche, Feeds, Sitemap und REST-API für alle aus, die das Recht
`read_private_kp_inhalte` nicht haben. Zusätzlich leitet jeder Aufruf unter `/intranet/` ohne
Anmeldung zur Anmeldeseite, und interne Dateien liegen außerhalb des Upload-Ordners
(`wp-content/kreisportal-intern/`, direkter Abruf 403 per Apache-Regel; im Betrieb liegt der Ordner außerhalb des
Web-Verzeichnisses) und gehen nur über `/intranet/datei/…` an
angemeldete Beschäftigte. Eine getrennte Intranet-Instanz (anderes Netz, andere Anmeldung) wäre mit
denselben Bausteinen als zweite Installation möglich; im Prototyp ist das nicht ausprobiert.

**Rollen** (`includes/rollen.php`): `administrator`, `kp_zentrale_redaktion`, `kp_fachredaktion`
(Benutzerfeld `kp_fachbereich` begrenzt das Bearbeiten auf den eigenen Fachbereich; ohne gesetztes Feld darf ein
Fachredaktionskonto nichts bearbeiten; im Prototyp setzt die Administration das Feld per WP-CLI:
`wp user meta update <konto> kp_fachbereich <bereich>`), `kp_mitarbeitende`.

**Beispieldaten.** `inhalte/beispieldaten.json`, eingespielt mit `wp kreisportal beispieldaten`
(idempotent; Termine und Fristen relativ zum Tag der Einrichtung). Rufnummern aus dem Bereich
030 23125, den die Bundesnetzagentur für Film und Fernsehen freihält; E-Mail- und Web-Adressen unter
der reservierten Endung `.example`.

**Messen.** `werkzeuge/messen/messen.sh` baut eine Messumgebung aus dem offiziellen Playwright-Image
(1.65.3) mit axe-core 4.14.1 (Prüfsumme aus der npm-Registry), prüft alle Ansichten, Tastatur,
Struktur, Rechte und HTML (Nu Html Checker) und schreibt `nachweis/<Datum>/`.

**Statische Vorschau.** `werkzeuge/exportieren.sh` spiegelt die öffentliche Website mit GNU wget nach
`demo/`.

**Stoppen und aufräumen.** `docker compose down` stoppt alles, die Daten bleiben;
`docker compose down -v` löscht auch die Daten. Neu einrichten: `werkzeuge/einrichten.sh`.

## Lizenz

GNU Affero General Public License, Version 3 oder später (`AGPL-3.0-or-later`), siehe [LICENSE](LICENSE).
Andere Lizenzbedingungen nach Vereinbarung. © 2026 Panagiotis Herbe.

Logo, Symbole, Übersichtskarte, Beispiel-PDFs und Bildschirmfotos sind selbst erstellt und stehen unter derselben
Lizenz; keine Web-Fonts, keine fremden Kartendaten.

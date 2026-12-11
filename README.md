# Kreisportal

**Website und Intranet für einen Landkreis, gebaut mit WordPress: Bürgerinnen und Bürger finden jede
Dienstleistung mit Unterlagen, Kosten und Termin in wenigen Klicks, Beschäftigte finden Telefonnummern,
Vorlagen und Neuigkeiten an einem Ort, und die Redaktion pflegt alles ohne Programmierkenntnisse.**
Der Prototyp läuft (Stand 06.12.2026). Landkreis, Orte, Personen, Kosten und Fristen darin sind erfunden; die
Messwerte unten sind echt gemessen.

> **Demo-Version.** Dieses Repository zeigt Bilder, Messwerte und Prüfprotokolle des Prototyps. Der Quellcode (Theme,
> Erweiterung, Einrichtung) ist nicht Teil der Demo-Version. Fassungen bis einschließlich Commit `eaa7506` stehen
> unter AGPL-3.0-or-later, ab dem Commit „Demo-Version“ (11.12.2026) gilt: alle Rechte vorbehalten.
> **Vorführung und Einsicht im Termin für Verwaltungen und Vergabestellen auf Anfrage:**
> [kontakt@panoherbe.com](mailto:kontakt@panoherbe.com).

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

## Ansehen

**Im Browser, ohne Installation:** [Vorschau auf panoherbe.com](https://www.panoherbe.com/projekte/kreisportal),
eine statische Fassung der Website mit 122 Seiten. Suche, Filter, Intranet und Redaktion laufen in der Installation;
eine Vorführung mit Einsicht im Termin gibt es für Verwaltungen und Vergabestellen auf Anfrage.

Die Messprotokolle nennen Skripte (`werkzeuge/…`) und die statische Vorschau (`demo/`) des vollen Stands; beide sind in
dieser Demo-Version nicht enthalten, die Messdateien sind unverändert.

## Was Sie brauchen → im Prototyp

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
| Offene Schnittstellen | Dienstleistungen, Ansprechpersonen und Organisationseinheiten als JSON und CSV |
| Intranet | Startseite mit Meldungen und Terminen; Telefonverzeichnis mit Suche; Organigramm; Seiten der 5 Fachbereiche; Richtlinien, Vorlagen und Formulare; interne Termine, Fortbildungen und Stellen; Checkliste „Neu im Haus“, die sich den Fortschritt merkt; Wissensdatenbank mit 11 Antworten |
| Rollen und Rechte | Administration, zentrale Redaktion, Fachredaktion (nur der eigene Fachbereich, neue Seiten gehen zur Freigabe), Mitarbeitende (nur lesen); mit WordPress selbst geprüft |
| Internes bleibt intern | ohne Anmeldung führen alle geprüften Intranet-Adressen zur Anmeldeseite; interne Dateien, interne Personen und Meldungen sind über Suche und Schnittstellen nicht zu finden |
| Pflege ohne Programmierung | WordPress-Editor mit einem Kasten „Angaben“ für jede Dienstleistung, Person oder Veranstaltung; Website und Intranet nutzen dieselben Daten |

## Was bei einer Einführung dazukommt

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

**Aufbau.** WordPress 7.1.5 mit PHP 8.6.0 und Apache, MariaDB 12.3.4 (LTS-Reihe), WP-CLI 2.12.0, in Containern; die
Website bindet nur an 127.0.0.1. Eigenes Block-Theme (`theme.json` mit geprüften Kontrasten, Grundschrift 18 px,
Systemschrift statt Web-Fonts) und eine eigene Erweiterung für Inhaltstypen, Suche, strukturierte Daten, Sprachfassungen,
Schnittstellen und Rollen, ohne kostenpflichtige Zusatz-Plugins. Website und Intranet laufen in einer Installation;
interne Einträge sind für Nicht-Angemeldete in Abfragen, Suche, Feeds, Sitemap und REST-API ausgeblendet, interne Dateien
gehen nur an angemeldete Beschäftigte.

**Messen.** Messumgebung aus dem offiziellen Playwright-Image (1.65.3) mit axe-core 4.14.1 (Prüfsumme aus der
npm-Registry); geprüft werden alle Ansichten, Tastatur, Struktur, Rechte und HTML (Nu Html Checker). Ergebnisse in
`nachweis/`.

**Quellcode und Einrichtung** gehören nicht zur Demo-Version; Vorführung und Einsicht im Termin auf Anfrage.

## Lizenz

© 2026 Panagiotis Herbe. Alle Rechte vorbehalten, siehe [LICENSE](LICENSE). Fassungen bis einschließlich Commit `eaa7506`
(06.–09.12.2026) wurden unter AGPL-3.0-or-later veröffentlicht und bleiben unter dieser Lizenz.

Logo, Symbole, Übersichtskarte und Bildschirmfotos sind selbst erstellt; keine Web-Fonts, keine fremden Kartendaten.

# Schnittstellen des Kreisportals

Alle Schnittstellen sind ohne Anmeldung lesbar und geben nur **veröffentlichte** Einträge und nur
**öffentliche** Felder aus. Interne Inhalte (Intranet, Status „privat“) erscheinen nie. Die Daten im
Prototyp sind erfunden.

Basisadresse im Prototyp: `http://127.0.0.1:18480` (Port aus `.env`).

## Dienstleistungen, Ansprechpersonen, Organisationseinheiten

| Adresse | Inhalt |
|---|---|
| `GET /wp-json/kreisportal/v1/dienstleistungen` | alle Dienstleistungen als JSON |
| `GET /wp-json/kreisportal/v1/dienstleistungen?format=csv` | dieselben Daten als CSV |
| `GET /wp-json/kreisportal/v1/ansprechpersonen` | Ansprechpersonen (JSON; `?format=csv` für CSV) |
| `GET /wp-json/kreisportal/v1/organisationseinheiten` | Organisationseinheiten mit Leitung und Über-Einheit (JSON; `?format=csv`) |

**JSON** hat diesen Rahmen:

```json
{
  "quelle": "Landkreis Lindenheide (erfunden, Beispieldaten)",
  "stand": "2026-12-06T20:56:00+01:00",
  "anzahl": 26,
  "eintraege": [ { "id": 123, "titel": "Fahrzeug zulassen", "…": "…" } ]
}
```

**CSV**: Trennzeichen Semikolon, UTF-8 mit BOM (Tabellenprogramme lesen Umlaute dann richtig),
erste Zeile mit den Spaltennamen. Listenfelder (Unterlagen, Voraussetzungen …) sind mit `; `
verbunden.

### Felder der Dienstleistungen

| Feld | Bedeutung |
|---|---|
| `id` | interne Nummer |
| `titel` | Name der Dienstleistung |
| `kurzbeschreibung` | ein Satz |
| `adresse` | Seite auf der Website |
| `lebenslagen`, `fachbereich` | Zuordnungen |
| `zustaendige_stelle` | Organisationseinheit |
| `voraussetzungen`, `unterlagen`, `rechtsgrundlagen` | Listen |
| `kosten`, `bearbeitungsdauer`, `fristen` | Text |
| `online_antrag`, `terminbuchung` | Adressen (im Prototyp Muster-Adressen unter `.example`) |
| `suchbegriffe` | Synonyme, die die Suche mitverwendet |
| `geaendert` | letzte Änderung (ISO 8601) |

### Felder der Ansprechpersonen

`id`, `name`, `funktion`, `organisationseinheit`, `telefon`, `email`, `raum`, `standort`,
`sprechzeiten`, `adresse`. Interne Felder (Kurzwahl, Vertretung) und nur intern geführte Personen
fehlen absichtlich.

### Felder der Organisationseinheiten

`id`, `name`, `kurzname`, `art`, `uebergeordnet`, `leitung`, `telefon`, `email`, `adresse`.

## Weitere maschinenlesbare Daten

| Adresse | Inhalt |
|---|---|
| `/wp-sitemap.xml` | XML-Sitemap (WordPress-Kern), ohne Intranet und ohne Benutzerseiten |
| `/llms.txt` | Übersicht in Markdown für Sprachmodelle und KI-Suchsysteme |
| jede Seite | strukturierte Daten nach schema.org als JSON-LD: `GovernmentService`, `Event`, `JobPosting`, `GovernmentOrganization`, `GovernmentOffice`, `Person`, `BreadcrumbList`, auf der Startseite `WebSite` mit Suchfunktion |
| `/wp-json/wp/v2/…` | REST-API des WordPress-Kerns (lesend; private Einträge nur mit Anmeldung) |

## Anbindung weiterer Systeme (bei einer Einführung zu ergänzen)

- **Terminvergabe:** Jede Dienstleistung hat das Feld „Terminbuchung (Adresse im Terminsystem)“.
  Der Knopf „Termin online buchen“ führt dorthin. Eine tiefere Anbindung (freie Termine auf der
  Seite anzeigen) hängt von der Schnittstelle des gewählten Terminsystems ab.
- **Zuständigkeitsfinder, Verwaltungsportale, Leistungskataloge:** Die Felder der Dienstleistung
  lassen sich um einen Leistungsschlüssel ergänzen; der Export oben ist der Ausgangspunkt für einen
  Abgleich.
- **Anmeldung im Intranet über das Verzeichnis der Verwaltung (SSO):** im Prototyp nicht enthalten;
  WordPress unterstützt das über gängige Erweiterungen für SAML oder OpenID Connect.

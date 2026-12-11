# Nachmessung nach dem unabhängigen Endcheck (06.12.2026, abends)

> **Hinweis 11.12.2026:** Skripte (`werkzeuge/`) und statische Vorschau (`demo/`) gehören zum vollen Stand und sind
> in der Demo-Version dieses Repositorys nicht enthalten; die Messdateien in diesem Ordner sind unverändert.

Ergänzt das Messprotokoll [`../2026-12-06/PROTOKOLL.md`](../2026-12-06/PROTOKOLL.md); jenes bleibt unverändert.

**Geändert nach dem Endcheck:** Ein Fachredaktionskonto ohne zugewiesenen Fachbereich darf nichts bearbeiten
(vorher: alles); Profilbilder (Gravatar) aus; Fehlerprotokoll außerhalb des Web-Verzeichnisses
(`/tmp/kreisportal-debug.log`); Benutzerliste der REST-API und Autorenseiten nur für Angemeldete; Fußzeile
„AGPL-3.0-or-later“ mit Link zum Quelltext; Texte der README. Danach statische Vorschau neu exportiert (122 Seiten)
und mit `DATUM=2026-12-06-nach-pruefer-c NUR=axe,tastatur,struktur werkzeuge/messen/messen.sh` neu gemessen
(Rohdaten in diesem Ordner, keine neuen Bilder).

| Messung | Ergebnis | Datei |
|---|---|---|
| axe-core 4.14.1, 46 Ansichten × Computer/Telefon | 92 Prüfungen, **0 Verstöße** | `axe.json`, `ergebnisse.json` |
| Tastatur, Startseite | **66 von 66** Stopps sichtbar markiert (einer mehr: der Quelltext-Link in der Fußzeile); Sprunglink zuerst, springt zu `#inhalt` | `tastatur.json` |
| Nu Html Checker | 0 Fehler | `html-pruefung.json` |
| PHP-Protokoll | 0 Zeilen | `php-protokoll-zeilen.txt` |

**Von Hand geprüft (WP-CLI, 06.12.2026):** Fachredaktion mit Fachbereich „Bauen und Umwelt“ darf „Bauantrag“
bearbeiten, „Fahrzeug zulassen“ nicht; ein neues Fachredaktionskonto ohne Fachbereich darf keines von beiden (Konto
danach gelöscht); zentrale Redaktion darf beide. Ohne Anmeldung antworten `/wp-json/wp/v2/users` und `/?author=1`
mit 404.

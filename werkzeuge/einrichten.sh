#!/bin/sh
# Startet das Kreisportal und legt WordPress, Theme, Plugin und Beispieldaten an.
# Mehrfach ausführbar: vorhandene Inhalte werden aktualisiert, nicht verdoppelt.
#   werkzeuge/einrichten.sh
set -eu
cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
	cp .env.beispiel .env
	echo "Hinweis: .env aus .env.beispiel angelegt (Testwerte, nur für den eigenen Rechner)."
fi
. ./.env

docker compose up -d db wordpress

echo "Warte auf WordPress ..."
i=0
until docker compose exec -T wordpress test -f /var/www/html/wp-config.php 2>/dev/null; do
	i=$((i + 1))
	if [ "$i" -gt 90 ]; then
		echo "WordPress ist nach 3 Minuten nicht bereit. Protokoll: docker compose logs wordpress" >&2
		exit 1
	fi
	sleep 2
done

docker compose run --rm -T cli sh /werkzeuge/wp-einrichten.sh

echo
echo "Fertig. Website:  ${KP_URL:-http://127.0.0.1:18480}/"
echo "Intranet:         ${KP_URL:-http://127.0.0.1:18480}/intranet/  (Anmeldung „mitarbeiterin“, Passwort KP_DEMO_PASSWORT aus .env)"
echo "Redaktion:        ${KP_URL:-http://127.0.0.1:18480}/wp-admin/  (Anmeldung „redaktion“ oder „fachredaktion“)"

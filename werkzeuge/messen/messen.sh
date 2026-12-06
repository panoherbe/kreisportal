#!/bin/sh
# Messlauf: Barrierefreiheit, Tastatur, Struktur, Rechte, HTML-Prüfung, Bilder.
# Ergebnis: nachweis/<Datum>/ (ergebnisse.json, Rohdaten) und medien/*.jpg; PROTOKOLL.md schreibt ein Mensch aus ergebnisse.json.
#   werkzeuge/messen/messen.sh            alles
#   NUR=axe werkzeuge/messen/messen.sh    nur ein Teil (axe, tastatur, struktur, bilder)
set -eu
cd "$(dirname "$0")/../.."
. ./.env
DATUM=${DATUM:-$(TZ=Europe/Berlin date +%Y-%m-%d)}
AUS=nachweis/$DATUM
mkdir -p "$AUS" .cache/html medien

docker build -q -t kreisportal-messen:1.65.3 werkzeuge/messen >/dev/null
docker run --rm --network host --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/k -w /k kreisportal-messen:1.65.3 \
	python3 werkzeuge/messen/pruefen.py --basis "$KP_URL" --aus "$AUS" --html .cache/html --medien medien \
	--axe /opt/axe/axe.min.js --passwort "$KP_DEMO_PASSWORT" --nur "${NUR:-axe,tastatur,struktur,bilder}" | tee "$AUS/messlauf.log"

case "${NUR:-alles}" in alles|*struktur*)
	docker run --rm --user "$(id -u):$(id -g)" -v "$PWD/.cache/html":/seiten:ro ghcr.io/validator/validator:latest \
		java -jar /vnu.jar --format json --exit-zero-always /seiten/ 2>&1 | grep -v '^Picked up JAVA_TOOL_OPTIONS' > "$AUS/html-pruefung.json"
	docker run --rm ghcr.io/validator/validator:latest java -jar /vnu.jar --version 2>&1 | grep -v '^Picked up JAVA_TOOL_OPTIONS' > "$AUS/html-pruefer-version.txt" || true
	;;
esac

docker compose run --rm -T cli wp eval-file /werkzeuge/messen/rechte.php > "$AUS/rechte.json"
docker compose run --rm -T cli wp eval-file /werkzeuge/messen/versionen.php > "$AUS/versionen-installation.json"
docker compose exec -T wordpress sh -c 'test -f /tmp/kreisportal-debug.log && wc -l < /tmp/kreisportal-debug.log || echo 0' > "$AUS/php-protokoll-zeilen.txt"
for bild in wordpress:7.1.5-php8.6-apache wordpress:cli-2.12.0-php8.6 mariadb:12.3.4 mcr.microsoft.com/playwright/python:v1.65.3-noble ghcr.io/validator/validator:latest; do
	printf '%s %s\n' "$bild" "$(docker image inspect "$bild" --format '{{index .RepoDigests 0}}')"
done > "$AUS/images.txt"
docker run --rm --user "$(id -u):$(id -g)" -v "$PWD":/k -w /k python:3.13-slim-trixie python3 werkzeuge/messen/kontraste.py "$AUS/kontraste.json"
docker run --rm --user "$(id -u):$(id -g)" -v "$PWD":/k -w /k python:3.13-slim-trixie python3 werkzeuge/messen/zusammenfassen.py "$AUS"

#!/bin/sh
# Statischer Export der öffentlichen Website nach demo/ (klickbarer Prototyp ohne Server).
# Suche, Filter und Intranet brauchen den Server; die Seiten sagen das in der Vorschau selbst.
#   werkzeuge/exportieren.sh
set -eu
cd "$(dirname "$0")/.."
. ./.env
URL=${KP_URL:-http://127.0.0.1:18480}
docker build -q -t kreisportal-export:1 werkzeuge/export >/dev/null
rm -rf demo.neu && mkdir demo.neu
docker run --rm --network host --user "$(id -u):$(id -g)" -v "$PWD/demo.neu":/aus -w /aus kreisportal-export:1 \
	wget --mirror --page-requisites --adjust-extension --convert-links --no-host-directories \
	--no-verbose -e robots=off --header="X-Kreisportal-Statisch: 1" \
	--reject-regex '(/intranet|/wp-login\.php|/wp-admin|/wp-json|/feed|/xmlrpc\.php|/wp-sitemap|/llms\.txt|/comments/|[?&](s|q|zeit|status|p|page_id|replytocom)=)' \
	"$URL/" > .cache/export.log 2>&1 || true
rm -rf demo && mv demo.neu demo
printf 'Seiten: %s\nDateien: %s\nGröße: %s\n' "$(find demo -name '*.html' | wc -l)" "$(find demo -type f | wc -l)" "$(du -sh demo | cut -f1)"
grep -c "ERROR" .cache/export.log || true

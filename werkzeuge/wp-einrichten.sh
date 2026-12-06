#!/bin/sh
# Läuft im WP-CLI-Container (docker compose run --rm cli sh /werkzeuge/wp-einrichten.sh).
set -eu

i=0
until wp db check >/dev/null 2>&1; do
	i=$((i + 1))
	[ "$i" -gt 60 ] && { echo "Datenbank nicht erreichbar" >&2; exit 1; }
	sleep 2
done

if ! wp core is-installed 2>/dev/null; then
	wp core install --url="$KP_URL" --title="Landkreis Lindenheide" \
		--admin_user=admin --admin_password="$KP_ADMIN_PASSWORT" \
		--admin_email=admin@lindenheide.example --skip-email
fi

# Deutsches Sprachpaket (braucht Netz; ohne Netz bleibt die Oberfläche englisch).
wp language core install de_DE --activate || echo "Hinweis: Sprachpaket de_DE nicht geladen."
wp language core update >/dev/null 2>&1 || true

wp option update blogname "Landkreis Lindenheide"
wp option update blogdescription "Prototyp eines Kreisportals mit erfundenen Beispieldaten"
wp option update timezone_string Europe/Berlin
wp option update date_format "d.m.Y"
wp option update time_format "H:i"
wp option update start_of_week 1
wp option update blog_public 1
wp option update uploads_use_yearmonth_folders 0
wp rewrite structure '/presse/%postname%/' --category-base=thema --tag-base=schlagwort

wp theme activate kreisportal
wp plugin activate kreisportal-inhalte
for p in akismet hello; do wp plugin delete "$p" >/dev/null 2>&1 || true; done
for t in $(wp theme list --status=inactive --field=name); do wp theme delete "$t" >/dev/null 2>&1 || true; done

wp kreisportal beispieldaten /inhalte/beispieldaten.json
wp rewrite flush
wp cache flush >/dev/null 2>&1 || true

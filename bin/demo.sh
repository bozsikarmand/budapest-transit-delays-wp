#!/bin/sh
# Start a throwaway WordPress with this plugin and a demo page.
#   ./bin/demo.sh          start on http://127.0.0.1:8089 (PORT=... to change)
#   ./bin/demo.sh hu       the same, with the site language set to Hungarian
#   ./bin/demo.sh wp ...   run WP-CLI in the demo, e.g. ./bin/demo.sh wp transit-delays line 1
#   ./bin/demo.sh stop     remove the containers, volume and network
# Needs Docker. Login: admin / admin. Nothing is kept after "stop".
set -eu
port=${PORT:-8089}
p=btddemo
net=$p-net
plugin=$(cd "$(dirname "$0")/.." && pwd)

if [ "${1:-}" = stop ]; then
	docker rm -fv $p-web $p-db >/dev/null 2>&1 || true
	docker volume rm $p-html >/dev/null 2>&1 || true
	docker network rm $net >/dev/null 2>&1 || true
	echo "Stopped and removed."
	exit 0
fi

wp() {
	docker run --rm --network $net -u 33:33 -e WP_CLI_CACHE_DIR=/tmp/wp-cli -v $p-html:/var/www/html \
		-v "$plugin:/var/www/html/wp-content/plugins/budapest-transit-delays:ro" \
		-e WORDPRESS_DB_HOST=$p-db -e WORDPRESS_DB_USER=wp -e WORDPRESS_DB_PASSWORD=wp -e WORDPRESS_DB_NAME=wp \
		wordpress:cli wp "$@"
}

if [ "${1:-}" = wp ]; then
	shift
	wp "$@"
	exit
fi

docker network create $net >/dev/null
docker run -d --name $p-db --network $net -e MARIADB_ROOT_PASSWORD=root \
	-e MARIADB_DATABASE=wp -e MARIADB_USER=wp -e MARIADB_PASSWORD=wp mariadb:11 >/dev/null
docker run -d --name $p-web --network $net -p "127.0.0.1:$port:80" -v $p-html:/var/www/html \
	-v "$plugin:/var/www/html/wp-content/plugins/budapest-transit-delays:ro" \
	-e WORDPRESS_DB_HOST=$p-db -e WORDPRESS_DB_USER=wp -e WORDPRESS_DB_PASSWORD=wp -e WORDPRESS_DB_NAME=wp \
	-e WORDPRESS_DEBUG=1 wordpress:php8.3-apache >/dev/null

echo "Waiting for WordPress..."
i=0
until curl -fsS -o /dev/null "http://127.0.0.1:$port/wp-admin/install.php" 2>/dev/null; do
	i=$((i + 1)); [ $i -lt 60 ] || { echo "WordPress did not start" >&2; exit 1; }; sleep 2
done
until wp db check >/dev/null 2>&1; do sleep 2; done

wp core install --url="http://127.0.0.1:$port" --title="Budapest Transit Delays demo" \
	--admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email >/dev/null
wp rewrite structure '/%postname%/' >/dev/null
wp plugin activate budapest-transit-delays >/dev/null
if [ "${1:-}" = hu ]; then wp language core install hu_HU --activate >/dev/null; fi
wp post create --post_type=page --post_status=publish --post_title="Budapest Transit Delays" --post_name=transit-delays \
	--post_content='<!-- wp:budapest-transit-delays/overview /-->
<!-- wp:budapest-transit-delays/line {"line":"1","hours":24} /-->
<!-- wp:shortcode -->[budapest_transit_line line="7" hours="12" stops="no"]<!-- /wp:shortcode -->' >/dev/null

echo "Demo page:  http://127.0.0.1:$port/transit-delays/"
echo "Admin:      http://127.0.0.1:$port/wp-admin/  (admin / admin)"
echo "WP-CLI:     $0 wp transit-delays line 1"
echo "Stop:       $0 stop"

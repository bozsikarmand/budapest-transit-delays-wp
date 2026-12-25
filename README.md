# budapest-transit-delays-wp

[Magyar](README.hu.md)

WordPress plugin that shows how punctual Budapest public transport lines are. It reads the open [Budapest Transit Delays](https://kesesfigyelo.armands.dev) API, which collects BKK's GTFS Realtime vehicle positions every minute.

![Overview block, a tram line and a bus line](docs/screenshot-1.png)

## Try it

With Docker, from a clone of this repository:

```sh
./bin/demo.sh            # or: ./bin/demo.sh hu   (Hungarian site language)
```

It starts WordPress 7.2 with MariaDB on <http://127.0.0.1:8089>, activates the plugin and creates a demo page at `/transit-delays/` with both blocks and a shortcode. Log in at `/wp-admin/` with `admin` / `admin` to add blocks yourself. `./bin/demo.sh wp transit-delays line 1` runs a WP-CLI command in it; `./bin/demo.sh stop` removes everything.

On an existing site: download the zip from the releases page (or run `./bin/build.sh`), then Plugins → Add New → Upload Plugin.

## What it adds

| Part | What it shows |
|---|---|
| Block **Line reliability** / `[budapest_transit_line line="1" hours="24" stops="yes"]` | Share of observations 5 min or more late, mean delay, median and p90 of the latest hour, hourly median chart, worst stops. Window 1–72 h. |
| Block **Transit network now** / `[budapest_transit_overview trend="yes"]` | Network median delay, lines running late, vehicle positions this minute, worst line, collector uptime, 24 h trend. |
| `wp transit-delays status` | API base URL and whether the API answers. |
| `wp transit-delays line <line> [--hours=<n>] [--format=json]` | The figures a line block would show. |
| `wp transit-delays refresh [<line>...]` | Refreshes the cached overview, route list and the given lines; exits non-zero if any line fails. |
| Settings → Budapest Transit Delays | API base URL (https only), for self-hosted instances. |

Lines are given by short name (`1`, `M2`, `7E`) or BKK route id (`3010`). A short name used by several modes resolves in this order: metro, tram, trolleybus, bus, rail, ferry.

## Design decisions

- **Server-side rendering, no front-end JavaScript.** Visitors get plain HTML with an inline SVG chart. The API is called from the server, so visitors' IP addresses never reach it.
- **Stale-while-error cache in transients.** Each response is kept for a day. It is refreshed after the API's own cache lifetime (overview 60 s, line 300 s, routes 3600 s). If the refresh fails, the old copy is shown with a notice. After a failure the API is not called again for 60 seconds, so an outage does not slow down every page view. A database lock (`GET_LOCK`) lets only one page view refresh a key at a time, also when there is no copy yet.
- **Errors visible to editors only.** Visitors see nothing when the API is down and there is no cached copy.
- **No build step.** The editor script uses the `wp.*` globals; `assets/editor.asset.php` lists its dependencies.
- **Pure classes under test.** `Api_Client`, `Cache`, `Line_Summary`, `Routes` and `Renderer` need no WordPress; PHPUnit runs them with small stand-ins for the few WordPress functions they call.
- **GPL-2.0-or-later**, as the WordPress plugin directory expects. My other repositories are MIT.

## Development

Requires Docker only.

```sh
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app -e COMPOSER_HOME=/tmp/c composer:2 install
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app php:8.3-cli vendor/bin/phpunit
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app php:8.3-cli vendor/bin/phpcs
./bin/translations.sh   # after editing languages/budapest-transit-delays-hu_HU.po
```

The code follows the WordPress Coding Standards (WPCS 3) and PHPCompatibilityWP for PHP 8.1+. CI runs PHPUnit on PHP 8.1–8.4 and PHPCS on GitHub Actions and GitLab CI.

Tested by hand on WordPress 7.2 with PHP 8.3 and MariaDB 11: both blocks in the editor and on the front end, the shortcodes, the route picker REST endpoint, the WP-CLI commands and the Hungarian translation, with `WP_DEBUG` on and no notices.

## Related

- [budapest-transit-delays-v3](https://github.com/bozsikarmand/budapest-transit-delays-v3) – the Cloudflare Workers collector and API this plugin reads.
- [budapest-transit-delays-laravel](https://github.com/bozsikarmand/budapest-transit-delays-laravel) and [budapest-transit-delays-apex](https://github.com/bozsikarmand/budapest-transit-delays-apex) – the same system in Laravel and Oracle APEX.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).

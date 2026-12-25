=== Budapest Transit Delays ===
Contributors: bozsikarmand
Tags: transit, public transport, budapest, delay, block
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.2.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show how punctual Budapest public transport lines are: share of late observations, delays and worst stops, from the open Budapest Transit Delays API.

== Description ==

Budapest Transit Delays collects BKK's GTFS Realtime vehicle positions every minute and publishes delay statistics. This plugin shows them on a WordPress site.

* **Line reliability block** – share of observations 5 minutes or more late, mean delay, median and 90th percentile of the latest hour, an hourly median chart and the stops with the highest mean delay. Window: 1–72 hours.
* **Transit network now block** – network median delay, lines running late, vehicle positions this minute, the worst line and the collector's uptime, with a 24-hour trend.
* **Shortcodes** – `[budapest_transit_line line="1" hours="24" stops="yes"]` and `[budapest_transit_overview trend="yes"]`.
* **WP-CLI** – `wp transit-delays status`, `wp transit-delays line <line>` and `wp transit-delays refresh [<line>...]`.

Responses are cached in transients for as long as the API itself caches them (overview 1 minute, lines 5 minutes, route list 1 hour). If the API does not respond, the last good copy (up to one day old) is shown with a notice, and the API is not called again for a minute. Visitors never see error messages; editors do.

Lines can be given by short name (`1`, `M2`, `7E`) or by BKK route id (`3010`). When a short name exists in several modes, metro wins over tram, tram over trolleybus, trolleybus over bus.

Hungarian translation included.

== External services ==

This plugin connects to the Budapest Transit Delays API to fetch delay statistics. By default it uses https://kesesfigyelo.armands.dev, run by the plugin's author; the address can be changed under Settings → Budapest Transit Delays.

Requests are made from your server, not from visitors' browsers, when a page with one of this plugin's blocks or shortcodes is rendered and the cached copy is older than its lifetime, when an editor opens the line picker, and when a WP-CLI command is run. Each request sends the endpoint path (for example `/api/line/3010`) and a User-Agent containing the plugin version and your site's home URL. No visitor data is sent.

The source data is BKK's public GTFS Realtime feed. The API needs no registration or key, and its source code is public: https://github.com/bozsikarmand/budapest-transit-delays-v3. It runs on Cloudflare Workers, so Cloudflare handles the requests under its privacy policy: https://www.cloudflare.com/privacypolicy/.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/budapest-transit-delays` or install it from the Plugins screen.
2. Activate it.
3. Add the "Line reliability" or "Transit network now" block to a page, or use a shortcode.

== Frequently Asked Questions ==

= What counts as late? =

A vehicle observation with a delay of 300 seconds (5 minutes) or more. The threshold is applied by the API.

= Why does a line show no observations? =

The BKK feed contained no real-time delay data for that line in the selected window. Some metro lines, for example, publish little or none.

= Can I use my own instance of the API? =

Yes. Budapest Transit Delays is open source (https://github.com/bozsikarmand/budapest-transit-delays-v3). Enter its https address under Settings → Budapest Transit Delays.

== Screenshots ==

1. The network overview block, a tram line block and a bus line shortcode on the default theme.

== Upgrade Notice ==

= 0.2.0 =
Block, shortcode and WP-CLI names changed: re-add the blocks and update shortcodes.

== Changelog ==

= 0.2.4 =
* The short description fits the 150-character limit of the plugin directory. No code changes.

= 0.2.3 =
* The API now computes the hourly median and 90th percentile from every observation of the hour, and the stop means from a random sample of all vehicles instead of only the late ones, so these figures are lower than before 25 December 2026.
* The worst line now shows how many vehicles its median is based on.
* Fix: saving an invalid API base URL replaced your own address with the default. The previous address is now kept; an empty field restores the default.
* Fix: the source link pointed to the default site when another API was set.
* Fix: the transport modes in the editor's line picker were not translated, and suburban rail (HÉV) lines had none.

= 0.2.2 =
* Fix: during an API outage nearly every page view tried the API again and could wait for its timeout. After a failure the API is now left alone for a minute.
* Fix: several page views could refresh the same data at once, above all with an empty cache. A database lock now lets only one through.
* Fix: after changing the API base URL, data saved from the previous API was shown until it expired.
* Fix: the line block's description said "late departures"; the share is of vehicle observations.

= 0.2.1 =
* Fix: times from the API are UTC but were labelled as Budapest time; they are now converted, including the hour of the median delay and the WP-CLI output.
* Fix: the "last N hours" window now counts clock hours. Before, hours without data were skipped and older ones were used instead.
* Fix: `wp transit-delays refresh` now fails when the overview or route list could not be refreshed, and no longer stops with an uncaught exception for a line without a saved copy.

= 0.2.0 =
* Renamed to Budapest Transit Delays (slug `budapest-transit-delays`). Block names, shortcodes (`[budapest_transit_line]`, `[budapest_transit_overview]`), the WP-CLI command (`wp transit-delays`), the settings option and the text domain changed. Re-add blocks and shortcodes after updating; the API base URL setting must be entered again if it was changed.

= 0.1.1 =
* Fix: a shortcode widget was wider than the blocks in themes that constrain content width (box sizing).

= 0.1.0 =
* First release: line and overview blocks, shortcodes, WP-CLI commands, stale-while-error cache, Hungarian translation.

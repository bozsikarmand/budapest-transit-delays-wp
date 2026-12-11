#!/bin/sh
# Rebuild the POT and the compiled Hungarian translations with WP-CLI in Docker.
# The .po file is the source; edit it, then run this script from the repo root.
set -eu
wp() { docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app wordpress:cli wp "$@"; }
wp i18n make-pot . languages/budapest-transit-delays.pot --exclude=vendor,tests,build \
	--headers='{"Report-Msgid-Bugs-To":"https://github.com/bozsikarmand/budapest-transit-delays-wp/issues"}'
wp i18n update-po languages/budapest-transit-delays.pot languages/budapest-transit-delays-hu_HU.po
wp i18n make-mo languages
wp i18n make-php languages
# make-json removes JS strings from the .po it reads, so give it a copy.
tmp=$(mktemp -d "$PWD/.i18n.XXXXXX")
cp languages/budapest-transit-delays-hu_HU.po "$tmp/"
wp i18n make-json "$(basename "$tmp")" languages
rm -rf "$tmp"

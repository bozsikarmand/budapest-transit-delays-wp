#!/bin/sh
# Build build/budapest-transit-delays-<version>.zip with only the files WordPress needs.
set -eu
version=$(sed -n 's/^ \* Version: *//p' budapest-transit-delays.php)
rm -rf build && mkdir -p build/budapest-transit-delays
rsync -a --exclude-from=.distignore ./ build/budapest-transit-delays/
(cd build && zip -qr "budapest-transit-delays-$version.zip" budapest-transit-delays)
echo "build/budapest-transit-delays-$version.zip"

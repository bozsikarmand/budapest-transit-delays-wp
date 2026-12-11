#!/bin/sh
# Build build/kesesfigyelo-<version>.zip with only the files WordPress needs.
set -eu
version=$(sed -n 's/^ \* Version: *//p' kesesfigyelo.php)
rm -rf build && mkdir -p build/kesesfigyelo
rsync -a --exclude-from=.distignore ./ build/kesesfigyelo/
(cd build && zip -qr "kesesfigyelo-$version.zip" kesesfigyelo)
echo "build/kesesfigyelo-$version.zip"

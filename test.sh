#!/bin/sh
set -eu
cd "$(dirname "$0")"
find plandalf -name '*.php' -exec php -l {} \;
php tests/run.php
./build.sh
unzip -tq dist/plandalf.zip

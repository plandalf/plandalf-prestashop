#!/bin/sh
set -eu
cd "$(dirname "$0")"
mkdir -p dist
cp LICENSE README.md CHANGELOG.md plandalf/
trap 'rm plandalf/LICENSE plandalf/README.md plandalf/CHANGELOG.md' EXIT
zip -qXr dist/new.zip plandalf -x '*/.DS_Store'
mv dist/new.zip dist/plandalf.zip

#!/usr/bin/env bash
# Crea dist/ad-bricks-addons.zip e dist/update.json per la versione indicata.
# Uso: bash bin/build-release.sh 1.2.3
set -euo pipefail
cd "$(dirname "$0")/.."
version="$1"

header=$(sed -n 's/^ \* Version: //p' ad-bricks-addons.php | tr -d '\r')
const=$(sed -n "s/^define( 'AD_ADDONS_VERSION', '\(.*\)' );.*/\1/p" ad-bricks-addons.php)
if [[ ! "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ || "$version" != "$header" || "$version" != "$const" ]]; then
	echo "Versioni diverse: tag $version, intestazione $header, costante $const" >&2
	exit 1
fi

notes=$(awk -v v="## $version" '{sub(/\r$/,"")} $0==v{on=1;next} /^## /{on=0} on' CHANGELOG.md)
if [[ -z "${notes//[[:space:]]/}" ]]; then
	echo "Manca la versione $version in CHANGELOG.md" >&2
	exit 1
fi

rm -rf dist
mkdir -p dist/ad-bricks-addons
cp -r ad-bricks-addons.php assets includes modules README.md CHANGELOG.md dist/ad-bricks-addons/
(cd dist && zip -qr ad-bricks-addons.zip ad-bricks-addons)
rm -rf dist/ad-bricks-addons
printf '%s\n' "$notes" > dist/notes.md
jq -n --arg version "$version" --arg changelog "$notes" '{version: $version, changelog: $changelog}' > dist/update.json

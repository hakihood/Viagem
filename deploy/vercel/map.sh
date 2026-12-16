#!/bin/sh
# Puts the map files into the built frontend, so the CDN of Vercel serves them. The basemap and
# the mosaic are uploaded from deploy/vercel/map. The terrain would not fit under the upload limit
# with them, so it is cut here the way `terrain:extract` does it. Its checksum is of the file whose
# date the database records, so the build fails once Mapterhorn publishes other data.
#
# Usage: deploy/vercel/map.sh DIRECTORY. The build of the web service in vercel.json runs it.
set -eu

PMTILES_VERSION=1.31.2
PMTILES_SHA256=3ed7dbf4ec2e6dfe5e25b6f70d1ffc932729f93c86db353bf514dd71010a312f
TERRAIN_BOUNDS=14.954231,50.125296,15.891563,50.696960
TERRAIN_SHA256=2f2ec9b9234b55a8b4f10fd77113620d0fd188bbb1a8aeb25aa43659f26b01bd

map=$(dirname "$0")/map
out=$1
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT

mkdir -p "$out"
cp "$map/basemap.pmtiles" "$map/mosaic.json" "$map/mosaic.png" "$out/"

curl -fsSLo "$tmp/pmtiles.tar.gz" \
    "https://github.com/protomaps/go-pmtiles/releases/download/v$PMTILES_VERSION/go-pmtiles_${PMTILES_VERSION}_Linux_x86_64.tar.gz"
echo "$PMTILES_SHA256  $tmp/pmtiles.tar.gz" | sha256sum -c -
tar -xzf "$tmp/pmtiles.tar.gz" -C "$tmp" pmtiles

extract() {
    "$tmp/pmtiles" extract "https://download.mapterhorn.com/$1.pmtiles" "$tmp/$1.pmtiles" \
        --bbox="$TERRAIN_BOUNDS" --maxzoom=13
}

# Mapterhorn answers 503 now and then, which a short wait gets over.
for archive in planet 6-34-21; do
    attempt=1
    until extract "$archive"; do
        [ "$attempt" -lt 5 ] || exit 1
        sleep $((attempt * 10))
        attempt=$((attempt + 1))
    done
done
"$tmp/pmtiles" merge "$tmp/planet.pmtiles" "$tmp/6-34-21.pmtiles" "$out/terrain.pmtiles"
echo "$TERRAIN_SHA256  $out/terrain.pmtiles" | sha256sum -c -

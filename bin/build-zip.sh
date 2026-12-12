#!/usr/bin/env bash
# Build a clean, installable zip of the plugin in dist/.
# Every path listed in .distignore is left out.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SLUG="widgetoscope-widget-usage-audit-for-elementor"
VERSION="$(sed -n 's/^ \* Version: *//p' "$ROOT/$SLUG.php" | tr -d '[:space:]')"
BUILD_DIR="$(mktemp -d)"
trap 'rm -rf "$BUILD_DIR"' EXIT

mkdir -p "$BUILD_DIR/$SLUG" "$ROOT/dist"

EXCLUDES=()
while IFS= read -r line; do
	[[ -z "$line" || "$line" == \#* ]] && continue
	EXCLUDES+=("--exclude=$line")
done < "$ROOT/.distignore"

rsync -a "${EXCLUDES[@]}" "$ROOT/" "$BUILD_DIR/$SLUG/"

ZIP="$ROOT/dist/$SLUG-$VERSION.zip"
rm -f "$ZIP"
(cd "$BUILD_DIR" && zip -rq "$ZIP" "$SLUG")

echo "Built $ZIP"
unzip -l "$ZIP"

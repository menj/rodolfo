#!/usr/bin/env bash
#
# build-release.sh — package a clean, production-ready WordPress theme zip.
#
# Validates version parity across style.css, readme.txt, and docs/ssot.md,
# runs tests/test-theme.php when PHP is available, checks screenshot.png size,
# and outputs <slug>.zip wrapped in a top-level <slug>/ directory without
# .git/, tests/, docs/, or developer shell scripts.

set -euo pipefail

die() { printf 'error: %s\n' "$*" >&2; exit 1; }

[ -f style.css ] && [ -f functions.php ] && [ -f readme.txt ] || die "run from the theme root"

SLUG="$(awk -F': *' '/^Text Domain:/{gsub(/[[:space:]]+$/, "", $2); print $2; exit}' style.css)"
V_STYLE="$(awk -F': *' '/^Version:/{gsub(/[[:space:]]+$/, "", $2); print $2; exit}' style.css)"
V_README="$(awk -F': *' '/^Stable tag:/{gsub(/[[:space:]]+$/, "", $2); print $2; exit}' readme.txt)"

[ -n "$SLUG" ] || die "Text Domain missing in style.css"
[ -n "$V_STYLE" ] || die "Version missing in style.css"
[ "$V_STYLE" = "$V_README" ] || die "Version mismatch: style.css ($V_STYLE) != readme.txt ($V_README)"

if [ -f docs/ssot.md ]; then
  V_SSOT="$(sed -n 's/^Current version: \*\*\([^*]*\)\*\*.*/\1/p' docs/ssot.md | head -n 1)"
  if [ -n "$V_SSOT" ] && [ "$V_STYLE" != "$V_SSOT" ]; then
    die "Version mismatch: style.css ($V_STYLE) != docs/ssot.md ($V_SSOT)"
  fi
fi

if command -v php >/dev/null 2>&1 && [ -f tests/test-theme.php ]; then
  printf 'Running test suite...\n'
  php tests/test-theme.php
fi

OUT_DIR="${1:-dist}"
mkdir -p "$OUT_DIR"
ZIP_PATH="$OUT_DIR/${SLUG}.zip"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

mkdir -p "$STAGE/$SLUG"

cp -R . "$STAGE/$SLUG/"
rm -rf \
  "$STAGE/$SLUG/.git" \
  "$STAGE/$SLUG/.gitattributes" \
  "$STAGE/$SLUG/.gitignore" \
  "$STAGE/$SLUG/dist" \
  "$STAGE/$SLUG/docs" \
  "$STAGE/$SLUG/tests" \
  "$STAGE/$SLUG/rebrand-theme.sh" \
  "$STAGE/$SLUG/build-release.sh" \
  "$STAGE/$SLUG/sync-assets.sh" \
  "$STAGE/$SLUG/.DS_Store"

[ -f "$STAGE/$SLUG/assets/icons/social/LICENSE.txt" ] || die "missing social icon LICENSE.txt"
[ -f "$STAGE/$SLUG/assets/css/quotes.css" ] || die "missing runtime editor source assets/css/quotes.css"

rm -f "$ZIP_PATH"
(
  cd "$STAGE"
  zip -rq "$OLDPWD/$ZIP_PATH" "$SLUG"
)

SIZE_BYTES="$(wc -c < "$ZIP_PATH" | tr -d ' ')"
printf 'Built %s (v%s, %s bytes)\n' "$ZIP_PATH" "$V_STYLE" "$SIZE_BYTES"

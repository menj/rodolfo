#!/usr/bin/env bash
#
# sync-assets.sh — re-minify edited CSS and JS source twins.
# Leaves assets/css/theme.min.css untouched (compiled Tailwind v4 output).

set -euo pipefail

command -v npx >/dev/null 2>&1 || { printf 'error: npx is required to minify assets\n' >&2; exit 1; }

for src in assets/js/*.js; do
  [[ "$src" == *.min.js ]] && continue
  npx --yes esbuild "$src" --minify --target=es2020 --outfile="${src%.js}.min.js"
done

for src in assets/css/*.css; do
  [[ "$src" == *.min.css ]] && continue
  [[ "$src" == "assets/css/theme.css" ]] && continue
  npx --yes esbuild "$src" --minify --outfile="${src%.css}.min.css"
done

printf 'Synced all .min.js and .min.css twins.\n'

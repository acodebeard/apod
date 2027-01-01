#!/usr/bin/env bash
set -euo pipefail

js_files=(
  assets/js/apod.js
  assets/js/apod.min.js
  assets/js/video.js
  assets/js/video.min.js
  assets/js/viewer.js
  assets/js/entry-tools.js
  assets/js/favorites.js
)

css_files=(
  assets/css/critical.css
  assets/css/critical.min.css
  assets/css/refined.css
  assets/css/refined.min.css
)

for file in "${js_files[@]}"; do
  if [[ ! -s "$file" ]]; then
    printf 'Missing or empty asset: %s\n' "$file" >&2
    exit 1
  fi

  node --check "$file" >/dev/null
done

for file in "${css_files[@]}"; do
  if [[ ! -s "$file" ]]; then
    printf 'Missing or empty asset: %s\n' "$file" >&2
    exit 1
  fi
done

if command -v cleancss >/dev/null 2>&1; then
  cleancss -o /tmp/apod-critical-css-check.min.css assets/css/critical.css
  if ! cmp -s /tmp/apod-critical-css-check.min.css assets/css/critical.min.css; then
    printf 'assets/css/critical.min.css is not current. Regenerate it with CleanCSS.\n' >&2
    exit 1
  fi

  cleancss -o /tmp/apod-refined-css-check.min.css assets/css/refined.css
  if ! cmp -s /tmp/apod-refined-css-check.min.css assets/css/refined.min.css; then
    printf 'assets/css/refined.min.css is not current. Regenerate it with CleanCSS.\n' >&2
    exit 1
  fi
fi

if rg -n 'innerHTML|outerHTML|insertAdjacentHTML|document\.write' "${js_files[@]}"; then
  printf 'Public JavaScript assets must not write HTML strings.\n' >&2
  exit 1
fi

printf 'Asset check passed.\n'

#!/usr/bin/env bash
set -euo pipefail

allowed_executable='^((deploy/libexec/apod-rate-limit[.]php)|scripts/(generate-share-images[.]php|php-lint[.]sh|check-source-only[.]sh|check-file-modes[.]sh|check-assets[.]sh|check-video-support[.]php|phpstan[.]sh))$'

bad_modes="$(
  git ls-files --stage \
    | awk -F '\t' -v allowed="$allowed_executable" '$1 ~ /^100755 / && $2 !~ allowed { print $2 }'
)"

if [[ -n "$bad_modes" ]]; then
  printf 'Unexpected executable tracked files:\n%s\n' "$bad_modes" >&2
  exit 1
fi

printf 'File-mode check passed.\n'

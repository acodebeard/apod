#!/usr/bin/env bash
set -euo pipefail

mapfile -t php_files < <(printf '%s\n' index.php && rg --files app deploy scripts -g '*.php' | sort)

for file in "${php_files[@]}"; do
  php -l "$file"
done

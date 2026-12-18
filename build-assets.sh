#!/bin/bash
# Сборка ассетов: SCSS -> CSS + min.css; JS -> min.js
# Источники: public/assets/scss/ и public/assets/js/ (исходники). Выход: public/assets/css/ и public/assets/js/*.min.*
set -e
cd "$(dirname "$0")"

mkdir -p public/assets/css public/assets/js

# SCSS -> CSS (expanded) и min.css (compressed)
if [ -d public/assets/scss ]; then
  for f in public/assets/scss/*.scss; do
    [ -e "$f" ] || continue
    name="$(basename "$f" .scss)"
    sass --no-source-map --style=expanded "$f" "public/assets/css/$name.css"
    sass --no-source-map --style=compressed "$f" "public/assets/css/$name.min.css"
    echo "scss: $name.css + $name.min.css"
  done
fi

# JS -> min.js (terser); собранные *.min.js не пересобираем
if [ -d public/assets/js ]; then
  for f in public/assets/js/*.js; do
    [ -e "$f" ] || continue
    case "$f" in
      *.min.js) continue ;;
    esac
    name="$(basename "$f" .js)"
    terser "$f" --compress --mangle -o "public/assets/js/$name.min.js"
    echo "js: $name.min.js"
  done
fi

echo "=== Сборка ассетов завершена: $(date) ==="
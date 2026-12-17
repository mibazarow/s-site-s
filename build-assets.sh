#!/bin/bash
# Сборка ассетов: SCSS -> CSS + min.css; JS -> min.js
# Источник: scss/ и js/ в корне проекта. Выход: assets/css/ и assets/js/.
set -e
cd "$(dirname "$0")"

mkdir -p public/assets/css public/assets/js

# SCSS -> CSS (expanded) и min.css (compressed)
if [ -d scss ]; then
  for f in scss/*.scss; do
    [ -e "$f" ] || continue
    name="$(basename "$f" .scss)"
    sass --no-source-map --style=expanded "$f" "public/assets/css/$name.css"
    sass --no-source-map --style=compressed "$f" "public/assets/css/$name.min.css"
    echo "scss: $name.css + $name.min.css"
  done
fi

# JS -> min.js (terser)
if [ -d js ]; then
  for f in js/*.js; do
    [ -e "$f" ] || continue
    name="$(basename "$f" .js)"
    terser "$f" --compress --mangle -o "public/assets/js/$name.min.js"
    echo "js: $name.min.js"
  done
fi

echo "=== Сборка ассетов завершена: $(date) ==="
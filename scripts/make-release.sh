#!/bin/bash
# Сборка чистого дистрибутива для покупателя: zip из текущего коммита без служебных
# файлов, секретов, стенда и демо-фото каталога. Запуск: bash scripts/make-release.sh [версия]
set -e
cd "$(dirname "$0")/.."
if [ -n "$(git status --porcelain)" ]; then
  echo "Рабочее дерево не чистое: сначала закоммитьте изменения." >&2
  exit 1
fi
VERSION="${1:-$(date +%Y%m%d)}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
mkdir -p "$TMP/site-s"
git archive HEAD | tar -x -C "$TMP/site-s"

# Служебные файлы стенда и внутренние заметки в поставку не входят.
rm -rf "$TMP/site-s/AGENTS.md" "$TMP/site-s/SPEC.md" "$TMP/site-s/crm.md" \
  "$TMP/site-s/STRUCTURE.md" "$TMP/site-s/MEDIA_FILES_STRIM" "$TMP/site-s/stream_cover.png" \
  "$TMP/site-s/scripts/deploy.sh" "$TMP/site-s/scripts/make-release.sh" "$TMP/site-s/.gitignore" \
  "$TMP/site-s/public/assets/img/catalog" "$TMP/site-s/public/assets/img/categories" \
  "$TMP/site-s/install/lock" "$TMP/site-s/public/robots.txt" "$TMP/site-s/public/sitemap.xml"

# Проверка, что внутренние адреса не попали в поставку.
if grep -RInE '85\.143\.221\.153|sites-camouf' "$TMP/site-s" >/dev/null 2>&1; then
  echo "В дистрибутив попали внутренние адреса стенда." >&2
  exit 1
fi

mkdir -p dist
OUT="$PWD/dist/site-s-${VERSION}.zip"
rm -f "$OUT"
(cd "$TMP" && zip -qr "$OUT" site-s)
echo "Готово: $OUT"

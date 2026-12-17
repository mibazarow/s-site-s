#!/bin/bash
# Деплой проекта на sites.camouf.ru через rsync.
# Исключения: .git, storage (логи/загрузки живут на сервере), config (секреты), временные файлы.
set -e
cd "$(dirname "$0")"

rsync -az --delete \
  --exclude '.git' \
  --exclude '.gitignore' \
  --exclude 'storage/logs' \
  --exclude 'storage/uploads' \
  --exclude 'config/config.php' \
  --exclude 'public/uploads' \
  --exclude 'public/install' \
  --exclude '*.tmp' \
  --exclude '*.bak' \
  --exclude '.DS_Store' \
  --exclude 'stream_cover.png' \
  -e ssh \
  ./ sites-camouf:/srv/www/s-site-s/

# Права для php-fpm (группа si-te-s, setgid на каталогах)
ssh sites-camouf 'sudo find /srv/www/s-site-s -type d -exec chmod g+s {} + 2>/dev/null || true'

echo "=== Деплой завершён: $(date) ==="
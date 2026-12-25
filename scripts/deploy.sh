#!/bin/bash
# Деплой проекта на sites.camouf.ru через rsync.
# Исключения: .git, storage (логи/загрузки живут на сервере), config (секреты), временные файлы.
set -e
cd "$(dirname "$0")/.."

rsync -az --delete \
  --exclude '.git' \
  --exclude '.gitignore' \
  --exclude 'storage/logs' \
  --exclude 'storage/uploads' \
  --exclude 'storage/backups' \
  --exclude 'storage/cache' \
  --exclude 'storage/rate_limit' \
  --exclude 'config/config.php' \
  --exclude 'install/lock' \
  --exclude 'public/install' \
  --exclude 'public/sitemap.xml' \
  --exclude 'public/robots.txt' \
  --exclude '*.tmp' \
  --exclude '*.bak' \
  --exclude '.DS_Store' \
  --exclude 'stream_cover.png' \
  -e ssh \
  ./ sites-camouf:/srv/www/s-site-s/

# Права для php-fpm: setgid + group-write на каталогах (www-data в группе si-te-s)
ssh sites-camouf 'sudo find /srv/www/s-site-s -type d -exec chmod 2775 {} + 2>/dev/null || true'

echo "=== Деплой завершён: $(date) ==="
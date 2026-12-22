#!/bin/bash
# Smoke-матрица стенда: ожидаемые коды ответов витрины и админки.
# Использование: ./scripts/smoke.sh [SSITE_SID]  (SID — для админ-страниц; без него админ ожидается 302)
set -u
B="${SMOKE_BASE:-https://sites.camouf.ru}"
SID="${1:-}"
fail=0
check() { # path expected cookie?
  local path="$1" want="$2" auth="${3:-}"
  local got
  if [ -n "$auth" ] && [ -n "$SID" ]; then
    got=$(curl -s -o /dev/null -w '%{http_code}' -H "Cookie: SSITE=$SID" "$B$path")
  else
    got=$(curl -s -o /dev/null -w '%{http_code}' "$B$path")
  fi
  if [ "$got" != "$want" ]; then
    echo "FAIL $path: ожидали $want, получили $got"
    fail=1
  else
    echo "ok   $path = $got"
  fi
}

check / 200
check /sitemap.xml 200
check /robots.txt 200
check /account 302
check /korzina/add 405
check /login/post 405
check /logout 405

if [ -n "$SID" ]; then
  check /admin 200 y
  check /admin/catalog 200 y
  check /admin/pages 200 y
  check /admin/media 200 y
  check /admin/settings 200 y
  check /admin/settings/smtp 200 y
  check /admin/settings/crm 200 y
  check /admin/modules 200 y
  check /admin/password 200 y
  check /admin/orders/view?id=1 200 y
  check /admin/properties/create 405 y
  check /admin/customers 200 y
  check /admin/analytics 200 y
  check /admin/carts 200 y
  check /admin/tasks 200 y
  check /admin/customers/view 404 y
  check /admin/customers/note 405 y
  check /admin/tasks/add 405 y
else
  check /admin 302
  check /admin/settings 302
  check /admin/settings/smtp 302
  check /admin/settings/crm 302
  check /admin/customers 302
  check /admin/analytics 302
fi

exit $fail
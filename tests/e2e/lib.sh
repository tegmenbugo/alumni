#!/bin/bash
# Ortak test yardımcıları (tests/e2e/*.sh tarafından "source" edilir)
#   BASE_URL   : test edilen uygulama (varsayılan http://127.0.0.1:8799)
#   CONTAINER  : uygulama konteynerinin adı (docker exec için)
#   WORK_DIR   : çerez dosyaları için geçici klasör
B="${BASE_URL:-http://127.0.0.1:8799}"
CONTAINER="${CONTAINER:-alumni-e2e}"
WORK_DIR="${WORK_DIR:-$(mktemp -d)}"
pass=0; fail=0

ok() {
    if [ "$2" = "$3" ]; then
        echo "PASS  $1 ($2)"; pass=$((pass+1))
    else
        echo "FAIL  $1 (got $2, want $3)"; fail=$((fail+1))
        # GitHub Actions'ta hata ayrıca annotation olarak yazılır: giriş yapmadan ve bildirim e-postasında görünür
        if [ -n "${GITHUB_ACTIONS:-}" ]; then echo "::error title=e2e ${SUITE:-}::$1 (got $(echo "$2" | head -c 200 | tr '\n' ' '), want $3)"; fi
    fi
}
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
# Bir sayfadaki ilk CSRF token'ını alır (çerez dosyası, yol)
tok() { curl -s -c "$1" -b "$1" "$B$2" | grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
# Konteyner içindeki SQLite veritabanında SQL çalıştırır (test verisi hazırlamak için)
db_exec() { docker exec "$CONTAINER" php -r '$db=new PDO("sqlite:/var/www/html/data/alumni.sqlite"); $db->exec($argv[1]);' "$1"; }

summary() {
    echo
    echo "RESULT: $pass passed, $fail failed"
    [ "$fail" -eq 0 ]
}

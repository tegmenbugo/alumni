#!/bin/bash
# Tüm uçtan uca testleri çalıştırır (yerelde ve GitHub Actions'ta aynı komut):
#   bash tests/e2e/run.sh
# 1. Docker imajını oluşturur  2. Canlıyla aynı ayarlarla (APP_ENV=production) boş veritabanıyla başlatır
# 3. Healthcheck "healthy" olana kadar bekler  4. security, ux, profile, i18n ve ops testlerini koşar  5. Konteyneri siler
set -u
cd "$(dirname "$0")/../.."

export CONTAINER="${CONTAINER:-alumni-e2e}"
export PORT="${PORT:-8799}"
export BASE_URL="http://127.0.0.1:$PORT"
export WORK_DIR="$(mktemp -d)"
IMAGE="alumni-e2e:test"

cleanup() { docker rm -f "$CONTAINER" >/dev/null 2>&1; rm -rf "$WORK_DIR"; }
trap cleanup EXIT

echo "▶ Docker imajı oluşturuluyor..."
docker build -q -t "$IMAGE" . >/dev/null || { echo "Docker build başarısız"; [ -n "${GITHUB_ACTIONS:-}" ] && echo "::error title=e2e::Docker build başarısız"; exit 1; }

docker rm -f "$CONTAINER" >/dev/null 2>&1
docker run -d --name "$CONTAINER" -p "$PORT:80" \
    -e RUN_MIGRATIONS=true -e APP_ENV=production -e APP_DEBUG=false \
    -e DB_CONNECTION=sqlite -e DB_DATABASE=/var/www/html/data/alumni.sqlite \
    -e MAILTRAP_API_TOKEN= -e MAIL_USERNAME= -e MAIL_PASSWORD= \
    -e RATE_LIMIT_REGISTER_PER_HOUR=100 -e RATE_LIMIT_RESET_PER_15MIN=100 \
    "$IMAGE" >/dev/null

# İlk açılışta veritabanı boştur; ikinci açılış deploy'u taklit eder (pre-deploy yedeği alınmalı)
for i in $(seq 1 30); do curl -s -o /dev/null "$BASE_URL/api/health" && break; sleep 1; done
docker restart "$CONTAINER" >/dev/null

echo "▶ Healthcheck bekleniyor..."
for i in $(seq 1 60); do
    [ "$(docker inspect -f '{{.State.Health.Status}}' "$CONTAINER")" = "healthy" ] && break
    sleep 2
done

status=0
for suite in security ux profile i18n ops flows messages mentors events announcements; do
    echo
    echo "═══════════ $suite ═══════════"
    SUITE="$suite" bash "tests/e2e/$suite.sh" || status=1
done

if [ $status -ne 0 ]; then
    echo; echo "── Konteyner logları (son 30 satır) ──"; docker logs --tail 30 "$CONTAINER" 2>&1
fi
exit $status

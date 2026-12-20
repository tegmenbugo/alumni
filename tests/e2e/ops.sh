#!/bin/bash
# Canlı ortam sağlamlığı testleri: healthcheck ve veritabanı yedekleri (Hafta 13 - D grubu)
source "$(dirname "$0")/lib.sh"
A=$WORK_DIR/admin; rm -f $A

echo "== 1. Healthcheck"
ok "GET /api/health -> 200" "$(code $B/api/health)" 200
# HEAD, GET ile aynı rotayı kullanır (`curl -I` ve uptime araçları 404 görmesin)
ok "HEAD /api/health -> 200" "$(code -I $B/api/health)" 200
ok "HEAD / -> 200" "$(code -I $B/)" 200
ok "HEAD unknown page -> 404" "$(code -I $B/no-such-page-xyz)" 404
ok "health reports database ok" "$(curl -s $B/api/health | grep -c '"database": *"ok"')" 1
ok "health reports storage ok" "$(curl -s $B/api/health | grep -c '"storage": *"ok"')" 1
ok "health sets no session cookie" "$(curl -s -D - -o /dev/null $B/api/health | grep -ci '^set-cookie')" 0
ok "docker HEALTHCHECK status healthy" "$(docker inspect -f '{{.State.Health.Status}}' "$CONTAINER")" healthy

echo "== 2. Backup CLI"
OUT=$(docker exec "$CONTAINER" php bin/backup-db.php daily)
ok "CLI backup succeeds" "$(echo "$OUT" | grep -c 'Yedek oluşturuldu')" 1
FILE=$(echo "$OUT" | grep -o 'alumni-[0-9]*-[0-9]*-daily\.sqlite' | head -1)
ok "backup is a valid SQLite DB with users" "$(docker exec "$CONTAINER" php -r '$db=new PDO("sqlite:/var/www/html/data/backups/".$argv[1]); echo $db->query("SELECT COUNT(*) FROM users")->fetchColumn() > 0 ? "yes" : "no";' "$FILE")" yes
ok "pre-deploy backup taken at container start" "$(docker exec "$CONTAINER" sh -c 'ls data/backups | grep -c pre-deploy')" 1
ok "CLI script blocked from web" "$(code $B/bin/backup-db.php | grep -c '^200$')" 0

echo "== 3. Backups are private"
ok "backup file not served from web" "$(curl -s $B/data/backups/$FILE | head -c 15 | grep -c 'SQLite format')" 0
ok "guest cannot download via admin route" "$(curl -s $B/admin/backups/$FILE | head -c 15 | grep -c 'SQLite format')" 0
ok "guest cannot trigger backup" "$(code -X POST $B/admin/backups)" 403

echo "== 4. Admin backup flow"
curl -s -o /dev/null -X POST $B/api/auth/register -H 'Content-Type: application/json' -d '{"name":"Yedek Admin","email":"yedek.admin@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2020,"department":"Isletme","role":"alumnus"}'
db_exec "UPDATE users SET role='admin' WHERE email='yedek.admin@example.com'"
T=$(tok $A /login)
curl -s -o /dev/null -c $A -b $A -X POST $B/login --data-urlencode "_csrf=$T" --data-urlencode email=yedek.admin@example.com --data-urlencode password=Guvenli2026!x
ok "admin sees backups tab" "$(curl -s -b $A $B/admin | grep -c 'id="backups-tab"')" 1
T=$(tok $A /admin)
ok "admin manual backup -> redirect" "$(code -b $A -c $A -X POST $B/admin/backups --data-urlencode "_csrf=$T")" 302
ok "manual backup listed" "$(curl -s -b $A $B/admin | grep -c -- '-manual.sqlite</code>')" 1
ok "admin download returns SQLite file" "$(curl -s -b $A $B/admin/backups/$FILE | head -c 15 | grep -c 'SQLite format')" 1
ok "path traversal rejected" "$(curl -s -b $A "$B/admin/backups/..%2Falumni.sqlite" | head -c 15 | grep -c 'SQLite format')" 0

ok "admin: Yönetim menu present" "$(curl -s -b $A $B/users | grep -c '<span>Yönetim</span>')" 1
ok "admin: add-user button" "$(curl -s -b $A $B/users | grep -c 'data-bs-target="#addUserModal"')" 1
ADMIN_ID=$(docker exec "$CONTAINER" php -r '$db=new PDO("sqlite:/var/www/html/data/alumni.sqlite"); echo $db->query("SELECT id FROM users WHERE email=\"yedek.admin@example.com\"")->fetchColumn();')
T=$(tok $A /users/1)
ok "admin cannot delete own account via web" "$(curl -s -b $A -X POST $B/users/$ADMIN_ID/delete --data-urlencode "_csrf=$T" | grep -c 'Kendi admin hesabınızı silemezsiniz')" 1
echo "== static asset caching"
ok "images cached for 7 days" "$(curl -s -o /dev/null -D - $B/assets/img/logos/microsoft.png | grep -ci 'cache-control: public, max-age=604800')" 1
ok "HTML pages are not cached" "$(curl -s -o /dev/null -D - $B/ | grep -ci 'cache-control: no-store')" 1

echo "== SEO files"
ok "robots.txt is plain text" "$(curl -s -o /dev/null -D - $B/robots.txt | grep -ci 'content-type: text/plain')" 1
ok "robots.txt hides private areas and points to the sitemap" "$(curl -s $B/robots.txt | grep -cE '^Disallow: /admin$|^Disallow: /account$|^Sitemap: .*/sitemap.xml$')" 3
ok "sitemap.xml is valid XML with the jobs page" "$(curl -s $B/sitemap.xml | python3 -c "import sys,xml.dom.minidom as m; d=m.parseString(sys.stdin.read()); print(any(l.firstChild.data.endswith('/jobs') for l in d.getElementsByTagName('loc')))")" True

echo "== time zone (UTC storage, Istanbul display)"
clock() { docker exec "$CONTAINER" php -r 'require "/var/www/html/src/Core/Clock.php"; echo eval("return " . $argv[1] . ";");' "$1"; }
ok "server stores times in UTC" "$(docker exec "$CONTAINER" php -r 'echo date_default_timezone_get();')" UTC
ok "UTC 17:00 is shown as 20:00 in Istanbul" "$(clock 'App\Core\Clock::format("H:i", "2026-12-17 17:00:00")')" 20:00
ok "UTC 22:30 is the next day in Istanbul" "$(clock 'App\Core\Clock::format("d.m.Y H:i", "2026-12-31 22:30:00")')" "01.01.2027 01:30"
ok "empty time stays empty" "$(clock 'App\Core\Clock::format("H:i", "")')" ""

echo "== database unreachable -> exception, not plain text"
# Veritabanı yolu bir klasör olunca bağlantı kurulamaz: hata ekrana yazılıp çıkılmamalı, istisna fırlatılmalı
# (web'de 500 sayfası, API'de JSON, sağlık kontrolünde 503). Mesajda dosya yolu bulunmamalı.
DBERR=$(docker exec -w /var/www/html -e DB_CONNECTION=sqlite -e DB_DATABASE=/var/www/html/data "$CONTAINER" php -d variables_order=EGPCS -r 'spl_autoload_register(function($c){ $f="src/".str_replace(["App\\","\\"],["","/"],$c).".php"; if(is_file($f)) require $f; }); try { App\Core\Database::connect(); echo "no-exception"; } catch (PDOException $e) { echo "thrown: ".$e->getMessage(); }' 2>/dev/null)
ok "unreachable database throws instead of printing" "$DBERR" "thrown: Veritabanına bağlanılamadı."

summary

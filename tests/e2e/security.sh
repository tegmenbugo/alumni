#!/bin/bash
# Güvenlik uçtan uca testleri (Hafta 13 güvenlik denetimi, ddd.md 8.3 / 9.7 / 9.8)
# Canlıyla aynı ayarlarla (APP_ENV=production) ve boş veritabanıyla çalışan konteynere karşı koşar.
source "$(dirname "$0")/lib.sh"
J=$WORK_DIR/jar; rm -f $J $WORK_DIR/jar2 $WORK_DIR/jar3

echo "== 1. Login page in production"
P=$(curl -s $B/login)
ok "demo cards hidden" "$(echo "$P" | grep -c 'Demo Hesaplar')" 0
ok "no demo password on page" "$(echo "$P" | grep -c 'Alumni2026')" 0
ok "csrf field present" "$(echo "$P" | grep -c 'name="_csrf"')" 1

echo "== 2. Passwordless seed account (Dr. Aydin) with public demo password"
T=$(tok $J /login)
ok "web login Alumni2026! rejected" "$(code -c $J -b $J -X POST $B/login --data-urlencode "_csrf=$T" --data-urlencode email=dr.aydin@iu.edu.tr --data-urlencode password=Alumni2026!)" 401
ok "api login Secret123 rejected" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":"dr.aydin@iu.edu.tr","password":"Secret123"}')" 401

echo "== 3. CSRF on web forms"
ok "POST /login without token -> 403" "$(code -X POST $B/login -d email=a@b.c -d password=x)" 403
ok "POST /login wrong token -> 403" "$(code -c $J -b $J -X POST $B/login -d _csrf=deadbeef -d email=a@b.c -d password=x)" 403
ok "POST /register without token -> 403" "$(code -X POST $B/register -d name=x)" 403

echo "== 4. Guest access to users API"
ok "guest list has no emails" "$(curl -s $B/api/users | grep -c '"email"')" 0
ok "guest list still works" "$(code $B/api/users)" 200
ok "guest GET /api/users/1 -> 401" "$(code $B/api/users/1)" 401
ok "guest POST /api/users -> 401" "$(code -X POST $B/api/users -H 'Content-Type: application/json' -d '{"name":"Hacker","email":"h@x.com"}')" 401
ok "guest PUT /api/users/1 -> 401" "$(code -X PUT $B/api/users/1 -H 'Content-Type: application/json' -d '{"name":"Pwned","email":"p@x.com"}')" 401
ok "guest PATCH /api/users/1 -> 401" "$(code -X PATCH $B/api/users/1 -H 'Content-Type: application/json' -d '{"email":"p@x.com"}')" 401
ok "guest DELETE /api/users/1 -> 401" "$(code -X DELETE $B/api/users/1)" 401
ok "guest GET /api/applications -> 401" "$(code $B/api/applications)" 401
ok "guest email search finds nothing" "$(curl -s "$B/api/users?q=dr.aydin%40iu" | tr -d '[:space:]')" "[]"
ok "guest /users page hides emails" "$(curl -s $B/users | grep -v placeholder | grep -c '@iu.edu.tr\|@alumni.iu.edu.tr')" 0

echo "== 5. Logged-in normal user (ownership)"
REG='{"name":"Test Mezun","email":"test.mezun@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2023,"department":"Isletme","role":"alumnus"}'
ok "api register" "$(code -X POST $B/api/auth/register -H 'Content-Type: application/json' -d "$REG")" 201
ok "api login" "$(code -c $WORK_DIR/jar2 -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":"test.mezun@example.com","password":"Guvenli2026!x"}')" 200
ME=$(curl -s -b $WORK_DIR/jar2 $B/api/auth/me | grep -o '"id": *[0-9]*' | head -1 | grep -o '[0-9]*$')
ok "member list shows emails" "$([ $(curl -s -b $WORK_DIR/jar2 $B/api/users | grep -o '"email"' | wc -l) -gt 0 ] && echo yes)" yes
ok "member DELETE other user -> 403" "$(code -b $WORK_DIR/jar2 -X DELETE $B/api/users/1)" 403
ok "member PATCH other user -> 403" "$(code -b $WORK_DIR/jar2 -X PATCH $B/api/users/1 -H 'Content-Type: application/json' -d '{"email":"p@x.com"}')" 403
ok "member PATCH own profile -> 200" "$(code -b $WORK_DIR/jar2 -X PATCH $B/api/users/$ME -H 'Content-Type: application/json' -d '{"company":"Yeni Sirket"}')" 200
ok "member POST /api/users -> 403" "$(code -b $WORK_DIR/jar2 -X POST $B/api/users -H 'Content-Type: application/json' -d '{"name":"X"}')" 403
ok "member GET /api/applications -> 403" "$(code -b $WORK_DIR/jar2 $B/api/applications)" 403

echo "== 6. Cross-origin API call"
ok "Origin evil.com -> 403" "$(code -X POST $B/api/auth/login -H 'Origin: https://evil.com' -H 'Content-Type: application/json' -d '{"email":"x","password":"y"}')" 403
ok "same Origin allowed (401 bad creds)" "$(code -X POST $B/api/auth/login -H "Origin: $B" -H 'Content-Type: application/json' -d '{"email":"x@y.z","password":"y"}')" 401

echo "== 7. Web form flow with valid token"
T=$(tok $WORK_DIR/jar3 /login)
ok "web login with token -> 302" "$(code -c $WORK_DIR/jar3 -b $WORK_DIR/jar3 -X POST $B/login --data-urlencode "_csrf=$T" --data-urlencode email=test.mezun@example.com --data-urlencode password=Guvenli2026!x)" 302
ok "dashboard reachable after login" "$(code -b $WORK_DIR/jar3 $B/dashboard)" 200

echo "== 8. Brute-force lockout (5 per email / 15 min)"
for i in 1 2 3 4 5; do curl -s -o /dev/null -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":"test.mezun@example.com","password":"Yanlis123!"}'; done
ok "6th attempt even with CORRECT password -> 429" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":"test.mezun@example.com","password":"Guvenli2026!x"}')" 429
T=$(tok $J /login)
ok "web login also locked -> 429" "$(code -c $J -b $J -X POST $B/login --data-urlencode "_csrf=$T" --data-urlencode email=TEST.mezun@example.com --data-urlencode password=Guvenli2026!x)" 429
ok "other email unaffected (401)" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":"someone@else.com","password":"x"}')" 401

echo "== 9. Headers and cookie"
H=$(curl -s -D - -o /dev/null $B/login)
ok "nosniff" "$(echo "$H" | grep -ci '^X-Content-Type-Options: nosniff')" 1
ok "frame options" "$(echo "$H" | grep -ci '^X-Frame-Options: SAMEORIGIN')" 1
ok "cookie HttpOnly+SameSite" "$(echo "$H" | grep -i '^Set-Cookie: PHPSESSID' | grep -ci 'HttpOnly.*SameSite=Lax\|SameSite=Lax.*HttpOnly')" 1
ok "no X-Powered-By" "$(echo "$H" | grep -ci '^X-Powered-By')" 0
HS=$(curl -s -D - -o /dev/null -H 'X-Forwarded-Proto: https' $B/login)
# Uygulama X-Forwarded-Proto'ya yalnızca iç ağdaki vekilden gelirse güvenir. Bazı makinelerde (VPN,
# iCloud Özel Geçiş vb.) Docker istemciyi genel bir IP ile gösterir; o durumda bu iki kontrol atlanır.
CLIENT_IP=$(docker logs --tail 3 "$CONTAINER" 2>&1 | grep -oE '^[0-9.]+ - -' | tail -1 | cut -d' ' -f1)
if [[ "$CLIENT_IP" =~ ^(10\.|127\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.) ]]; then
    ok "behind HTTPS proxy: Secure cookie" "$(echo "$HS" | grep -i '^Set-Cookie: PHPSESSID' | grep -ci 'secure')" 1
    ok "behind HTTPS proxy: HSTS" "$(echo "$HS" | grep -ci '^Strict-Transport-Security')" 1
else
    echo "SKIP  behind HTTPS proxy checks (container sees public client IP ${CLIENT_IP:-?}; proxy header correctly not trusted)"
    ok "public client IP: proxy header NOT trusted (no Secure cookie)" "$(echo "$HS" | grep -i '^Set-Cookie: PHPSESSID' | grep -ci 'secure')" 0
fi

echo "== 10. Pages still render"
for p in / /jobs /users /about /register /forgot-password /api/health /api/swagger; do ok "GET $p" "$(code $B$p)" 200; done
echo "== 11. Account whose stored password IS the public demo password (live DB situation)"
HASH=$(docker exec "$CONTAINER" php -r 'echo password_hash("Alumni2026!", PASSWORD_BCRYPT);')
db_exec "UPDATE users SET password_hash='$HASH' WHERE email='dr.aydin@iu.edu.tr'"
ok "stored demo hash still rejected (api)" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":"dr.aydin@iu.edu.tr","password":"Alumni2026!"}')" 401
ok "register with public demo password -> 422" "$(code -X POST $B/api/auth/register -H 'Content-Type: application/json' -d '{"name":"Demo Pw","email":"demo.pw@example.com","password":"Alumni2026!","password_confirm":"Alumni2026!","graduationYear":2023,"department":"Isletme","role":"alumnus"}')" 422

echo "== robustness: 404 without redirect, array parameters"
ok "unknown route -> 404 directly (no redirect)" "$(curl -s -o /dev/null -w '%{http_code}%{redirect_url}' $B/olmayan-sayfa)" 404
ok "404 page does not echo ?reason text" "$(curl -s -G $B/404 --data-urlencode 'reason=SAHTE-MESAJ-123' --data-urlencode 'from=/SAHTE-YOL-456' | grep -c 'SAHTE-')" 0
ok "array query param -> no 500 (jobs)" "$(code -g "$B/jobs?q[]=a&type[]=x")" 200
ok "array query param -> no 500 (users)" "$(code -g "$B/users?q[]=a&year[]=1")" 200
ok "array JSON field -> 422, not 500" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":["a"],"password":["b"]}')" 422
ok "invalid JSON still -> 400" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{bad')" 400

echo "== IP rate limits (register / password reset)"
# Test konteynerinde sınır 100 (testler aynı IP'den çok kayıt açar). Sınırı aşmak için bu IP'nin
# son kaydı 120 kez çoğaltılır (zaman damgası kopyalanır), sonra temizlenir.
curl -s -o /dev/null -X POST $B/api/auth/register -H 'Content-Type: application/json' -d '{"name":"Limit Kontrol","email":"limit.kontrol@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2020,"department":"Iktisat","role":"student"}'
curl -s -o /dev/null -X POST $B/api/auth/forgot-password -H 'Content-Type: application/json' -d '{"email":"nobody@example.com"}'
for act in register reset; do
  db_exec "WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i+1 FROM n WHERE i<120) INSERT INTO rate_limits (action, ip_address, created_at) SELECT r.action, r.ip_address, r.created_at FROM n, (SELECT action, ip_address, created_at FROM rate_limits WHERE action='$act' ORDER BY id DESC LIMIT 1) r"
done
ok "register over the IP limit -> 429" "$(code -X POST $B/api/auth/register -H 'Content-Type: application/json' -d '{"name":"Limit Asim","email":"limit.asim@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2020,"department":"Iktisat","role":"student"}')" 429
ok "password reset over the IP limit -> 429" "$(code -X POST $B/api/auth/forgot-password -H 'Content-Type: application/json' -d '{"email":"nobody@example.com"}')" 429
ok "login is not affected by these limits" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d '{"email":"limit.kontrol@example.com","password":"Guvenli2026!x"}')" 200
db_exec "DELETE FROM rate_limits"

summary

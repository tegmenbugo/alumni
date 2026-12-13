#!/bin/bash
# Türkçe / İngilizce arayüz (dış geri bildirim 7). Türkçe varsayılandır ve hiçbir koşulda bozulmamalıdır.
source "$(dirname "$0")/lib.sh"
E=$WORK_DIR/en; rm -f $E
J='Content-Type: application/json'

echo "== 1. Default is Turkish"
H=$(curl -s $B/)
ok "html lang=tr by default" "$(echo "$H" | grep -c '<html lang="tr">')" 1
ok "Turkish hero text" "$(echo "$H" | grep -c 'Tek Bir Çatıda Buluşuyor')" 1
ok "TR is the active language (mobile + desktop switch)" "$(echo "$H" | grep -c 'class="active" hreflang="tr"')" 2
ok "Accept-Language: en does not switch (Turkish stays default)" "$(curl -s -H 'Accept-Language: en-US' $B/ | grep -c '<html lang="tr">')" 1
ok "flag switch visible in mobile top bar (outside the menu)" "$(echo "$H" | grep -c 'class="lang-switch d-lg-none')" 1
ok "invalid ?lang=xx ignored (200, Turkish)" "$(curl -s "$B/?lang=xx" | grep -c '<html lang="tr">')" 1

echo "== 2. Switching to English"
R=$(curl -s -D - -o /dev/null -c $E "$B/jobs?type=Staj&lang=en")
ok "?lang=en redirects (302)" "$(echo "$R" | head -1 | grep -o '302')" 302
ok "redirect keeps other params, drops lang" "$(echo "$R" | grep -i '^location:' | tr -d '\r' | sed 's/^[Ll]ocation: //')" "/jobs?type=Staj"
ok "lang cookie set (HttpOnly, 1 year)" "$(echo "$R" | grep -i '^set-cookie: lang=en' | grep -ci 'httponly')" 1
EN=$(curl -s -b $E $B/)
ok "html lang=en" "$(echo "$EN" | grep -c '<html lang="en">')" 1
ok "English hero text" "$(echo "$EN" | grep -c 'Together Under One Roof')" 1
ok "English navbar" "$(echo "$EN" | grep -c '<span>Alumni Directory</span>\|<span>Careers &amp; Jobs</span>')" 1
ok "EN is the active language (mobile + desktop switch)" "$(echo "$EN" | grep -c 'class="active" hreflang="en"')" 2
ok "og:locale en_US" "$(echo "$EN" | grep -c 'og:locale" content="en_US"')" 1
ok "English jobs page + chips (icon + text)" "$(curl -s -b $E "$B/jobs" | grep -c 'bi-mortarboard" aria-hidden="true"></i> Internship')" 1
ok "English enum display (Full-time)" "$(curl -s -b $E "$B/jobs?type=Tam%20Zaman%C4%B1" | grep -q 'Full-time' && echo yes)" yes
ok "Turkish filter value still works in English" "$(curl -s -b $E "$B/jobs?type=Staj" | grep -c 'class="quick-chip active"')" 1
ok "English directory filters" "$(curl -s -b $E $B/users | grep -c 'All Departments')" 1
ok "English login page" "$(curl -s -b $E $B/login | grep -c 'Forgot password?')" 1
ok "English 404 page" "$(curl -s -b $E $B/jobs/99999 | grep -q 'could not be found' && echo yes)" yes

ok "place names translated in English (Berlin, Germany)" "$(curl -s -b $E $B/jobs | grep -q 'Berlin, Germany' && echo yes)" yes
ok "place names unchanged in Turkish (Berlin, Almanya)" "$(curl -s $B/jobs | grep -q 'Berlin, Almanya' && echo yes)" yes
# Hafta 14: Türkçe karakterli il adları İngilizcede karaktersiz yazılır (Eskişehir -> Eskisehir)
curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d '{"name":"Sehir Ceviri Deneme","email":"sehir.ceviri@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2021,"department":"Iktisat","role":"alumnus"}'
CT=$WORK_DIR/city; rm -f $CT
curl -s -o /dev/null -c $CT -X POST $B/api/auth/login -H "$J" -d '{"email":"sehir.ceviri@example.com","password":"Guvenli2026!x"}'
CID=$(curl -s -b $CT $B/api/auth/me | python3 -c "import json,sys; d=json.load(sys.stdin); print((d.get('user') or d.get('data') or d)['id'])")
curl -s -o /dev/null -b $CT -X PATCH $B/api/users/$CID -H "$J" -d '{"city":"Eskişehir"}'
ok "Turkish city shown as-is in Turkish (Eskişehir)" "$(curl -s -b $CT "$B/users?q=Sehir+Ceviri" | grep -c 'geo-alt" aria-hidden="true"></i> Eskişehir')" 1
curl -s -o /dev/null -b $CT -c $CT "$B/users?lang=en"
ok "Turkish city without Turkish letters in English (Eskisehir)" "$(curl -s -b $CT "$B/users?q=Sehir+Ceviri" | grep -c 'geo-alt" aria-hidden="true"></i> Eskisehir')" 1

ok "demo job English title (EN)" "$(curl -s -b $E $B/jobs | grep -q 'Business Intelligence (BI) Intern' && echo yes)" yes
ok "demo job Turkish title (TR)" "$(curl -s $B/jobs | grep -q 'İş Zekası (BI) Stajyeri' && echo yes)" yes
ok "demo job English description on detail" "$(curl -s -b $E $B/jobs/3 | grep -q 'summer internship in our financial reporting team' && echo yes)" yes

echo "== 3. English messages (validation, errors)"
T=$(tok $E /login)
ok "English login error" "$(curl -s -b $E -c $E -X POST $B/login --data-urlencode "_csrf=$T" -d email=nobody@example.com -d password=wrong | grep -c 'Invalid e-mail address or password')" 1
ok "English CSRF error page" "$(curl -s -b $E -X POST $B/login -d email=a -d password=b | grep -c 'Security verification (CSRF) failed')" 1
T=$(tok $E /register)
ok "English register validation" "$(curl -s -b $E -c $E -X POST $B/register --data-urlencode "_csrf=$T" -d name=X -d email=bad | grep -q 'Please enter a valid e-mail address' && echo yes)" yes
ok "English validation via API when cookie set" "$(curl -s -b $E -X POST $B/api/auth/register -H "$J" -d '{"name":"E","email":"x","password":"a"}' | grep -c 'Department is required')" 1
ok "API without cookie stays Turkish" "$(curl -s -X POST $B/api/auth/register -H "$J" -d '{"name":"E","email":"x","password":"a"}' | grep -c 'Bölüm bilgisi zorunludur')" 1

echo "== 4. Back to Turkish"
curl -s -o /dev/null -b $E -c $E "$B/?lang=tr"
ok "?lang=tr restores Turkish" "$(curl -s -b $E $B/ | grep -c '<html lang="tr">')" 1
ok "Turkish text back" "$(curl -s -b $E $B/users | grep -c 'Mezun Rehberi\|Tüm Bölümler')" 2
ok "POST with ?lang is not redirected" "$(code -X POST "$B/api/auth/login?lang=en" -H "$J" -d '{"email":"x@y.z","password":"bad"}')" 401

summary

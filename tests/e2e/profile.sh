#!/bin/bash
# Mezun profilleri ve rehber filtreleri (dış geri bildirim C grubu, ddd.md 4.2 / 9.9)
source "$(dirname "$0")/lib.sh"
P=$WORK_DIR/p1; rm -f $P
J='Content-Type: application/json'

echo "== 1. Directory filters (guest)"
ok "API role=faculty returns only faculty" "$(curl -s "$B/api/users?role=faculty" | python3 -c 'import json,sys; d=json.load(sys.stdin); print(len(d)>0 and all(u["role"]=="faculty" for u in d))')" True
ok "API year=2024 returns only 2024" "$(curl -s "$B/api/users?year=2024" | python3 -c 'import json,sys; d=json.load(sys.stdin); print(len(d)>0 and all(u["graduationYear"]==2024 for u in d))')" True
ok "API sort=name_asc is alphabetical" "$(curl -s "$B/api/users?sort=name_asc" | python3 -c 'import json,sys; n=[u["name"].casefold() for u in json.load(sys.stdin)]; print(n==sorted(n))')" True
ok "guest API list hides profile links" "$(curl -s $B/api/users | grep -c 'linkedin_url\|github_url')" 0
W=$(curl -s "$B/users?role=faculty")
ok "web role filter shows Dr. Aydın" "$(echo "$W" | grep -c 'Dr. Ahmet Aydın')" 1
ok "web role filter hides alumni" "$(echo "$W" | grep -c 'Elif Kaya')" 0
ok "web shows active filter count" "$(echo "$W" | grep -c '1 filtre aktif')" 1
ok "web year options rendered" "$(curl -s $B/users | grep -c '2024 Mezunları')" 1

echo "== 2. Profile API (owner)"
curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d '{"name":"Profil Test","email":"profil.test@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2022,"department":"Iktisat","role":"alumnus"}'
curl -s -o /dev/null -c $P -X POST $B/api/auth/login -H "$J" -d '{"email":"profil.test@example.com","password":"Guvenli2026!x"}'
ME=$(curl -s -b $P $B/api/auth/me | grep -o '"id": *[0-9]*' | head -1 | grep -o '[0-9]*$')
R=$(curl -s -b $P -X PATCH $B/api/users/$ME -H "$J" -d '{"bio":"Veri analistiyim.","city":"İzmir","linkedin_url":"linkedin.com/in/profil-test","github_url":"https://github.com/profiltest"}')
ok "PATCH profile -> linkedin normalized to https" "$(echo "$R" | grep -c 'https:\\\?/\\\?/linkedin.com\\\?/in\\\?/profil-test')" 1
ok "GET /api/users/{me} includes profile.city" "$(curl -s -b $P $B/api/users/$ME | grep -c '"city": *"İzmir"')" 1
ok "github on another host -> 422" "$(code -b $P -X PATCH $B/api/users/$ME -H "$J" -d '{"github_url":"https://evil.example.com/x"}')" 422
ok "linkedin lookalike host -> 422" "$(code -b $P -X PATCH $B/api/users/$ME -H "$J" -d '{"linkedin_url":"https://linkedin.com.evil.io/in/x"}')" 422
BIO=$(python3 -c 'print("a"*501)')
ok "bio over 500 chars -> 422" "$(code -b $P -X PATCH $B/api/users/$ME -H "$J" -d "{\"bio\":\"$BIO\"}")" 422
ok "email of another account -> 422 (was 500)" "$(code -b $P -X PATCH $B/api/users/$ME -H "$J" -d '{"email":"elif.kaya@alumni.iu.edu.tr"}')" 422
ok "invalid email -> 422" "$(code -b $P -X PATCH $B/api/users/$ME -H "$J" -d '{"email":"not-an-email"}')" 422

echo "== 3. Profile web (owner)"
E=$(curl -s -b $P -c $P $B/users/$ME/edit)
ok "edit form has LinkedIn field" "$(echo "$E" | grep -c 'name="linkedin_url"')" 1
ok "edit form has no delete for non-admin" "$(echo "$E" | grep -c '/delete"')" 0
T=$(echo "$E" | grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
POSTDATA=(--data-urlencode "_csrf=$T" --data-urlencode "name=Profil Test" --data-urlencode "email=profil.test@example.com" -d graduationYear=2022 --data-urlencode "department=Iktisat" --data-urlencode "company=Atlas Data" --data-urlencode "city=Ankara")
ok "web update bad github -> 422" "$(code -b $P -c $P -X POST $B/users/$ME/update "${POSTDATA[@]}" --data-urlencode "github_url=https://gitlab.com/x" --data-urlencode "bio=Merhaba")" 422
ok "web update valid -> 302" "$(code -b $P -c $P -X POST $B/users/$ME/update "${POSTDATA[@]}" --data-urlencode "github_url=github.com/profiltest" --data-urlencode "linkedin_url=https://www.linkedin.com/in/profil-test" --data-urlencode "bio=Mentorluk yapabilirim.")" 302
S=$(curl -s -b $P -c $P $B/users/$ME)
ok "profile page: success flash" "$(echo "$S" | grep -c 'Profil bilgileri güncellendi')" 1
ok "profile page: bio shown" "$(echo "$S" | grep -c 'Mentorluk yapabilirim.')" 1
ok "profile page: LinkedIn button" "$(echo "$S" | grep -c 'class="social-btn" href="https://www.linkedin.com/in/profil-test"')" 1
ok "profile page: city shown" "$(echo "$S" | grep -c 'bi-geo-alt.*Ankara\|Ankara</span>')" 1
ok "navbar name updated in session" "$(echo "$S" | grep -c 'nav-user-name"[^>]*>Profil<')" 1
ok "flash shown once" "$(curl -s -b $P $B/users/$ME | grep -c 'Profil bilgileri güncellendi')" 0

echo "== 4. Other users' pages (no foreign edit/delete controls)"
O=$(curl -s -b $P $B/users/1)
ok "other profile: no edit button" "$(echo "$O" | grep -c 'href="/users/1/edit"')" 0
ok "other profile: no delete form" "$(echo "$O" | grep -c 'action="/users/1/delete"')" 0
ok "other profile: seeded LinkedIn visible" "$(echo "$O" | grep -c 'class="social-btn"')" 2
L=$(curl -s -b $P $B/users)
ok "list: edit pencil only for own row" "$(echo "$L" | grep -c '/edit" class="btn btn-outline-secondary"')" 1
ok "list: member sees social icons (3 seeded + own)" "$(echo "$L" | grep -c 'bi-linkedin')" 4
ok "edit someone else's profile -> 403" "$(code -b $P $B/users/1/edit)" 403
ok "missing profile -> 404 page" "$(code -b $P $B/users/99999)" 404

summary

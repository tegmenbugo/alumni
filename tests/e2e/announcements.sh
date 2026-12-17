#!/bin/bash
# Duyurular (Hafta 14): liste, Topluluk menüsü, yetki, yayınlama/doğrulama, sabitleme, arama ve kategori,
# düzenleme/silme, XSS, bağlantı güvenliği, ana sayfa, İngilizce arayüz
source "$(dirname "$0")/lib.sh"
D=$WORK_DIR; J='Content-Type: application/json'
reg() { curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d "{\"name\":\"$1\",\"email\":\"$2\",\"password\":\"Guvenli2026!x\",\"password_confirm\":\"Guvenli2026!x\",\"graduationYear\":$([ "$3" = student ] && echo 2028 || echo 2020),\"department\":\"Iktisat\",\"role\":\"$3\"}"; }
login() { rm -f "$1"; curl -s -o /dev/null -c "$1" -X POST $B/api/auth/login -H "$J" -d "{\"email\":\"$2\",\"password\":\"Guvenli2026!x\"}"; }
# publish <çerez> [form alanları...] → "HTTP kodu yönlendirme"
publish() {
    local c=$1; shift
    local T; T=$(tok $c /announcements/new)
    curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $c -c $c -X POST $B/announcements --data-urlencode "_csrf=$T" "$@"
}
VALID=(--data-urlencode 'title=Test Duyurusu' --data-urlencode 'body=Bu duyuru test için yayınlandı.' --data-urlencode 'category=career')
post() { local T; T=$(tok $1 /account); code -b $1 -c $1 -X POST "$B$2" --data-urlencode "_csrf=$T" "${@:3}"; }

reg "Duyuru Ogrenci" an.student@example.com student
reg "Duyuru Mezun" an.alumnus@example.com alumnus
reg "Duyuru Hoca" an.faculty@example.com alumnus
reg "Diger Duyuru Hoca" an.faculty2@example.com alumnus
reg "Duyuru Admin" an.admin@example.com alumnus
db_exec "UPDATE users SET role='faculty' WHERE email IN ('an.faculty@example.com','an.faculty2@example.com')"
db_exec "UPDATE users SET role='admin' WHERE email='an.admin@example.com'"
S=$D/as; A=$D/aa; F=$D/af; F2=$D/af2; AD=$D/aad
login $S an.student@example.com; login $A an.alumnus@example.com; login $F an.faculty@example.com
login $F2 an.faculty2@example.com; login $AD an.admin@example.com

echo "== public list and navigation"
ok "GET /announcements -> 200" "$(code $B/announcements)" 200
ok "navbar has a Topluluk dropdown" "$(curl -s $B/about | grep -c 'dropdown-toggle[^"]*" href="/events" role="button"')" 1
ok "Topluluk menu links to events" "$(curl -s $B/about | grep -c 'class="dropdown-item" href="/events"')" 1
ok "Topluluk menu links to announcements" "$(curl -s $B/about | grep -c 'class="dropdown-item" href="/announcements"')" 1
ok "Topluluk is active on the announcements page" "$(curl -s $B/announcements | grep -c 'dropdown-item active" href="/announcements" aria-current="page"')" 1
ok "footer links to announcements" "$(curl -s $B/about | grep -c '<li><a href="/announcements">')" 1
ok "sitemap lists the announcements page" "$(curl -s $B/sitemap.xml | grep -c '/announcements</loc>')" 1
ok "unknown announcement -> 404" "$(code $B/announcements/999999)" 404
ok "non-numeric id -> 404" "$(code $B/announcements/abc)" 404

echo "== who can publish"
ok "guest opening the form goes to login" "$(curl -s -o /dev/null -w '%{redirect_url}' $B/announcements/new)" "$B/login?from=%2Fannouncements%2Fnew"
ok "student cannot open the form (403)" "$(code -b $S $B/announcements/new)" 403
ok "alumnus cannot open the form (403)" "$(code -b $A $B/announcements/new)" 403
ok "faculty opens the form" "$(code -b $F $B/announcements/new)" 200
ok "admin opens the form" "$(code -b $AD $B/announcements/new)" 200
ok "faculty sees 'Publish' on the list" "$(curl -s -b $F $B/announcements | grep -c 'href="/announcements/new"')" 1
ok "alumnus does not see 'Publish'" "$(curl -s -b $A $B/announcements | grep -c 'href="/announcements/new"')" 0
ok "alumnus POST /announcements -> 403" "$(T=$(tok $A /account); code -b $A -X POST $B/announcements --data-urlencode "_csrf=$T" "${VALID[@]}")" 403

echo "== validation"
ok "missing CSRF token -> 403" "$(code -b $F -X POST $B/announcements "${VALID[@]}")" 403
ok "short title -> 422" "$(publish $F "${VALID[@]}" --data-urlencode 'title=Ab' | cut -d' ' -f1)" 422
ok "short text -> 422" "$(publish $F "${VALID[@]}" --data-urlencode 'body=kısa' | cut -d' ' -f1)" 422
ok "unknown category -> 422" "$(publish $F "${VALID[@]}" --data-urlencode 'category=spor' | cut -d' ' -f1)" 422
ok "javascript: link -> 422" "$(publish $F "${VALID[@]}" --data-urlencode 'link_url=javascript:alert(1)' | cut -d' ' -f1)" 422
ok "error page keeps the typed text" "$(T=$(tok $F /announcements/new); curl -s -b $F -X POST $B/announcements --data-urlencode "_csrf=$T" "${VALID[@]}" --data-urlencode 'title=Ab' | grep -c 'Bu duyuru test için yayınlandı.')" 1

echo "== publishing"
R=$(publish $F "${VALID[@]}" --data-urlencode 'link_url=https://www.example.com/detay')
ok "valid announcement -> 302 to its page" "$(echo "$R" | grep -c '^302 .*/announcements/[0-9]*$')" 1
A1=$(echo "$R" | grep -o '[0-9]*$')
ok "author sees a success message" "$(curl -s -b $F $B/announcements/$A1 | grep -c 'Duyuru yayınlandı')" 1
ok "new announcement is on the list" "$(curl -s $B/announcements | grep -c "href=\"/announcements/$A1\"")" 1
ok "details link opens safely in a new tab" "$(curl -s $B/announcements/$A1 | grep -c 'href="https://www.example.com/detay" target="_blank" rel="noopener noreferrer nofollow"')" 1
ok "author name is shown" "$(curl -s $B/announcements/$A1 | grep -c 'Duyuru Hoca</a>')" 1
R=$(publish $AD --data-urlencode 'title=<script>alert(1)</script> Duyuru' --data-urlencode 'body=Satır bir.
<b>Satır iki</b>' --data-urlencode 'category=general')
A2=$(echo "$R" | grep -o '[0-9]*$')
P=$(curl -s $B/announcements/$A2)
ok "no raw script tag in the title" "$(echo "$P" | grep -c '<script>alert(1)')" 0
# <title>, h1 ve gezinme yolu (JSON-LD'de < işareti \u003C olarak kaçışlıdır)
ok "escaped title is shown" "$(echo "$P" | grep -c '&lt;script&gt;alert(1)&lt;/script&gt; Duyuru')" 3
# Metin gövdede ve sayfanın meta açıklamasında geçer, ikisinde de kaçışlı
ok "html in the text is escaped" "$(echo "$P" | grep -c '&lt;b&gt;Satır iki&lt;/b&gt;')" 2
ok "no raw html from the text" "$(echo "$P" | grep -c '<b>Satır iki</b>')" 0

echo "== pinning, category and search"
ok "pinned announcement is published" "$(publish $F --data-urlencode 'title=Sabit Duyuru' --data-urlencode 'body=Bu duyuru en üstte durmalı.' --data-urlencode 'category=academic' --data-urlencode 'is_pinned=1' | cut -d' ' -f1)" 302
ok "pinned announcement is first on the list" "$(curl -s $B/announcements | grep -o 'href="/announcements/[0-9]*">[^<]*' | head -1 | grep -c 'Sabit Duyuru')" 1
ok "pinned row is highlighted" "$(curl -s $B/announcements | grep -c 'class="ann-row is-pinned"')" "$(curl -s $B/announcements | grep -c 'tag-gold"><i class="bi bi-pin-angle-fill')"
ok "author pins the first announcement" "$(post $F /announcements/$A1/pin >/dev/null; curl -s $B/announcements/$A1 | grep -c 'Sabitlendi')" 1
ok "pinned once more -> unpinned" "$(post $F /announcements/$A1/pin >/dev/null; curl -s $B/announcements/$A1 | grep -c 'Sabitlendi')" 0
ok "category filter shows career" "$(curl -s "$B/announcements?category=career" | grep -c "href=\"/announcements/$A1\"")" 1
ok "category filter hides other categories" "$(curl -s "$B/announcements?category=career" | grep -c "href=\"/announcements/$A2\"")" 0
ok "unknown category shows everything" "$(curl -s "$B/announcements?category=spor" | grep -c "href=\"/announcements/$A2\"")" 1
ok "search finds by text" "$(curl -s "$B/announcements?q=yay%C4%B1nland%C4%B1" | grep -c "href=\"/announcements/$A1\"")" 1
ok "search with no match shows the empty state" "$(curl -s "$B/announcements?q=zzzyokboyle" | grep -c 'Bu filtreye uyan duyuru yok')" 1

echo "== managing"
ok "another faculty member cannot edit (403)" "$(code -b $F2 $B/announcements/$A1/edit)" 403
ok "student cannot delete (403)" "$(post $S /announcements/$A1/delete)" 403
ok "student cannot pin (403)" "$(post $S /announcements/$A1/pin)" 403
ok "admin can edit any announcement" "$(code -b $AD $B/announcements/$A1/edit)" 200
ok "edit form shows the current title" "$(curl -s -b $F $B/announcements/$A1/edit | grep -c 'value="Test Duyurusu"')" 1
ok "author updates the title" "$(T=$(tok $F /announcements/$A1/edit); code -b $F -X POST $B/announcements/$A1/edit --data-urlencode "_csrf=$T" "${VALID[@]}" --data-urlencode 'title=Güncellenmiş Duyuru')" 302
ok "new title is shown" "$(curl -s $B/announcements/$A1 | grep -c 'Güncellenmiş Duyuru')" 4
ok "author deletes the announcement" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $F -X POST $B/announcements/$A1/delete --data-urlencode "_csrf=$(tok $F /announcements/new)")" "$B/announcements"
ok "deleted announcement -> 404" "$(code $B/announcements/$A1)" 404

echo "== home page and English"
ok "home page shows announcements" "$(curl -s $B/ | grep -c 'id="annBandTitle"')" 1
ok "home page shows at most 3 announcements" "$(curl -s $B/ | grep -c 'class="ann-row')" 3
EN=$D/aen; curl -s -o /dev/null -c $EN "$B/announcements?lang=en"
ok "English heading" "$(curl -s -b $EN $B/announcements | grep -c '<h1 class="h2 fw-bold mb-1">Announcements</h1>')" 1
ok "English menu says Community" "$(curl -s -b $EN $B/announcements | grep -c '<span>Community</span>')" 1

summary

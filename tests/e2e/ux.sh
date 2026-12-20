#!/bin/bash
# Kullanıcı deneyimi ve iş kuralı testleri (dış geri bildirim A grubu, ddd.md 9.3)
source "$(dirname "$0")/lib.sh"
D=$WORK_DIR; rm -f $D/u1 $D/u2
J='Content-Type: application/json'
curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d '{"name":"Ogrenci Test","email":"ogr.test@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2028,"department":"Iktisat","role":"student"}'
curl -s -o /dev/null -c $D/u1 -X POST $B/api/auth/login -H "$J" -d '{"email":"ogr.test@example.com","password":"Guvenli2026!x"}'
echo "== apply / duplicate / resubmit"
ok "apply with bad CV url -> 422" "$(code -b $D/u1 -X POST $B/api/jobs/2/applications -H "$J" -d '{"cover_letter":"x","resume_url":"javascript:alert(1)"}')" 422
R=$(curl -s -b $D/u1 -X POST $B/api/jobs/2/applications -H "$J" -d '{"cover_letter":"Merhaba, ilgileniyorum","resume_url":"https://example.com/cv.pdf","portfolio_url":"https://github.com/x"}')
ok "first apply -> stores resume_url" "$(echo "$R" | grep -c 'example.com\\\?/cv.pdf')" 1
ok "duplicate apply -> 409 (was 500)" "$(code -b $D/u1 -X POST $B/api/jobs/2/applications -H "$J" -d '{"cover_letter":"tekrar"}')" 409
APPID=$(echo "$R" | grep -o '"id": *[0-9]*' | head -1 | grep -o '[0-9]*$')
echo "== job detail privacy"
ok "guest page hides applicant email" "$(curl -s $B/jobs/2 | grep -c 'ogr.test@example.com')" 0
ok "guest page hides cover letter" "$(curl -s $B/jobs/2 | grep -c 'ilgileniyorum')" 0
P=$(curl -s -b $D/u1 $B/jobs/2)
ok "applicant sees 'Bu ilana başvurdunuz'" "$(echo "$P" | grep -c 'Bu ilana başvurdunuz')" 1
ok "applicant sees no apply form" "$(echo "$P" | grep -c 'action="/jobs/2/apply"')" 0
ok "applicant does not see other applicants list" "$(echo "$P" | grep -c 'applications-card"')" 0
echo "== web duplicate apply -> redirect with info (no 500)"
T=$(tok $D/u1 /my-applications)
H=$(curl -s -D - -o /dev/null -b $D/u1 -c $D/u1 -X POST $B/jobs/2/apply --data-urlencode "_csrf=$T" -d cover_letter=tekrar)
ok "web duplicate -> 302" "$(echo "$H" | head -1 | grep -o '30[0-9]')" 302
ok "flash shown after redirect" "$(curl -s -b $D/u1 -c $D/u1 $B/jobs/2 | grep -c 'zaten başvurdunuz')" 1
ok "flash shown only once" "$(curl -s -b $D/u1 $B/jobs/2 | grep -c 'zaten başvurdunuz')" 0
echo "== withdraw then resubmit"
T=$(curl -s -b $D/u1 $B/my-applications | grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
curl -s -o /dev/null -b $D/u1 -X POST $B/my-applications/$APPID/withdraw --data-urlencode "_csrf=$T"
ok "after withdraw: form offered again" "$(curl -s -b $D/u1 $B/jobs/2 | grep -c 'yeniden gönderebilirsiniz')" 1
ok "resubmit after withdraw -> 201" "$(code -b $D/u1 -X POST $B/api/jobs/2/applications -H "$J" -d '{"cover_letter":"yeniden"}')" 201
echo "== drafts hidden"
db_exec "UPDATE job_postings SET status='draft' WHERE id=5"
ok "guest /jobs?status=draft shows no draft" "$(curl -s "$B/jobs?status=draft" | grep -c 'href="/jobs/5"')" 0
ok "guest API list excludes draft" "$(curl -s "$B/api/jobs?status=draft" | grep -c '"status": *"draft"')" 0
ok "guest draft detail -> 404" "$(code $B/jobs/5)" 404
ok "guest API draft detail -> 404" "$(code $B/api/jobs/5)" 404
ok "missing job -> 404 page" "$(code $B/jobs/99999)" 404
echo "== home"
ok "guest hero has Kayıt Ol" "$(curl -s $B/ | grep -c 'Hemen Kayıt Ol')" 1
HM=$(curl -s -b $D/u1 $B/)
ok "member hero has Panelime Git" "$(echo "$HM" | grep -c 'Panelime Git')" 1
ok "member hero no Kayıt Ol" "$(echo "$HM" | grep -c 'Hemen Kayıt Ol')" 0
ok "student has no 'Yeni İlan Yayınla'" "$(echo "$HM" | grep -c 'Yeni İlan Yayınla')" 0
ok "latest jobs showcase (3 cards)" "$(curl -s $B/ | grep -c 'class="latest-job-card"')" 3
ok "draft not in showcase" "$(curl -s $B/ | grep -c 'href="/jobs/5" class="latest-job-card"')" 0
echo "== chips + footer"
ok "chips rendered" "$(curl -s $B/jobs | grep -c 'class="quick-chip')" 7
ok "Staj chip active when filtered" "$(curl -s "$B/jobs?type=Staj" | grep -c 'quick-chip active')" 1
for p in / /jobs /users /about /login /register /forgot-password /jobs/2; do ok "shared footer on $p" "$(curl -s $B$p | grep -c 'class="site-footer"')" 1; done
echo "== navbar (dropdowns, role-aware, icons)"
G=$(curl -s $B/users)
ok "guest: 4 main links" "$(echo "$G" | grep -c 'class="nav-link[^"]*" href="/\(users\|jobs\|about\)\?"')" 4
ok "guest: no Yönetim menu" "$(echo "$G" | grep -c '<span>Yönetim</span>')" 0
ok "guest: no add-user button" "$(echo "$G" | grep -c 'Yeni Mezun Kaydı$')" 0
ok "bootstrap icons loaded" "$(echo "$G" | grep -c 'bootstrap-icons')" 1
SN=$(curl -s -b $D/u1 $B/users)
ok "student: user menu present" "$(echo "$SN" | grep -c 'class="btn nav-user-toggle')" 1
ok "student: Başvurularım in user menu" "$(echo "$SN" | grep -c 'href="/my-applications"')" 1
ok "student: no İlan Yayınla" "$(echo "$SN" | grep -c 'fw-semibold nav-cta"')" 0
ok "student: no Yönetim menu" "$(echo "$SN" | grep -c '<span>Yönetim</span>')" 0
ok "student: no add-user button" "$(echo "$SN" | grep -c 'data-bs-target="#addUserModal"')" 0
echo "== Icons instead of emojis"
ok "no emoji in jobs page markup" "$(curl -s $B/jobs | python3 -c 'import re,sys; s=re.sub(r"<script.*?</script>|<style.*?</style>","",sys.stdin.read(),flags=re.S); print(len(re.findall("[\U0001F300-\U0001FAFF]",s)))')" 0
ok "no emoji in home page markup" "$(curl -s $B/ | python3 -c 'import re,sys; s=re.sub(r"<script.*?</script>|<style.*?</style>","",sys.stdin.read(),flags=re.S); print(len(re.findall("[\U0001F300-\U0001FAFF]",s)))')" 0
ok "loading state uses spinner" "$(curl -s $B/ | grep -c 'spinner-border spinner-border-sm')" 1

echo "== Company logos (data-bound, initials fallback)"
ok "logo file served" "$(code $B/assets/img/logos/trendyol.png)" 200
ok "Fiskobirlik logo file served" "$(code $B/assets/img/logos/fiskobirlik.png)" 200
ok "BMO logo file served" "$(code $B/assets/img/logos/bmo.png)" 200
ok "Chobani logo file served" "$(code $B/assets/img/logos/chobani.png)" 200
# Hafta 14: etiketler sitenin lacivert-altın etiket sistemini kullanır (Bootstrap pastel rozetleri yok)
PASTEL='badge [^"]*bg-(success|info|warning|danger|primary)-subtle'
ok "jobs page has no pastel Bootstrap badges" "$(curl -s $B/jobs | grep -cE "$PASTEL")" 0
ok "directory has no pastel Bootstrap badges" "$(curl -s $B/users | grep -cE "$PASTEL")" 0
ok "directory does not repeat 'Active' on every row" "$(curl -s $B/users | grep -c '>Aktif<')" 0
ok "role tags use the site tag style" "$(curl -s $B/users | grep -cE 'class="badge tag tag-(navy|outline|gold|ink) me-1"' | awk '{print ($1>0)?"yes":"no"}')" yes
ok "directory shows a real company logo" "$(curl -s -b $D/u1 $B/users | grep -q 'class="company-inline-logo"' && echo yes)" yes
ok "fictional demo company keeps initials" "$(curl -s $B/jobs | grep -q 'class="company-logo" style=' && echo yes)" yes
JOBS_HTML=$(curl -s $B/jobs)
ok "demo jobs show Microsoft, Is Bankasi, Tumosan logos" "$(echo "$JOBS_HTML" | grep -o 'logos/\(microsoft\|is-bankasi\|tumosan\)\.png' | sort -u | wc -l | tr -d ' ')" 3
ok "real-company demo jobs carry the (Demo) suffix" "$(echo "$JOBS_HTML" | grep -c 'Microsoft (Demo)\|Türkiye İş Bankası (Demo)\|Tümosan (Demo)' | awk '{print ($1>=3)?"yes":"no"}')" yes
ok "demo job salaries (single monthly value)" "$(echo "$JOBS_HTML" | grep -c '€5.200\|₺110.000\|₺53.450' | awk '{print ($1>=3)?"yes":"no"}')" yes
ok "single salary is not shown as a range on detail" "$(curl -s $B/jobs/6 | grep -c '€5.200 *–')" 0
ok "min-w-0 defined on every page (home showcase titles stay inside cards)" "$(curl -s $B/ | grep -c '\.min-w-0 { min-width: 0; }')" 1
# Kullanıcıya görünen metinde geliştirici notu kalmasın (HTML yorumları hariç): arkadaş geri bildirimi
JARGON='AuthMiddleware|password_hash|Bcrypt|RBAC|self-register|ddd\.md Bölüm|ddd\.md Section|\((GET|POST|PUT|PATCH|DELETE) /|403 Forbidden|AuthController|\(student\)|\(alumnus\)|\(Guest\)'
visible(){ perl -0pe 's/<!--.*?-->//gs; s/<script\b.*?<\/script>//gis; s/<style\b.*?<\/style>//gis'; }
JHITS=""
for pg in / /jobs /login /register /users /forgot-password; do
  for lg in tr en; do
    h=$(curl -s -H "Cookie: lang=$lg" $B$pg | visible | grep -oE "$JARGON" | sort -u | tr '\n' ' ')
    [ -n "$h" ] && JHITS="$JHITS guest$pg($lg):$h"
  done
done
for pg in /jobs /my-jobs /my-applications /admin; do
  h=$(curl -s -b $D/u1 $B$pg | visible | grep -oE "$JARGON" | sort -u | tr '\n' ' ')
  [ -n "$h" ] && JHITS="$JHITS student$pg:$h"
done
ok "no developer jargon in user-facing pages${JHITS:+ ->$JHITS}" "${JHITS:-none}" none
ok "logo ownership note in footer" "$(curl -s $B/ | grep -c 'Şirket logoları ilgili şirketlere aittir')" 1

echo "== English fields on jobs"
MZ=$WORK_DIR/mz; rm -f $MZ
curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d '{"name":"Ilan Sahibi","email":"ilan.sahibi@example.com","password":"Guvenli2026!x","password_confirm":"Guvenli2026!x","graduationYear":2020,"department":"Isletme","role":"alumnus"}'
curl -s -o /dev/null -c $MZ -X POST $B/api/auth/login -H "$J" -d '{"email":"ilan.sahibi@example.com","password":"Guvenli2026!x"}'
NJ=$(curl -s -b $MZ -X POST $B/api/jobs -H "$J" -d '{"title":"Veri Analisti","company_name":"Test AS","title_en":"Data Analyst","description":"Turkce aciklama","description_en":"English description"}')
NJID=$(echo "$NJ" | grep -o '"id": *[0-9]*' | head -1 | grep -o '[0-9]*$')
ok "API stores title_en" "$(echo "$NJ" | grep -c '"title_en": *"Data Analyst"')" 1
ok "TR detail shows Turkish title" "$(curl -s $B/jobs/$NJID | grep -c '<h1 class="h2 fw-bold mb-1">Veri Analisti</h1>')" 1
ok "EN detail shows English title" "$(curl -s -H 'Cookie: lang=en' $B/jobs/$NJID | grep -c '<h1 class="h2 fw-bold mb-1">Data Analyst</h1>')" 1
ok "EN shows seeded English title for job 1" "$(curl -s -H 'Cookie: lang=en' $B/jobs/1 | grep -q 'Junior Backend Developer (PHP' && echo yes)" yes
ok "title_en over 120 chars -> 422" "$(code -b $MZ -X POST $B/api/jobs -H "$J" -d "{\"title\":\"Uzun\",\"company_name\":\"X\",\"title_en\":\"$(python3 -c 'print("a"*121)')\"}")" 422
echo "== accessibility basics"
ok "skip link to main content" "$(curl -s $B/jobs | grep -c 'href="#main" class="visually-hidden-focusable skip-link"')" 1
ok "main landmark target exists" "$(curl -s $B/jobs | grep -c '<main id="main"')" 1
ok "logo SVG mask ids are unique per page" "$(curl -s $B/ | grep -o 'mask id="[^"]*"' | sort | uniq -d | wc -l | tr -d ' ')" 0
ok "close buttons have an accessible name" "$(curl -s $B/jobs | grep -o '<button[^>]*btn-close[^>]*>' | grep -vc 'aria-label')" 0
ok "new-job form labels are linked to fields" "$(curl -s $B/jobs | grep -c 'for="new-job-title"')" 1
ok "about page has an h1" "$(curl -s $B/about | grep -c '<h1')" 1

echo "== home stats strip"
HOME_HTML=$(curl -s $B/)
ok "users stat links to the directory" "$(echo "$HOME_HTML" | grep -c 'class="stat-item" href="/users"')" 1
ok "jobs stat links to the jobs page" "$(echo "$HOME_HTML" | grep -c 'class="stat-item" href="/jobs"')" 1
ok "year and company stats open chart dialogs" "$(echo "$HOME_HTML" | grep -cE 'data-bs-target="#(yearChartModal|companyChartModal)"')" 2
ok "year chart rows link to the filtered directory" "$(echo "$HOME_HTML" | grep -cE 'href="/users\?year=[0-9]+" class="bar-row' | awk '{print ($1>0)?"yes":"no"}')" yes
ok "company chart lists as many companies as the stat says" "$(echo "$HOME_HTML" | sed -n '/id="companyChartModal"/,$p' | grep -c 'class="bar-row" href=')" "$(echo "$HOME_HTML" | grep -A1 'data-bs-target="#companyChartModal"' | grep -o 'stat-value">[0-9]*' | grep -o '[0-9]*$')"

echo "== home hero slides"
ok "hero has five photo slides" "$(echo "$HOME_HTML" | grep -cE 'class="hero-slide( |")')" 5
ok "hero photos change every 4 seconds" "$(echo "$HOME_HTML" | grep -c 'setInterval(tick, 4000)')" 1
ok "only the first slide image loads with the page" "$(echo "$HOME_HTML" | grep -c -- "--img: url(")" 1
MISSING=""
for IMG in $(echo "$HOME_HTML" | grep -oE 'data-img(-m)?="/assets/img/hero-[a-z-]+\.jpg"' | cut -d'"' -f2); do
  C=$(code "$B$IMG"); [ "$C" = "200" ] || MISSING="$MISSING $IMG:$C"
done
ok "every hero photo (desktop and mobile) is served" "${MISSING:-none}" none

echo "== feedback: error pages, breadcrumbs, PWA, print, report link, About"
E404=$(curl -s $B/olmayan-sayfa-xyz)
ok "404 page has the site navbar" "$(echo "$E404" | grep -c 'class="navbar navbar-expand-lg')" 1
ok "404 page uses the brand header" "$(echo "$E404" | grep -c 'class="error-hero photo-band')" 1
ok "404 auto-redirect is JS only (Stop really stops it)" "$(echo "$E404" | grep -c '<noscript><meta http-equiv="refresh"')" 1
ok "404 has no other meta refresh" "$(echo "$E404" | grep 'http-equiv="refresh"' | grep -vc noscript)" 0
E403=$(curl -s -b $D/u1 $B/my-jobs)
ok "403 page has the site navbar" "$(echo "$E403" | grep -c 'class="navbar navbar-expand-lg')" 1
ok "403 page has no red danger alert" "$(echo "$E403" | grep -c 'class="alert alert-danger')" 0
ok "403 shows the role as a brand tag" "$(echo "$E403" | grep -A1 'class="badge tag tag-outline"' | grep -c 'Öğrenci')" 1
ok "job detail has a breadcrumb" "$(curl -s $B/jobs/1 | grep -c 'class="site-breadcrumb')" 1
ok "breadcrumb links to the jobs list" "$(curl -s $B/jobs/1 | grep -A6 'class="site-breadcrumb' | grep -c 'href="/jobs"')" 1
ok "breadcrumb structured data" "$(curl -s $B/jobs/1 | grep -c '"@type":"BreadcrumbList"')" 1
ok "event detail has a breadcrumb" "$(curl -s $B/events/1 | grep -c 'class="site-breadcrumb')" 1
ok "manifest is linked on every page" "$(curl -s $B/about | grep -c 'rel="manifest" href="/manifest.webmanifest"')" 1
MAN=$(curl -s -D - $B/manifest.webmanifest)
ok "manifest content type" "$(echo "$MAN" | grep -ci '^content-type: application/manifest+json')" 1
ok "manifest is valid JSON with icons" "$(curl -s $B/manifest.webmanifest | python3 -c 'import json,sys; d=json.load(sys.stdin); print(d["display"], d["theme_color"], len(d["icons"]))')" "standalone #1e3a8a 3"
MISSING=""
for IMG in /assets/img/icon-192.png /assets/img/icon-512.png /assets/img/icon-maskable-512.png; do
  C=$(code "$B$IMG"); [ "$C" = "200" ] || MISSING="$MISSING $IMG:$C"
done
ok "manifest icons are served" "${MISSING:-none}" none
ok "print styles hide the navbar" "$(curl -s $B/jobs/1 | grep -c '@media print')" 1
ok "footer has a bug report link" "$(curl -s $B/about | grep -c 'href="https://github.com/tegmenbugo/alumni/issues/new"')" 1
ok "About has the tech grid" "$(curl -s $B/about | grep -c 'class="tech-tile"')" 9

echo "== visual clean-up (no template look)"
# macOS grep'te -P yok: emoji aralığı perl ile sayılır (satır sayısı)
emoji_lines() { perl -CSD -ne '$n++ if /[\x{1F300}-\x{1FAFF}\x{2700}-\x{27BF}\x{26A0}-\x{26FF}\x{2B50}]/; END { print $n+0 }'; }
EMO=""; PILL=""
for pg in / /jobs /jobs/1 /users /events /announcements /about /login /register /forgot-password /olmayan-sayfa-xyz; do
  h=$(curl -s "$B$pg")
  n=$(echo "$h" | emoji_lines); [ "$n" = "0" ] || EMO="$EMO $pg:$n"
  n=$(echo "$h" | grep -c 'bg-opacity-25 text-white'); [ "$n" = "0" ] || PILL="$PILL $pg:$n"
done
ok "no emoji on public pages" "${EMO:-none}" none
ok "no translucent pill badges in page headers" "${PILL:-none}" none
ok "salaries are not green on the jobs list" "$(curl -s $B/jobs | grep -c '<strong class="text-success">')" 0
ok "job status is plain text, not a green badge" "$(curl -s $B/jobs/1 | grep -c 'class="job-header-status ')" 1
ok "headings have no leading icons (jobs/1)" "$(curl -s $B/jobs/1 | grep -cE '<h[1-6][^>]*>\s*<i class="bi ')" 0
ok "500 page has no emoji" "$(emoji_lines < src/Middlewares/ServerErrorGuardianMiddleware.php)" 0

ok "initials avatars use one calm style (no pastel palette)" "$(curl -s $B/jobs | grep -c 'background:#fdf2f8\|background:#ecfdf5\|background:#f5f3ff\|background:#fffbeb')" 0
ok "company initials use the monogram style" "$(curl -s $B/jobs | grep -c 'background:#eef2f8;color:#1e3a8a')" "$(curl -s $B/jobs | grep -c 'class="company-logo" style=')"

summary

#!/bin/bash
# İlan/başvuru akışı, profil, sayfalama ve admin araması (Hafta 14 · ikinci geri bildirim turu)
source "$(dirname "$0")/lib.sh"
D=$WORK_DIR; J='Content-Type: application/json'
reg() { curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d "{\"name\":\"$1\",\"email\":\"$2\",\"password\":\"Guvenli2026!x\",\"password_confirm\":\"Guvenli2026!x\",\"graduationYear\":$([ "$3" = student ] && echo 2028 || echo 2020),\"department\":\"Iktisat\",\"role\":\"$3\"}"; }
login() { rm -f "$1"; curl -s -o /dev/null -c "$1" -X POST $B/api/auth/login -H "$J" -d "{\"email\":\"$2\",\"password\":\"Guvenli2026!x\"}"; }
reg "Ilan Sahibi Akis" owner.flow@example.com alumnus
reg "Baska Mezun Akis" other.flow@example.com alumnus
reg "Ogrenci Akis" student.flow@example.com student
O=$D/fo; X=$D/fx; S=$D/fs
login $O owner.flow@example.com; login $X other.flow@example.com; login $S student.flow@example.com

echo "== new job form: deadline + redirect after publish"
ok "new-job modal has a deadline field" "$(curl -s -b $O $B/jobs | grep -c 'name="deadline"')" 1
T=$(tok $O /jobs)
ok "publish redirects to /jobs (refresh does not resubmit)" "$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $O -c $O -X POST $B/jobs --data-urlencode "_csrf=$T" --data-urlencode 'title=Akis Test Ilani' --data-urlencode 'company_name=Akis AS' --data-urlencode 'salary_min=1000' --data-urlencode 'salary_max=2000' --data-urlencode 'deadline=2099-01-15')" "302 $B/jobs"
JID=$(curl -s "$B/api/jobs" | python3 -c "import json,sys; d=json.load(sys.stdin); d=d.get('data',d) if isinstance(d,dict) else d; print([j['id'] for j in d if j['title']=='Akis Test Ilani'][0])")
ok "deadline saved" "$(curl -s $B/api/jobs/$JID | grep -o '"deadline": *"2099-01-15"' | wc -l | tr -d ' ')" 1
ok "flash shown once after redirect" "$(curl -s -b $O $B/jobs | grep -c 'başarıyla yayınlandı')" 1
ok "flash not repeated on reload" "$(curl -s -b $O $B/jobs | grep -c 'başarıyla yayınlandı')" 0

echo "== edit / delete own job"
ok "owner opens edit page" "$(code -b $O $B/my-jobs/$JID/edit)" 200
ok "other alumnus cannot open edit page" "$(code -b $X $B/my-jobs/$JID/edit)" 403
T=$(tok $O /my-jobs/$JID/edit)
ok "invalid edit -> 422" "$(code -b $O -X POST $B/my-jobs/$JID/edit --data-urlencode "_csrf=$T" --data-urlencode 'title=X' --data-urlencode 'company_name=Akis AS' --data-urlencode 'salary_min=5000' --data-urlencode 'salary_max=10')" 422
T=$(tok $O /my-jobs/$JID/edit)
ok "valid edit -> redirect to /my-jobs" "$(code -b $O -X POST $B/my-jobs/$JID/edit --data-urlencode "_csrf=$T" --data-urlencode 'title=Akis Test Ilani Guncel' --data-urlencode 'company_name=Akis AS' --data-urlencode 'employment_type=Staj' --data-urlencode 'workplace_type=Hibrit' --data-urlencode 'status=active' --data-urlencode 'salary_min=' --data-urlencode 'salary_max=' --data-urlencode 'salary_currency=TRY' --data-urlencode 'deadline=2099-02-20' --data-urlencode 'title_en=Flow Test Job')" 302
JS=$(curl -s $B/api/jobs/$JID)
ok "edit saved title + English title" "$(echo "$JS" | grep -c '"title_en": *"Flow Test Job"')" 1
ok "edit can clear the salary" "$(echo "$JS" | grep -c '"salary_min": *null')" 1
ok "my-jobs shows readable status, no raw codes" "$(curl -s -b $O $B/my-jobs | perl -0pe 's/<!--.*?-->//gs' | grep -cE '>(active|closed|draft|archived|applied|reviewing)<')" 0
T=$(tok $X /my-jobs)
ok "other alumnus cannot delete" "$(code -b $X -X POST $B/my-jobs/$JID/delete --data-urlencode "_csrf=$T")" 403
ok "delete uses the site confirm dialog (data-confirm)" "$(curl -s -b $O $B/my-jobs | grep -c "action=\"/my-jobs/$JID/delete\" method=\"POST\"")" 1

echo "== withdraw from job detail"
T=$(tok $S /jobs/$JID)
curl -s -o /dev/null -b $S -X POST $B/jobs/$JID/apply --data-urlencode "_csrf=$T" --data-urlencode 'cover_letter=Merhaba, ilgileniyorum'
ok "detail offers 'withdraw' to the applicant" "$(curl -s -b $S $B/jobs/$JID | grep -c 'Başvuruyu Geri Çek')" 1
AID=$(curl -s -b $S $B/jobs/$JID | grep -o 'my-applications/[0-9]*/withdraw' | head -1 | grep -o '[0-9]*')
T=$(tok $S /jobs/$JID)
ok "withdraw from detail returns to the job" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $S -X POST $B/my-applications/$AID/withdraw --data-urlencode "_csrf=$T" --data-urlencode 'return_to=job')" "$B/jobs/$JID"
ok "my-applications shows readable status" "$(curl -s -b $S $B/my-applications | grep -c 'Geri Çekildi')" 1
ok "no native confirm() left on my-applications" "$(curl -s -b $S $B/my-applications | grep -c 'onsubmit="return confirm(')" 0
T=$(tok $O /my-jobs)
ok "owner deletes the job" "$(code -b $O -X POST $B/my-jobs/$JID/delete --data-urlencode "_csrf=$T")" 302
ok "deleted job is gone" "$(code $B/jobs/$JID)" 404

echo "== jobs list: counter, clear, pagination"
ok "result counter shown" "$(curl -s $B/jobs | grep -c 'ilan listeleniyor')" 1
ok "clear-all appears with a filter" "$(curl -s "$B/jobs?type=Staj" | grep -c 'Tümünü Temizle')" 1
ok "clear-all hidden without filters" "$(curl -s $B/jobs | grep -c 'Tümünü Temizle')" 0
ok "invalid page number is safe" "$(code "$B/jobs?page=abc")" 200
ok "out-of-range page is safe" "$(code "$B/users?page=999")" 200

echo "== profile: skills, posted jobs, completion reminder"
OID=$(curl -s -b $O $B/api/auth/me | grep -o '"id": *[0-9]*' | head -1 | grep -o '[0-9]*$')
ok "dashboard reminds to complete profile" "$(curl -s -b $O $B/dashboard | grep -c 'Profilini tamamla:')" 1
ok "dashboard shows readable role (no ALUMNUS)" "$(curl -s -b $O $B/dashboard | grep -c 'ALUMNUS')" 0
T=$(tok $O /users/$OID/edit)
ok "too long skill -> 422" "$(code -b $O -X POST $B/users/$OID/update --data-urlencode "_csrf=$T" --data-urlencode 'name=Ilan Sahibi Akis' --data-urlencode 'email=owner.flow@example.com' --data-urlencode 'department=Iktisat' --data-urlencode "skills=PHP, $(printf 'x%.0s' $(seq 1 41))")" 422
T=$(tok $O /users/$OID/edit)
curl -s -o /dev/null -b $O -X POST $B/users/$OID/update --data-urlencode "_csrf=$T" --data-urlencode 'name=Ilan Sahibi Akis' --data-urlencode 'email=owner.flow@example.com' --data-urlencode 'department=Iktisat' --data-urlencode 'skills=Power BI, sql, SQL , Proje Yönetimi'
P=$(curl -s -b $S $B/users/$OID)
ok "skills shown on profile (duplicates merged)" "$(echo "$P" | grep -oE '>(Power BI|sql|SQL|Proje Yönetimi)</span>' | wc -l | tr -d ' ')" 3
ok "edit form keeps saved skills" "$(curl -s -b $O $B/users/$OID/edit | grep -c 'value="Power BI, sql, Proje Yönetimi"')" 1
ok "register page has live password rules" "$(curl -s $B/register | grep -c 'data-rule="match"')" 1

echo "== admin: search and filters"
db_exec "UPDATE users SET role='admin' WHERE email='other.flow@example.com'"
login $X other.flow@example.com
ok "admin user search finds one" "$(curl -s -b $X -G $B/admin --data-urlencode 'uq=owner.flow' | grep -o '[0-9]* sonuç' | head -1)" "1 sonuç"
# Yalnızca Kullanıcılar sekmesi (e-posta günlüğü sekmesinde alıcı adresleri de geçer)
ADMF=$(curl -s -b $X "$B/admin?urole=student" | sed -n '/id="users-pane"/,/id="jobs-pane"/p')
ok "admin role filter keeps students" "$(echo "$ADMF" | grep -q 'student.flow@example.com' && echo yes)" yes
ok "admin role filter drops alumni" "$(echo "$ADMF" | grep -q 'owner.flow@example.com' && echo yes || echo no)" no
ok "admin bogus filter is ignored safely" "$(code -b $X "$B/admin?urole=hacker&upage=abc&jstatus=x")" 200
ok "admin has no native confirm()" "$(curl -s -b $X $B/admin | grep -c 'onsubmit="return confirm(')" 0

echo "== expired deadline"
T=$(tok $O /jobs)
curl -s -o /dev/null -b $O -c $O -X POST $B/jobs --data-urlencode "_csrf=$T" --data-urlencode 'title=Suresi Gecen Ilan' --data-urlencode 'company_name=Eski AS'
EID=$(curl -s "$B/api/jobs" | python3 -c "import json,sys; d=json.load(sys.stdin); d=d.get('data',d) if isinstance(d,dict) else d; print([j['id'] for j in d if j['title']=='Suresi Gecen Ilan'][0])")
db_exec "UPDATE job_postings SET deadline='2020-01-01' WHERE id=$EID"
ok "expired job hidden from /jobs" "$(curl -s "$B/jobs?q=Suresi" | grep -c "href=\"/jobs/$EID\"")" 0
ok "expired job hidden from API list" "$(curl -s $B/api/jobs | grep -c '"title": "Suresi Gecen Ilan"')" 0
ok "expired job detail has no apply form" "$(curl -s -b $S $B/jobs/$EID | grep -c "action=\"/jobs/$EID/apply\"")" 0
ok "API apply to expired job -> 400" "$(code -b $S -X POST $B/api/jobs/$EID/applications -H "$J" -d '{"cover_letter":"x"}')" 400
# Süresi geçen ilanın sayfasında form (dolayısıyla CSRF token'ı) yok; token oturum geneli olduğu için /jobs'tan alınır
T=$(tok $S /jobs)
curl -s -o /dev/null -b $S -X POST $B/jobs/$EID/apply --data-urlencode "_csrf=$T" --data-urlencode 'cover_letter=x'
ok "web apply to expired job is refused" "$(curl -s -b $S $B/jobs/$EID | grep -c 'son başvuru tarihi geçti')" 1
ok "owner sees 'expired' badge" "$(curl -s -b $O $B/my-jobs | grep -c 'Süresi doldu')" 1

echo "== account settings: change password, delete account"
reg "Hesap Silinecek" account.flow@example.com student
A=$D/fa; login $A account.flow@example.com
ok "guest cannot open /account" "$(code $B/account)" 302
ok "user menu links to account settings" "$(curl -s -b $A $B/dashboard | grep -c 'href="/account"')" 1
T=$(tok $A /account)
ok "wrong current password -> 422" "$(code -b $A -X POST $B/account/password --data-urlencode "_csrf=$T" -d current_password=yanlis -d new_password=YeniParola99 -d new_password_confirm=YeniParola99)" 422
T=$(tok $A /account)
ok "valid password change -> redirect" "$(code -b $A -c $A -X POST $B/account/password --data-urlencode "_csrf=$T" --data-urlencode 'current_password=Guvenli2026!x' -d new_password=YeniParola99 -d new_password_confirm=YeniParola99)" 302
ok "old password no longer works" "$(code -X POST $B/api/auth/login -H "$J" -d '{"email":"account.flow@example.com","password":"Guvenli2026!x"}')" 401
ok "new password works" "$(code -X POST $B/api/auth/login -H "$J" -d '{"email":"account.flow@example.com","password":"YeniParola99"}')" 200
T=$(tok $A /account)
ok "delete without confirmation box -> 422" "$(code -b $A -X POST $B/account/delete --data-urlencode "_csrf=$T" -d delete_password=YeniParola99)" 422
T=$(tok $A /account)
ok "delete own account -> login page" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $A -c $A -X POST $B/account/delete --data-urlencode "_csrf=$T" -d delete_password=YeniParola99 -d confirm_delete=1)" "$B/login?deleted=1"
ok "deleted account cannot sign in" "$(code -X POST $B/api/auth/login -H "$J" -d '{"email":"account.flow@example.com","password":"YeniParola99"}')" 401
T=$(tok $X /account)
ok "admin cannot delete own account" "$(code -b $X -X POST $B/account/delete --data-urlencode "_csrf=$T" --data-urlencode 'delete_password=Guvenli2026!x' -d confirm_delete=1)" 403

echo "== privacy page"
ok "privacy page is public" "$(code $B/privacy)" 200
ok "register consent links to the privacy page" "$(curl -s $B/register | grep -c 'href="/privacy" target="_blank"')" 1
ok "footer links to the privacy page" "$(curl -s $B/ | grep -c 'href="/privacy">')" 1
ok "privacy page in English" "$(curl -s -H 'Cookie: lang=en' $B/privacy | grep -c 'Privacy and Personal Data')" 2

echo "== applicant is emailed when the status changes"
T=$(tok $O /jobs)
curl -s -o /dev/null -b $O -c $O -X POST $B/jobs --data-urlencode "_csrf=$T" --data-urlencode 'title=Bildirim Test Ilani' --data-urlencode 'company_name=Bildirim AS'
NID=$(curl -s "$B/api/jobs" | python3 -c "import json,sys; d=json.load(sys.stdin); d=d.get('data',d) if isinstance(d,dict) else d; print([j['id'] for j in d if j['title']=='Bildirim Test Ilani'][0])")
T=$(tok $S /jobs/$NID)
curl -s -o /dev/null -b $S -X POST $B/jobs/$NID/apply --data-urlencode "_csrf=$T" --data-urlencode 'cover_letter=Merhaba, ilgileniyorum'
NAID=$(curl -s -b $O $B/my-jobs | grep -o "my-jobs/$NID/applications/[0-9]*/status" | head -1 | grep -o '[0-9]*/status' | grep -o '^[0-9]*')
mailcount() { docker exec "$CONTAINER" sh -c "grep -c '$1' /var/www/html/logs/mail.log 2>/dev/null || true"; }
BEFORE=$(mailcount 'Mülakat Aşamasına Geçtiniz')
T=$(tok $O /my-jobs)
curl -s -o /dev/null -b $O -X POST $B/my-jobs/$NID/applications/$NAID/status --data-urlencode "_csrf=$T" -d status=interview
ok "interview status emails the applicant" "$(( $(mailcount 'Mülakat Aşamasına Geçtiniz') - BEFORE ))" 1
T=$(tok $O /my-jobs)
curl -s -o /dev/null -b $O -X POST $B/my-jobs/$NID/applications/$NAID/status --data-urlencode "_csrf=$T" -d status=interview
ok "same status again sends no second email" "$(( $(mailcount 'Mülakat Aşamasına Geçtiniz') - BEFORE ))" 1
ok "applicant sees the readable status" "$(curl -s -b $S $B/my-applications | grep -c 'Mülakat Aşamasında')" 1
ok "API rejects an unknown status (422)" "$(code -b $O -X PATCH $B/api/applications/$NAID -H "$J" -d '{"status":"hacked"}')" 422

echo "== job sorting"
ids() { curl -s "$B/jobs?$1" | python3 -c "import sys,re; print(' '.join(re.findall(r'href=\"/jobs/(\d+)\" class=\"[^\"]*stretched-title', sys.stdin.read())))"; }
T=$(tok $O /jobs)
curl -s -o /dev/null -b $O -c $O -X POST $B/jobs --data-urlencode "_csrf=$T" --data-urlencode 'title=Siralama Yakin Tarih' --data-urlencode 'company_name=Sira AS' --data-urlencode "deadline=$(python3 -c 'import datetime; print(datetime.date.today()+datetime.timedelta(days=1))')" --data-urlencode 'salary_min=1' --data-urlencode 'salary_max=2' --data-urlencode 'salary_currency=TRY'
T=$(tok $O /jobs)
curl -s -o /dev/null -b $O -c $O -X POST $B/jobs --data-urlencode "_csrf=$T" --data-urlencode 'title=Siralama Yuksek Maas' --data-urlencode 'company_name=Sira AS' --data-urlencode 'salary_min=900000' --data-urlencode 'salary_max=999999' --data-urlencode 'salary_currency=TRY'
SA=$(curl -s "$B/api/jobs" | python3 -c "import json,sys; d=json.load(sys.stdin); print([j['id'] for j in d if j['title']=='Siralama Yakin Tarih'][0])")
SB=$(curl -s "$B/api/jobs" | python3 -c "import json,sys; d=json.load(sys.stdin); print([j['id'] for j in d if j['title']=='Siralama Yuksek Maas'][0])")
ok "sort=salary puts the highest salary first" "$(ids 'sort=salary' | awk '{print $1}')" "$SB"
ok "sort=deadline puts the soonest deadline first" "$(ids 'sort=deadline' | awk '{print $1}')" "$SA"
ok "unknown sort value is ignored safely" "$(code "$B/jobs?sort=x")" 200
ok "quick-filter chips keep the sort" "$(curl -s "$B/jobs?sort=salary" | grep -c 'href="/jobs?type=Staj&amp;sort=salary"')" 1

echo "== email verification"
db_val() { docker exec "$CONTAINER" php -r '$db=new PDO("sqlite:/var/www/html/data/alumni.sqlite"); echo $db->query($argv[1])->fetchColumn();' "$1"; }
ok "seed accounts count as verified" "$(db_val "SELECT COUNT(*) FROM users WHERE email='elif.kaya@alumni.iu.edu.tr' AND email_verified_at IS NOT NULL")" 1
reg "Dogrulama Test" verify.flow@example.com alumnus
V=$D/fv; login $V verify.flow@example.com
VID=$(db_val "SELECT id FROM users WHERE email='verify.flow@example.com'")
ok "new account starts unverified" "$(db_val "SELECT COUNT(*) FROM users WHERE id=$VID AND email_verified_at IS NULL")" 1
ok "verification email is sent on sign-up" "$(docker exec "$CONTAINER" sh -c "grep -c 'verify.flow@example.com.*doğrulayın' /var/www/html/logs/mail.log")" 1
ok "dashboard reminds to verify" "$(curl -s -b $V $B/dashboard | grep -c 'E-posta adresinizi doğrulayın')" 1
ok "soft mode: unverified alumnus can still post (API)" "$(code -b $V -X POST $B/api/jobs -H "$J" -d '{"title":"Dogrulanmamis Ilan","company_name":"X"}')" 201
ok "malformed token -> 400 page" "$(code "$B/verify-email?token=abc")" 400
KNOWN=$(python3 -c "print('c'*64)"); KH=$(python3 -c "import hashlib; print(hashlib.sha256(('c'*64).encode()).hexdigest())")
db_exec "INSERT INTO email_verifications (user_id, token_hash, expires_at, created_at) VALUES ($VID, '$KH', datetime('now','+1 day'), datetime('now'))"
ok "valid link verifies and goes to account settings" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $V "$B/verify-email?token=$KNOWN")" "$B/account"
ok "account is now verified" "$(db_val "SELECT COUNT(*) FROM users WHERE id=$VID AND email_verified_at IS NOT NULL")" 1
ok "link cannot be reused" "$(code "$B/verify-email?token=$KNOWN")" 400
ok "reminder is gone" "$(curl -s -b $V $B/dashboard | grep -c 'E-posta adresinizi doğrulayın')" 0
T=$(tok $V /users/$VID/edit)
curl -s -o /dev/null -b $V -X POST $B/users/$VID/update --data-urlencode "_csrf=$T" --data-urlencode 'name=Dogrulama Test' --data-urlencode 'email=verify.changed@example.com' --data-urlencode 'department=Iktisat'
ok "changing the email resets verification" "$(db_val "SELECT COUNT(*) FROM users WHERE id=$VID AND email_verified_at IS NULL")" 1
ok "new address gets a link" "$(docker exec "$CONTAINER" sh -c "grep -c 'verify.changed@example.com.*doğrulayın' /var/www/html/logs/mail.log")" 1
T=$(tok $V /account)
ok "resend right away is throttled (redirect, no new mail)" "$(code -b $V -X POST $B/verify-email/resend --data-urlencode "_csrf=$T")/$(docker exec "$CONTAINER" sh -c "grep -c 'verify.changed@example.com.*doğrulayın' /var/www/html/logs/mail.log")" "302/1"

echo "== student / alumnus follows the graduation year (this year: $(date +%Y))"
role_of() { curl -s -b "$1" $B/api/auth/me | python3 -c "import json,sys; d=json.load(sys.stdin); print((d.get('user') or d.get('data') or d)['role'])"; }
regy() { curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d "{\"name\":\"$1\",\"email\":\"$2\",\"password\":\"Guvenli2026!x\",\"password_confirm\":\"Guvenli2026!x\",\"graduationYear\":\"$3\",\"department\":\"Iktisat\",\"role\":\"$4\"}"; }
db_role() { docker exec "$CONTAINER" php -r '$db=new PDO("sqlite:/var/www/html/data/alumni.sqlite"); $s=$db->prepare("SELECT role FROM users WHERE email = ?"); $s->execute([$argv[1]]); echo $s->fetchColumn();' "$1"; }
regy "Yili Gecmis Ogrenci" past.student@example.com 2020 student
regy "Gelecek Yil Mezun" future.alumnus@example.com 2029 alumnus
regy "Yilsiz Ogrenci" noyear.student@example.com "" student
P1=$D/yr1; P2=$D/yr2; P3=$D/yr3
login $P1 past.student@example.com; login $P2 future.alumnus@example.com; login $P3 noyear.student@example.com
ok "student with a past graduation year is saved as alumnus" "$(role_of $P1)" alumnus
ok "alumnus with a future graduation year is saved as student" "$(role_of $P2)" student
ok "student without a graduation year stays student" "$(role_of $P3)" student
F2=$(curl -s -b $P2 $B/api/auth/me | python3 -c "import json,sys; d=json.load(sys.stdin); print((d.get('user') or d.get('data') or d)['id'])")
curl -s -o /dev/null -b $P2 -c $P2 -X PATCH $B/api/users/$F2 -H "$J" -d '{"graduationYear":2024}'
ok "changing the year to a past one makes the account alumnus (session too)" "$(role_of $P2)" alumnus
db_exec "UPDATE users SET role = 'student' WHERE email = 'past.student@example.com'"
curl -s -o /dev/null $B/users
ok "directory visit moves graduated students to alumnus" "$(db_role past.student@example.com)" alumnus
ok "faculty accounts are not touched" "$(db_role dr.aydin@iu.edu.tr)" faculty
ok "register form explains the rule" "$(curl -s $B/register | grep -c "$(date +%Y) veya öncesi: Mezun hesabı")" 1

summary

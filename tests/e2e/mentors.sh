#!/bin/bash
# Mentorluk (Hafta 14): profil seçeneği ve konular, rozet, rehber ve API filtreleri, rol/durum kuralları
source "$(dirname "$0")/lib.sh"
D=$WORK_DIR; J='Content-Type: application/json'
reg() { curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d "{\"name\":\"$1\",\"email\":\"$2\",\"password\":\"Guvenli2026!x\",\"password_confirm\":\"Guvenli2026!x\",\"graduationYear\":$([ "$3" = student ] && echo 2028 || echo 2020),\"department\":\"Iktisat\",\"role\":\"$3\"}"; }
login() { rm -f "$1"; curl -s -o /dev/null -c "$1" -X POST $B/api/auth/login -H "$J" -d "{\"email\":\"$2\",\"password\":\"Guvenli2026!x\"}"; }
uid() { curl -s -b "$1" $B/api/auth/me | python3 -c "import json,sys; d=json.load(sys.stdin); print((d.get('user') or d.get('data') or d)['id'])"; }
# save <çerez> <id> <ad> <e-posta> [ek --data-urlencode alanları...] → HTTP durum kodu
save() {
    local c=$1 id=$2 name=$3 email=$4; shift 4
    local T; T=$(tok "$c" "/users/$id/edit")
    code -b "$c" -c "$c" -X POST "$B/users/$id/update" --data-urlencode "_csrf=$T" --data-urlencode "name=$name" \
        --data-urlencode "email=$email" -d graduationYear=${YEAR:-2020} --data-urlencode "department=Iktisat" "$@"
}
# Rehberde (mentor filtresi + isimle arama) kaç kişi listeleniyor
listed() { curl -s -b "$1" "$B/users?$2" | grep -c 'class="fw-bold text-dark text-decoration-none"'; }

reg "Mentor Mezun Deneme" mentor.alumnus@example.com alumnus
reg "Mentor Ogrenci Deneme" mentor.student@example.com student
A=$D/mta; S=$D/mts
login $A mentor.alumnus@example.com; login $S mentor.student@example.com
AID=$(uid $A); SID=$(uid $S)
AN="Mentor Mezun Deneme"; AE=mentor.alumnus@example.com

echo "== demo mentors and home page"
ok "directory mentor filter works for guests" "$(code "$B/users?mentor=1")" 200
ok "demo mentors are listed" "$(curl -s "$B/users?mentor=1" | grep -c 'badge badge-mentor' | awk '{print ($1>0)?"yes":"no"}')" yes
ok "home links to the mentor list" "$(curl -s $B/ | grep -c 'href="/users?mentor=1"' | awk '{print ($1>=1)?"yes":"no"}')" yes
ok "home shows how many offer mentoring" "$(curl -s $B/ | grep -c 'mentorluk veriyor')" 1
ok "unknown topic is ignored (no error)" "$(code "$B/users?topic=xyz")" 200
HOMEPAGE=$(curl -s $B/)
ok "home shows the 'meet the mentors' band" "$(echo "$HOMEPAGE" | grep -c 'class="mentor-band"')" 1
ok "mentor cards link to profiles" "$(echo "$HOMEPAGE" | grep -c 'class="mentor-card"' | awk '{print ($1>=1 && $1<=4)?"yes":"no"}')" yes
ok "mentor cards never show e-mail addresses" "$(echo "$HOMEPAGE" | sed -n '/class="mentor-band"/,/<\/section>/p' | grep -c '@')" 0
ok "home menu starts transparent over the hero" "$(echo "$HOMEPAGE" | grep -c 'class="navbar[^"]*nav-over-hero')" 1
ok "other pages keep the solid menu" "$(curl -s $B/jobs | grep -c 'class="navbar[^"]*nav-over-hero')" 0

echo "== who can be a mentor"
ok "alumnus edit page has the mentoring switch" "$(curl -s -b $A $B/users/$AID/edit | grep -c 'name="is_mentor"')" 1
ok "student edit page has no mentoring switch" "$(curl -s -b $S $B/users/$SID/edit | grep -c 'name="is_mentor"')" 0
ok "student cannot become a mentor by posting the fields" "$(YEAR=2028 save $S $SID 'Mentor Ogrenci Deneme' mentor.student@example.com -d mentor_form=1 -d is_mentor=1 -d mentor_topic_cv=1)" 302
ok "student is not listed as a mentor" "$(listed $A 'mentor=1&q=Mentor+Ogrenci')" 0

echo "== validation"
ok "mentor without a topic -> 422" "$(save $A $AID "$AN" $AE -d mentor_form=1 -d is_mentor=1)" 422
ok "error explains the topic rule" "$(T=$(tok $A /users/$AID/edit); curl -s -b $A -X POST $B/users/$AID/update --data-urlencode "_csrf=$T" --data-urlencode "name=$AN" --data-urlencode "email=$AE" --data-urlencode 'department=Iktisat' -d mentor_form=1 -d is_mentor=1 | grep -c 'en az bir konu')" 1
ok "more than 5 topics -> 422" "$(save $A $AID "$AN" $AE -d mentor_form=1 -d is_mentor=1 -d mentor_topic_cv=1 -d mentor_topic_interview=1 -d mentor_topic_career=1 -d mentor_topic_internship=1 -d mentor_topic_software=1 -d mentor_topic_data=1)" 422
ok "array-style topics are not accepted (input normalization)" "$(save $A $AID "$AN" $AE -d mentor_form=1 -d is_mentor=1 -d 'mentor_topics[]=cv')" 422

echo "== becoming a mentor"
ok "mentor with two topics -> saved" "$(save $A $AID "$AN" $AE -d mentor_form=1 -d is_mentor=1 -d mentor_topic_cv=1 -d mentor_topic_finance=1)" 302
PROF=$(curl -s -b $S $B/users/$AID)
ok "profile shows the mentor badge" "$(echo "$PROF" | grep -c 'badge badge-mentor')" 1
ok "profile lists the topics as links" "$(echo "$PROF" | grep -cE 'href="/users\?topic=(cv|finance)"')" 2
ok "profile offers 'Ask for mentoring' to others" "$(echo "$PROF" | grep -c 'Mentorluk iste')" 1
ok "own profile does not offer 'Ask for mentoring'" "$(curl -s -b $A $B/users/$AID | grep -c 'Mentorluk iste')" 0
ok "listed under 'mentors only'" "$(listed $S 'mentor=1&q=Mentor+Mezun')" 1
ok "listed under a chosen topic" "$(listed $S 'topic=finance&q=Mentor+Mezun')" 1
ok "not listed under another topic" "$(listed $S 'topic=abroad&q=Mentor+Mezun')" 0
ok "API filter returns is_mentor=true" "$(curl -s -b $S "$B/api/users?mentor=1&q=Mentor+Mezun" | grep -c '"is_mentor": *true')" 1
ok "saving without the mentoring section keeps the mentor status" "$(save $A $AID "$AN" $AE --data-urlencode 'city=Ankara')" 302
ok "still a mentor after that save" "$(listed $S 'mentor=1&q=Mentor+Mezun')" 1

echo "== leaving and inactive accounts"
db_exec "UPDATE users SET status = 'passive' WHERE id = $AID"
ok "inactive mentor is not listed" "$(listed $S 'mentor=1&q=Mentor+Mezun')" 0
db_exec "UPDATE users SET status = 'active' WHERE id = $AID"
ok "turning mentoring off -> saved" "$(save $A $AID "$AN" $AE -d mentor_form=1 -d mentor_topic_cv=1)" 302
ok "no longer listed as a mentor" "$(listed $S 'mentor=1&q=Mentor+Mezun')" 0
ok "badge is gone from the profile" "$(curl -s -b $S $B/users/$AID | grep -c 'badge badge-mentor')" 0

summary

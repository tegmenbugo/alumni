#!/bin/bash
# Etkinlikler (Hafta 14): liste, yetki, oluşturma/doğrulama, katılım ve kontenjan, takvim dosyası,
# düzenleme/iptal/silme, başlamış etkinlik, bağlantı gizliliği, XSS, İngilizce arayüz
source "$(dirname "$0")/lib.sh"
D=$WORK_DIR; J='Content-Type: application/json'
reg() { curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d "{\"name\":\"$1\",\"email\":\"$2\",\"password\":\"Guvenli2026!x\",\"password_confirm\":\"Guvenli2026!x\",\"graduationYear\":$([ "$3" = student ] && echo 2028 || echo 2020),\"department\":\"Iktisat\",\"role\":\"$3\"}"; }
login() { rm -f "$1"; curl -s -o /dev/null -c "$1" -X POST $B/api/auth/login -H "$J" -d "{\"email\":\"$2\",\"password\":\"Guvenli2026!x\"}"; }
# create <çerez> [ek form alanları...] → yönlendirme adresi (başarılıysa /events/{id}) veya HTTP kodu
create() {
    local c=$1; shift
    local T; T=$(tok $c /events/new)
    curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b $c -c $c -X POST $B/events --data-urlencode "_csrf=$T" "$@"
}
VALID=(--data-urlencode 'title=Test Buluşması' --data-urlencode 'description=Test için oluşturulan bir mezun buluşması.' --data-urlencode 'event_type=meetup' --data-urlencode 'format=in_person' --data-urlencode 'location=Beyazıt Merkez Kampüsü, Fatih' --data-urlencode 'starts_at=2030-05-10T18:30' --data-urlencode 'ends_at=2030-05-10T21:00')
# post <çerez> <yol> → HTTP kodu (CSRF token aynı oturumun etkinlik sayfasından alınır)
post() { local T; T=$(tok $1 /events/new 2>/dev/null); [ -z "$T" ] && T=$(tok $1 /account); code -b $1 -c $1 -X POST "$B$2" --data-urlencode "_csrf=$T" "${@:3}"; }
count() { curl -s -b "$1" "$B/events/$2" | grep -o 'class="rsvp-count">[0-9]*' | grep -o '[0-9]*$'; }
# Takvim dosyasındaki katlanmış satırları birleştirir (RFC 5545: devam satırı bir boşlukla başlar)
unfold() { tr -d '\r' | awk '/^ /{sub(/^ /,""); printf "%s", $0; next} {if (NR>1) printf "\n"; printf "%s", $0} END{printf "\n"}'; }

reg "Etkinlik Ogrenci" ev.student@example.com student
reg "Etkinlik Mezun" ev.alumnus@example.com alumnus
reg "Etkinlik Hoca" ev.faculty@example.com alumnus
reg "Diger Hoca" ev.faculty2@example.com alumnus
reg "Etkinlik Admin" ev.admin@example.com alumnus
db_exec "UPDATE users SET role='faculty' WHERE email IN ('ev.faculty@example.com','ev.faculty2@example.com')"
db_exec "UPDATE users SET role='admin' WHERE email='ev.admin@example.com'"
S=$D/es; A=$D/ea; F=$D/ef; F2=$D/ef2; AD=$D/ead
login $S ev.student@example.com; login $A ev.alumnus@example.com; login $F ev.faculty@example.com
login $F2 ev.faculty2@example.com; login $AD ev.admin@example.com

echo "== public list and navigation"
ok "GET /events -> 200" "$(code $B/events)" 200
ok "HEAD /events -> 200" "$(code -I $B/events)" 200
ok "navbar links to events" "$(curl -s $B/about | grep -c 'class="nav-link[^"]*" href="/events"')" 1
ok "footer links to events" "$(curl -s $B/about | grep -c '<li><a href="/events">')" 1
ok "sitemap lists the events page" "$(curl -s $B/sitemap.xml | grep -c '/events</loc>')" 1
ok "unknown event -> 404" "$(code $B/events/999999)" 404
ok "non-numeric event id -> 404" "$(code $B/events/abc)" 404

echo "== who can create"
ok "guest opening the form goes to login" "$(curl -s -o /dev/null -w '%{redirect_url}' $B/events/new)" "$B/login?from=%2Fevents%2Fnew"
ok "student cannot open the form (403)" "$(code -b $S $B/events/new)" 403
ok "alumnus cannot open the form (403)" "$(code -b $A $B/events/new)" 403
ok "faculty opens the form" "$(code -b $F $B/events/new)" 200
ok "admin opens the form" "$(code -b $AD $B/events/new)" 200
ok "faculty sees 'Create Event' on the list" "$(curl -s -b $F $B/events | grep -c 'href="/events/new"')" 1
ok "student does not see 'Create Event'" "$(curl -s -b $S $B/events | grep -c 'href="/events/new"')" 0
ok "student POST /events -> 403" "$(T=$(tok $S /account); code -b $S -X POST $B/events --data-urlencode "_csrf=$T" "${VALID[@]}")" 403

echo "== validation"
ok "missing CSRF token -> 403" "$(code -b $F -X POST $B/events "${VALID[@]}")" 403
ok "empty title -> 422" "$(create $F "${VALID[@]}" --data-urlencode 'title=' | cut -d' ' -f1)" 422
ok "start in the past -> 422" "$(create $F "${VALID[@]}" --data-urlencode 'starts_at=2020-01-01T10:00' | cut -d' ' -f1)" 422
ok "end before start -> 422" "$(create $F "${VALID[@]}" --data-urlencode 'ends_at=2030-05-10T09:00' | cut -d' ' -f1)" 422
ok "online event without link -> 422" "$(create $F "${VALID[@]}" --data-urlencode 'format=online' | cut -d' ' -f1)" 422
ok "javascript: link -> 422" "$(create $F "${VALID[@]}" --data-urlencode 'format=online' --data-urlencode 'online_url=javascript:alert(1)' | cut -d' ' -f1)" 422
ok "capacity 0 -> 422" "$(create $F "${VALID[@]}" --data-urlencode 'capacity=0' | cut -d' ' -f1)" 422
ok "unknown event type -> 422" "$(create $F "${VALID[@]}" --data-urlencode 'event_type=party' | cut -d' ' -f1)" 422
ok "error page keeps the typed title" "$(T=$(tok $F /events/new); curl -s -b $F -X POST $B/events --data-urlencode "_csrf=$T" "${VALID[@]}" --data-urlencode 'starts_at=bozuk' | grep -c 'value="Test Buluşması"')" 1

echo "== creating"
R=$(create $F "${VALID[@]}")
ok "valid event -> 302 to its page" "$(echo "$R" | grep -c '^302 .*/events/[0-9]*$')" 1
E1=$(echo "$R" | grep -o '[0-9]*$')
R=$(create $F --data-urlencode 'title=Çevrim İçi Atölye' --data-urlencode 'description=Kontenjanı bir kişi olan çevrim içi test atölyesi.' --data-urlencode 'event_type=workshop' --data-urlencode 'format=online' --data-urlencode 'online_url=https://meet.example.com/gizli-oda' --data-urlencode 'starts_at=2030-06-01T19:00' --data-urlencode 'capacity=1')
E2=$(echo "$R" | grep -o '[0-9]*$')
ok "online event with capacity created" "$(echo "$R" | cut -d' ' -f1)" 302
ok "new event is on the list" "$(curl -s $B/events | grep -c "href=\"/events/$E1\"")" 1
ok "organizer sees a success message" "$(curl -s -b $F $B/events/$E1 | grep -c 'Etkinlik yayınlandı')" 1
ok "time is shown as written (Istanbul time)" "$(curl -s $B/events/$E1 | grep -c '10 Mayıs 2030, Cuma · 18:30–21:00')" 2
ok "html in the title is escaped" "$(R=$(create $AD "${VALID[@]}" --data-urlencode 'title=<b>Kalın</b> Etkinlik'); curl -s $B/events/$(echo "$R" | grep -o '[0-9]*$') | grep -c '&lt;b&gt;Kalın&lt;/b&gt; Etkinlik')" 3

echo "== link privacy"
ok "guest does not see the online link" "$(curl -s $B/events/$E2 | grep -c 'gizli-oda')" 0
ok "signed-in non-attendee does not see the link" "$(curl -s -b $A $B/events/$E2 | grep -c 'gizli-oda')" 0
ok "organizer sees the link" "$(curl -s -b $F $B/events/$E2 | grep -c 'href="https://meet.example.com/gizli-oda"')" 1
ok "guest calendar file has no link" "$(curl -s $B/events/$E2/calendar.ics | unfold | grep -c 'gizli-oda')" 0

echo "== attending and capacity"
ok "guest sees 'sign in to attend'" "$(curl -s $B/events/$E2 | grep -c "/login?from=%2Fevents%2F$E2")" 1
ok "guest does not see attendee names" "$(curl -s $B/events/$E2 | grep -c 'class="attendee"')" 0
ok "student attends -> 302" "$(post $S /events/$E2/attend)" 302
ok "attendee count is 1" "$(count $S $E2)" 1
ok "student now sees the link" "$(curl -s -b $S $B/events/$E2 | grep -c 'href="https://meet.example.com/gizli-oda"')" 1
ok "attendee calendar file has the link" "$(curl -s -b $S $B/events/$E2/calendar.ics | unfold | grep -c '^LOCATION:https://meet.example.com/gizli-oda$')" 1
ok "attending twice does not duplicate" "$(post $S /events/$E2/attend >/dev/null; count $S $E2)" 1
ok "other members see the attendee's name" "$(curl -s -b $A $B/events/$E2 | grep -c 'Etkinlik Ogrenci')" 1
ok "event shows 'full' when capacity is reached" "$(curl -s -b $A $B/events/$E2 | grep -c 'disabled>Kontenjan doldu')" 1
ok "a second person cannot join a full event" "$(post $A /events/$E2/attend >/dev/null; count $A $E2)" 1
ok "'My events' lists the student's event" "$(curl -s -b $S "$B/events?mine=1" | grep -c "href=\"/events/$E2\"")" 1
ok "'My events' does not list other events" "$(curl -s -b $S "$B/events?mine=1" | grep -c "href=\"/events/$E1\"")" 0
ok "student leaves -> count 0" "$(post $S /events/$E2/leave >/dev/null; count $S $E2)" 0
ok "now the alumnus can join" "$(post $A /events/$E2/attend >/dev/null; count $A $E2)" 1
# Misafirin sayfasında form yok ("giriş yapın" bağlantısı var); doğrudan POST önce CSRF kontrolüne takılır
ok "guest POST attend is refused (403)" "$(code -X POST $B/events/$E2/attend)" 403

echo "== calendar file"
ICS=$(curl -s -D - $B/events/$E1/calendar.ics)
ok "calendar file content type" "$(echo "$ICS" | grep -ci '^content-type: text/calendar')" 1
ok "calendar file has an event" "$(echo "$ICS" | grep -c 'BEGIN:VEVENT')" 1
ok "start time converted to UTC (18:30 Istanbul = 15:30Z)" "$(echo "$ICS" | grep -c 'DTSTART:20300510T153000Z')" 1

echo "== managing"
ok "another faculty member cannot edit (403)" "$(code -b $F2 $B/events/$E1/edit)" 403
ok "student cannot delete (403)" "$(post $S /events/$E1/delete)" 403
ok "admin can open the edit form" "$(code -b $AD $B/events/$E1/edit)" 200
ok "edit form shows the start time" "$(curl -s -b $F $B/events/$E1/edit | grep -c 'value="2030-05-10T18:30"')" 1
# Kontenjanı 1 olan etkinliğe ikinci bir kayıt doğrudan eklenir: kontenjan 1'de bırakılamaz
db_exec "INSERT INTO event_attendees (event_id, user_id, created_at) SELECT $E2, id, '2030-01-01 00:00:00' FROM users WHERE email='ev.faculty2@example.com'"
T=$(tok $F /events/$E2/edit)
ok "capacity below attendee count -> 422" "$(code -b $F -X POST $B/events/$E2/edit --data-urlencode "_csrf=$T" --data-urlencode 'title=Çevrim İçi Atölye' --data-urlencode 'description=Kontenjanı bir kişi olan çevrim içi test atölyesi.' --data-urlencode 'event_type=workshop' --data-urlencode 'format=online' --data-urlencode 'online_url=https://meet.example.com/gizli-oda' --data-urlencode 'starts_at=2030-06-01T19:00' --data-urlencode 'capacity=1')" 422
ok "organizer edits the title" "$(T=$(tok $F /events/$E1/edit); code -b $F -X POST $B/events/$E1/edit --data-urlencode "_csrf=$T" "${VALID[@]}" --data-urlencode 'title=Güncellenmiş Buluşma')" 302
# <title>, h1, gezinme yolu ve yapılandırılmış veri (JSON-LD)
ok "new title is shown" "$(curl -s $B/events/$E1 | grep -c 'Güncellenmiş Buluşma')" 4
ok "organizer cancels the event" "$(post $F /events/$E1/cancel)" 302
ok "cancelled tag on the event page" "$(curl -s $B/events/$E1 | grep -c 'tag-danger">İptal edildi')" 1
ok "cannot attend a cancelled event" "$(post $A /events/$E1/attend >/dev/null; count $A $E1)" 0
ok "cancelled events are not on the home page" "$(curl -s $B/ | grep -c "href=\"/events/$E1\"")" 0
ok "organizer reactivates the event" "$(post $F /events/$E1/cancel >/dev/null; curl -s $B/events/$E1 | grep -c 'tag-danger">İptal edildi')" 0

echo "== started and past events"
db_exec "UPDATE events SET starts_at='2020-01-01 10:00:00', ends_at='2099-01-01 10:00:00' WHERE id=$E2"
ok "started event: sign-up closed" "$(curl -s -b $S $B/events/$E2 | grep -c 'kayıt kapandı')" 1
ok "started event: attend is refused" "$(post $S /events/$E2/attend >/dev/null; count $S $E2)" 2
ok "started event: leaving is refused" "$(post $A /events/$E2/leave >/dev/null; count $A $E2)" 2
db_exec "UPDATE events SET starts_at='2020-01-01 10:00:00', ends_at='2020-01-01 12:00:00' WHERE id=$E2"
ok "ended event is in 'Past Events'" "$(curl -s $B/events | sed -n '/pastTitle/,$p' | grep -c "href=\"/events/$E2\"")" 1
ok "ended event is not in upcoming" "$(curl -s $B/events | sed -n '/upcomingTitle/,/pastTitle/p' | grep -c "href=\"/events/$E2\"")" 0
ok "attendee sees 'You attended' on a past event" "$(curl -s -b $A $B/events | grep -c 'Katıldınız')" 1
ok "ended event cannot be edited (back to its page)" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $F $B/events/$E2/edit)" "$B/events/$E2"
ok "ended event has no edit button" "$(curl -s -b $F $B/events/$E2 | grep -c "/events/$E2/edit")" 0

echo "== deleting"
ok "organizer deletes the event" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $F -X POST $B/events/$E1/delete --data-urlencode "_csrf=$(tok $F /events/new)")" "$B/events"
ok "deleted event -> 404" "$(code $B/events/$E1)" 404

echo "== home page and English"
R=$(create $F "${VALID[@]}" --data-urlencode 'title=Ana Sayfa Etkinliği')
ok "home page shows upcoming events" "$(curl -s $B/ | grep -c 'id="eventsBandTitle"')" 1
EN=$D/een; curl -s -o /dev/null -c $EN "$B/events?lang=en"
ok "English list heading" "$(curl -s -b $EN $B/events | grep -c 'Upcoming Events')" 1
ok "English date format" "$(curl -s -b $EN $B/events | grep -c 'Friday, 10 May 2030')" 2

summary

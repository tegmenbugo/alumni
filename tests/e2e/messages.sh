#!/bin/bash
# Site içi mesajlaşma (Hafta 14): gönderme, okunmamış rozeti, gizlilik, doğrulama, XSS, spam sınırı
source "$(dirname "$0")/lib.sh"
D=$WORK_DIR; J='Content-Type: application/json'
reg() { curl -s -o /dev/null -X POST $B/api/auth/register -H "$J" -d "{\"name\":\"$1\",\"email\":\"$2\",\"password\":\"Guvenli2026!x\",\"password_confirm\":\"Guvenli2026!x\",\"graduationYear\":$([ "$3" = student ] && echo 2028 || echo 2020),\"department\":\"Iktisat\",\"role\":\"$3\"}"; }
login() { rm -f "$1"; curl -s -o /dev/null -c "$1" -X POST $B/api/auth/login -H "$J" -d "{\"email\":\"$2\",\"password\":\"Guvenli2026!x\"}"; }
uid() { curl -s -b "$1" $B/api/auth/me | python3 -c "import json,sys; d=json.load(sys.stdin); print((d.get('user') or d.get('data') or d)['id'])"; }
# send <çerez> <alıcı id> <metin> → HTTP durum kodu
send() { local T; T=$(tok "$1" "/messages/$2"); code -b "$1" -c "$1" -X POST "$B/messages/$2" --data-urlencode "_csrf=$T" --data-urlencode "body=$3"; }

reg "Mesaj Ogrenci" msg.student@example.com student
reg "Mesaj Mezun" msg.alumnus@example.com alumnus
reg "Mesaj Ucuncu" msg.third@example.com alumnus
reg "Mesaj Pasif" msg.passive@example.com alumnus
A=$D/ma; M=$D/mm; C=$D/mc; P=$D/mp
login $A msg.student@example.com; login $M msg.alumnus@example.com; login $C msg.third@example.com; login $P msg.passive@example.com
AID=$(uid $A); MID=$(uid $M); CID=$(uid $C); PID=$(uid $P)

echo "== guests"
ok "guest inbox redirects to login" "$(curl -s -o /dev/null -w '%{redirect_url}' $B/messages)" "$B/login?from=%2Fmessages"
ok "guest opening a conversation is sent to login first" "$(curl -s -o /dev/null -w '%{redirect_url}' $B/messages/$MID)" "$B/login?from=%2Fmessages%2F$MID"

echo "== sending"
ok "another member sees 'Send Message' on a profile" "$(curl -s -b $A $B/users/$MID | grep -c "href=\"/messages/$MID\"")" 1
ok "own profile has no 'Send Message' button" "$(curl -s -b $M $B/users/$MID | grep -c "href=\"/messages/$MID\"")" 0
ok "empty conversation shows a hint and a form" "$(curl -s -b $A $B/messages/$MID | grep -c 'henüz yazışmadınız\|name="body"')" 2
ok "send redirects back to the conversation" "$(T=$(tok $A /messages/$MID); curl -s -o /dev/null -w '%{redirect_url}' -b $A -X POST $B/messages/$MID --data-urlencode "_csrf=$T" --data-urlencode 'body=Merhaba, staj sürecinizi sorabilir miyim?')" "$B/messages/$MID#latest"
ok "missing CSRF token -> 403" "$(code -b $A -X POST $B/messages/$MID --data-urlencode 'body=csrf yok')" 403
ok "empty message -> 422" "$(send $A $MID '   ')" 422
ok "too long message -> 422" "$(send $A $MID "$(printf 'x%.0s' $(seq 1 2001))")" 422
ok "messaging yourself goes back to the inbox" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $A $B/messages/$AID)" "$B/messages"
ok "unknown user -> 404" "$(code -b $A $B/messages/999999)" 404
ok "non-numeric id -> 404" "$(code -b $A $B/messages/abc)" 404

echo "== unread badge and inbox"
ok "recipient sees 1 unread in the navbar" "$(curl -s -b $M $B/users | grep -o 'nav-msg-badge" aria-hidden="true">[0-9]*' | grep -o '[0-9]*$')" 1
ok "recipient's inbox lists the sender as unread" "$(curl -s -b $M $B/messages | grep -c "conv-item is-unread\" href=\"/messages/$AID\"")" 1
ok "recipient reads the message" "$(curl -s -b $M $B/messages/$AID | grep -c 'staj sürecinizi sorabilir miyim')" 1
ok "badge is gone after reading" "$(curl -s -b $M $B/users | grep -c 'class="nav-msg-badge"')" 0
ok "sender sees 'Read'" "$(curl -s -b $A $B/messages/$MID | grep -c 'Okundu')" 1
ok "reply works" "$(send $M $AID 'Tabii, memnuniyetle!')" 302
# Saat İstanbul saatiyle gösterilir (sunucu UTC'de); dakika dönümüne denk gelirse bir önceki dakika da kabul
SHOWN=$(curl -s -b $A $B/messages | grep -o 'conv-time">[0-9:]*' | head -1 | grep -o '[0-9:]*$')
NOW1=$(TZ=Europe/Istanbul date +%H:%M); NOW0=$(TZ=Europe/Istanbul date -d '-1 minute' +%H:%M 2>/dev/null || TZ=Europe/Istanbul date -v-1M +%H:%M)
ok "message time is shown in Istanbul time" "$([ "$SHOWN" = "$NOW1" ] || [ "$SHOWN" = "$NOW0" ] && echo yes || echo "$SHOWN (Istanbul $NOW1)")" yes
ok "sender's inbox shows the reply first" "$(curl -s -b $A $B/messages | grep -A1 'class="conv-snippet' | head -2 | grep -c 'Tabii')" 1

echo "== privacy and escaping"
ok "a third user cannot read someone else's conversation" "$(curl -s -b $C $B/messages/$MID | grep -c 'staj sürecinizi')" 0
ok "html in a message is escaped" "$(send $A $MID '<script>alert(1)</script><b>x</b>')" 302
TH=$(curl -s -b $M $B/messages/$AID)
ok "no raw script tag in the conversation" "$(echo "$TH" | grep -c '<script>alert(1)')" 0
ok "escaped text is shown" "$(echo "$TH" | grep -c '&lt;script&gt;alert(1)&lt;/script&gt;')" 1

echo "== inactive accounts"
db_exec "UPDATE users SET status = 'passive' WHERE id = $PID"
ok "cannot message an inactive account -> 403" "$(send $A $PID 'merhaba')" 403
ok "inactive account's conversation has no form" "$(curl -s -b $A $B/messages/$PID | grep -c 'name="body"')" 0

echo "== deleting an account removes its messages"
ok "third user writes to the alumnus" "$(send $C $MID 'Silinecek hesaptan mesaj')" 302
T=$(tok $C /account)
curl -s -o /dev/null -b $C -X POST $B/account/delete --data-urlencode "_csrf=$T" --data-urlencode 'delete_password=Guvenli2026!x' --data-urlencode 'confirm_delete=1'
ok "deleted user's conversation is gone from the inbox" "$(curl -s -b $M $B/messages | grep -c "href=\"/messages/$CID\"")" 0

echo "== spam limit"
FIRST429=""
for i in $(seq 1 25); do
    [ "$(send $A $MID "seri mesaj $i")" = "429" ] && { FIRST429=$i; break; }
done
# Bu kullanıcı daha önce 2 başarılı mesaj gönderdi: 18 mesaj daha gider, sonraki reddedilir
ok "21st message in 10 minutes is rejected (429)" "$FIRST429" 19
ok "rate limit message is shown" "$(T=$(tok $A /messages/$MID); curl -s -b $A -X POST $B/messages/$MID --data-urlencode "_csrf=$T" --data-urlencode 'body=bir tane daha' | grep -c 'çok fazla mesaj')" 1

summary

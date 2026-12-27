#!/usr/bin/env bash
# Test dymny Caffè Kavka: przechodzi główne ścieżki sklepu i zabezpieczenia na działającym Dockerze.
# Uruchomienie z katalogu projektu:  docker compose up -d --build && tools/smoke-test.sh
# Potrzebne: curl, grep, sed. Każde uruchomienie zakłada nowe konta testowe (*.test) i nowe zamówienia.
set -u
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a

BASE="http://127.0.0.1:${APP_PORT:-8080}"
MAIL="http://127.0.0.1:${MAILPIT_PORT:-8025}"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
PASS=0
FAIL=0
RUN=$(date +%s)

ok()   { echo "  OK    $1"; PASS=$((PASS + 1)); }
bad()  { echo "  BŁĄD  $1"; FAIL=$((FAIL + 1)); }
expect() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (jest: '$2', oczekiwano: '$3')"; fi; }
contains() { if grep -q -- "$3" "$2"; then ok "$1"; else bad "$1 (brak: '$3')"; fi; }
starts() { case "$2" in "$3"*) ok "$1" ;; *) bad "$1 (jest: '$2', oczekiwano początku: '$3')" ;; esac; }
lacks() { if grep -q -- "$3" "$2"; then bad "$1 (jest: '$3')"; else ok "$1"; fi; }
section() { echo; echo "== $1"; }

sql() { docker compose exec -T db mariadb -N -B -u"$DB_USER" -p"$DB_PASSWORD" "$DB_NAME" -e "$1"; }

# Żądania z osobnym plikiem ciasteczek dla każdej "przeglądarki" ($1).
page() { curl -s -b "$TMP/$1" -c "$TMP/$1" -o "$TMP/page.html" -w '%{http_code}' "$BASE$2"; }
token() { page "$1" "${2:-/}" >/dev/null; grep -o 'name="csrf" value="[a-f0-9]*"' "$TMP/page.html" | head -1 | sed 's/.*value="//; s/"$//'; }
# POST formularza: wypisuje "kod adres_przekierowania", treść odpowiedzi zostaje w $TMP/page.html.
send() {
    local jar=$1 path=$2
    shift 2
    curl -s -b "$TMP/$jar" -c "$TMP/$jar" -o "$TMP/page.html" -w '%{http_code} %{redirect_url}' "$@" "$BASE$path"
}
post() { local jar=$1 path=$2; shift 2; send "$jar" "$path" --data-urlencode "csrf=$(token "$jar" "$path")" "$@"; }
login() { post "$1" /logowanie --data-urlencode "email=$2" --data-urlencode "password=$3"; }
# Komunikat jednorazowy pokazany po przekierowaniu.
flash_after() { page "$1" "${2:-/}" >/dev/null; grep -o 'class="flash[^"]*">[^<]*' "$TMP/page.html" | sed 's/.*">//'; }
mail_text() {
    local id
    id=$(curl -s "$MAIL/api/v1/search?query=$(printf 'to:%s' "$1")" | grep -o '"ID":"[^"]*"' | head -1 | sed 's/"ID":"//; s/"//')
    [ -n "$id" ] && curl -s "$MAIL/api/v1/message/$id"
}
stock() { sql "SELECT stock FROM products WHERE id = $1"; }
# Wartość pola ukrytego z ostatnio pobranej strony, np. podsumowania zamówienia.
hidden() { grep -o "name=\"$1\" value=\"[^\"]*\"" "$TMP/page.html" | head -1 | sed 's/.*value="//; s/"$//'; }
# Zamówienie Anny w dwóch krokach, jak w przeglądarce: open_order wyświetla formularz i zapamiętuje jego pola
# ukryte, send_order wysyła go później (w międzyczasie test może zmienić bazę).
open_order() { page anna /zamow >/dev/null; CSRF=$(hidden csrf); SUMMARY=$(hidden summary); }
send_order() {
    send anna /zamow --data-urlencode "csrf=$CSRF" --data-urlencode "summary=$SUMMARY" --data-urlencode "first_name=Anna" \
        --data-urlencode "last_name=Próbna" --data-urlencode "street=ul. Testowa 1" --data-urlencode "postal_code=00-950" \
        --data-urlencode "city=Warszawa" "$@"
}
sid() { grep kavka_sesja "$TMP/$1" | awk '{print $7}'; }

# Najmniejszy poprawny PNG (1x1 piksel) do testów zdjęć produktu.
printf 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' | base64 -d > "$TMP/kawa.png"

section "1. Składnia PHP (php -l w kontenerze)"
echo "  $(docker compose exec -T app php -r 'echo "PHP ", PHP_VERSION;')"
LINT=$(docker compose exec -T app sh -c 'find /var/www/html -name "*.php" -print0 | xargs -0 -n1 php -l' 2>&1)
FILES=$(echo "$LINT" | grep -c '^No syntax errors')
ERRORS=$(echo "$LINT" | grep -vc '^No syntax errors')
expect "php -l: $FILES plików bez błędów, błędnych" "$ERRORS" "0"

section "2. Rejestracja, aktywacja mailem, logowanie"
EMAIL="anna-$RUN@kavka.test"
PASSWORD="haslo-testowe-1"
R=$(post anna /rejestracja --data-urlencode "email=$EMAIL" --data-urlencode "first_name=Anna" --data-urlencode "last_name=Próbna" \
    --data-urlencode "phone=" --data-urlencode "street=" --data-urlencode "postal_code=" --data-urlencode "city=" \
    --data-urlencode "password=$PASSWORD" --data-urlencode "password2=$PASSWORD")
expect "rejestracja kończy się przekierowaniem 303 do logowania" "$R" "303 $BASE/logowanie"
R=$(post anna /rejestracja --data-urlencode "email=zly-adres" --data-urlencode "first_name=A1" --data-urlencode "last_name=X" \
    --data-urlencode "phone=123 456 7" --data-urlencode "postal_code=12345" --data-urlencode "password=krotkie" --data-urlencode "password2=inne")
expect "błędny formularz rejestracji wraca z kodem 200 (bez zapisu)" "${R%% *}" "200"
contains "walidacja: kod pocztowy w formacie 00-000" "$TMP/page.html" "Kod pocztowy w formacie 00-000"
contains "walidacja: telefon z 7 cyframi odrzucony" "$TMP/page.html" "Telefon: 9 do 15 cyfr"
R=$(post anna /rejestracja --data-urlencode "email=nul-$RUN@kavka.test" --data-urlencode "first_name=Anna" --data-urlencode "last_name=Próbna" \
    --data "password=haslo-z-nul%00-1" --data "password2=haslo-z-nul%00-1")
expect "hasło ze znakiem NUL: formularz wraca (200), a nie błąd serwera" "${R%% *}" "200"
contains "...z komunikatem o złym haśle" "$TMP/page.html" "Hasło musi mieć co najmniej 10 znaków"
login anna "$EMAIL" "$PASSWORD" >/dev/null
contains "nieaktywne konto nie loguje się, komunikat każe sprawdzić pocztę" "$TMP/page.html" "kliknij link z maila aktywacyjnego"
sleep 1
LINK=$(mail_text "$EMAIL" | grep -o 'http://[^" \\]*aktywacja?token=[a-f0-9]*' | head -1)
if [ -n "$LINK" ]; then ok "mail aktywacyjny w Mailpicie: ${LINK%%token=*}token=…"; else bad "brak maila aktywacyjnego"; fi
TOKEN=${LINK##*token=}
TOKEN_HASH=$(sql "SELECT activation_token_hash FROM users WHERE email = '$EMAIL'")
if [ "$TOKEN_HASH" != "$TOKEN" ] && [ ${#TOKEN_HASH} -eq 64 ]; then ok "w bazie jest skrót tokenu (64 znaki), nie sam token"; else bad "token w bazie"; fi
expect "link z maila otwiera stronę z przyciskiem (GET niczego nie zmienia)" "$(page anna "/aktywacja?token=$TOKEN")" "200"
expect "po samym GET konto dalej nieaktywne" "$(sql "SELECT is_active FROM users WHERE email = '$EMAIL'")" "0"
R=$(post anna /aktywacja --data-urlencode "token=$TOKEN")
expect "aktywacja (POST) przekierowuje do logowania" "$R" "303 $BASE/logowanie"
expect "komunikat po aktywacji" "$(flash_after anna /logowanie)" "Konto aktywne. Możesz się zalogować."
R=$(post anna /aktywacja --data-urlencode "token=$TOKEN")
expect "drugie użycie tego samego linku nie działa" "$(flash_after anna /logowanie)" "Link aktywacyjny jest nieprawidłowy, wygasł albo został już użyty."
R=$(login anna "$EMAIL" "$PASSWORD")
expect "logowanie po aktywacji: 303" "${R%% *}" "303"
page anna /konto >/dev/null
contains "zalogowany widzi swoje konto" "$TMP/page.html" "Zalogowano jako $EMAIL"
# Telefon w dowolnym zapisie: zapis z konta, w bazie postać oczyszczona. NB to twarda spacja (U+00A0), NNB wąska (U+202F).
NB=$(printf '\302\240')
NNB=$(printf '\342\200\257')
save_phone() {
    post anna /konto --data-urlencode "action=profile" --data-urlencode "first_name=Anna" --data-urlencode "last_name=Próbna" \
        --data-urlencode "phone=$1" >/dev/null
    sql "SELECT phone FROM users WHERE email = '$EMAIL'"
}
expect "telefon z twardymi spacjami zapisany jako +48600100200" "$(save_phone "+48${NB}600${NNB}100${NB}200")" "+48600100200"
expect "telefon z myślnikami zapisany jako 600100200" "$(save_phone "600-100-200")" "600100200"
expect "telefon z nawiasami zapisany jako +48611234567" "$(save_phone "(+48) 61 123 45 67")" "+48611234567"
expect "zapis niemiecki +49 (0)151 12345678 zapisany jako +4915112345678" "$(save_phone "+49 (0)151 12345678")" "+4915112345678"
expect "0048 600 100 200 zapisany jako +48600100200" "$(save_phone "0048 600 100 200")" "+48600100200"
page anna /konto >/dev/null
contains "...formularz konta pokazuje postać oczyszczoną" "$TMP/page.html" 'value="+48600100200"'
expect "telefon z 7 cyframi (600-100-2) odrzucony, w bazie bez zmian" "$(save_phone "600-100-2")" "+48600100200"
contains "...z komunikatem o telefonie" "$TMP/page.html" "Telefon: 9 do 15 cyfr, np. +48 600 100 200."

section "3. Koszyk i zamówienie w transakcji"
S2=$(stock 2)
S4=$(stock 4)
R=$(post anna /koszyk --data-urlencode "action=add" --data-urlencode "id=2" --data-urlencode "qty=2")
expect "dodanie do koszyka: 303" "${R%% *}" "303"
R=$(post anna /koszyk --data-urlencode "action=add" --data-urlencode "id=8" --data-urlencode "qty=1")
starts "wyprzedany produkt nie trafia do koszyka" "$(flash_after anna /koszyk)" "Nie można dodać: produkt jest niedostępny"
R=$(post anna /koszyk --data-urlencode "action=add" --data-urlencode "id=2" --data-urlencode "qty=-5")
starts "ujemna ilość odrzucona" "$(flash_after anna /koszyk)" "Nie można dodać:"
open_order
contains "podsumowanie zamówienia wymienia produkty z ilością i ceną" "$TMP/page.html" "Przemiana: 2 × 62,00 zł"
R=$(send_order --data-urlencode "total_gr=1")
ORDER=${R##*id=}
expect "zamówienie zapisane, przekierowanie do szczegółów" "${R%%\?*}" "303 $BASE/zamowienie"
expect "stan produktu 2 zmniejszony o 2" "$(stock 2)" "$((S2 - 2))"
expect "suma liczona z cen w bazie (2 × 62,00 zł), pole total_gr z formularza zignorowane" "$(sql "SELECT total_gr FROM orders WHERE id = $ORDER")" "12400"
sleep 1
if mail_text "$EMAIL" | grep -q "Zamówienie nr $ORDER przyjęte"; then ok "mail z potwierdzeniem zamówienia"; else bad "brak maila z potwierdzeniem"; fi
ORDERS_BEFORE=$(sql "SELECT COUNT(*) FROM orders")
post anna /koszyk --data-urlencode "action=add" --data-urlencode "id=4" --data-urlencode "qty=1" >/dev/null
post anna /koszyk --data-urlencode "action=add" --data-urlencode "id=2" --data-urlencode "qty=1" >/dev/null
open_order
sql "UPDATE products SET stock = 0 WHERE id = 2"   # ktoś inny wykupił towar w międzyczasie
R=$(send_order)
expect "zamówienie ponad stan wraca do koszyka" "$R" "303 $BASE/koszyk"
starts "komunikat o braku towaru" "$(flash_after anna /koszyk)" "Zabrakło towaru: Przemiana."
expect "brak częściowego zapisu: liczba zamówień bez zmian" "$(sql "SELECT COUNT(*) FROM orders")" "$ORDERS_BEFORE"
expect "brak częściowego zapisu: stan produktu 4 (pierwsza pozycja) wycofany" "$(stock 4)" "$S4"
sql "UPDATE products SET stock = $((S2 - 2)) WHERE id = 2"
open_order
sql "UPDATE products SET price_gr = price_gr + 100 WHERE id = 4"   # cena zmieniła się po wyświetleniu podsumowania
R=$(send_order)
sql "UPDATE products SET price_gr = price_gr - 100 WHERE id = 4"
expect "zmiana ceny po podsumowaniu: formularz wraca (200) bez zapisu" "${R%% *}" "200"
contains "...z komunikatem o zmianie" "$TMP/page.html" "Ceny lub koszyk zmieniły się, sprawdź podsumowanie."
expect "...i liczba zamówień bez zmian" "$(sql "SELECT COUNT(*) FROM orders")" "$ORDERS_BEFORE"
open_order
sql "UPDATE products SET is_visible = 0 WHERE id = 4"   # sprzedawca ukrył produkt, który leży w koszyku
R=$(send_order)
expect "ukryty produkt w koszyku: zamówienie niezłożone, formularz wraca (200)" "${R%% *}" "200"
contains "...z komunikatem, że produkt nie jest już dostępny" "$TMP/page.html" "Nie wszystkie produkty z koszyka są jeszcze dostępne."
lacks "...a produktu nie ma już w podsumowaniu" "$TMP/page.html" "Ameryka:"
expect "...i liczba zamówień bez zmian" "$(sql "SELECT COUNT(*) FROM orders")" "$ORDERS_BEFORE"
contains "licznik koszyka liczy tylko dostępne produkty" "$TMP/page.html" "Koszyk (1)"
sql "UPDATE products SET is_visible = 1 WHERE id = 4"

section "4. Sprzedawca: status zamówienia, mail, anulowanie"
login sprzedawca sprzedawca@kavka.test sprzedawca-kavka-1 >/dev/null
expect "sprzedawca widzi panel zamówień" "$(page sprzedawca /panel/zamowienia)" "200"
R=$(post sprzedawca "/panel/zamowienie?id=$ORDER" --data-urlencode "status=w realizacji")
expect "zmiana statusu na w realizacji: 303" "${R%% *}" "303"
sleep 1
if mail_text "$EMAIL" | grep -q "ma nowy status: w realizacji"; then ok "mail do klienta o zmianie statusu"; else bad "brak maila o zmianie statusu"; fi
R=$(post sprzedawca "/panel/zamowienie?id=$ORDER" --data-urlencode "status=nieistniejący")
expect "status spoza białej listy odrzucony" "$(sql "SELECT status FROM orders WHERE id = $ORDER")" "w realizacji"
post sprzedawca "/panel/zamowienie?id=$ORDER" --data-urlencode "status=przyjęte" >/dev/null
expect "status nie wraca do wcześniejszego etapu" "$(sql "SELECT status FROM orders WHERE id = $ORDER")" "w realizacji"
page sprzedawca "/panel/zamowienie?id=$ORDER" >/dev/null
lacks "...i lista wyboru go nie proponuje" "$TMP/page.html" 'option value="przyjęte"'
post sprzedawca "/panel/zamowienie?id=$ORDER" --data-urlencode "status=anulowane" >/dev/null
expect "anulowanie przed wysłaniem zwraca towar na stan" "$(stock 2)" "$S2"
post sprzedawca "/panel/zamowienie?id=$ORDER" --data-urlencode "status=przyjęte" >/dev/null
expect "status anulowane jest końcowy" "$(sql "SELECT status FROM orders WHERE id = $ORDER")" "anulowane"
post sprzedawca "/panel/zamowienie?id=$ORDER" --data-urlencode "status=anulowane" >/dev/null
expect "ponowne anulowanie nie zwraca towaru drugi raz" "$(stock 2)" "$S2"
# Zamówienie nr 2 z danych testowych jest wysłane (Przemiana i filtry): anulowanie ma zostać odrzucone.
S8=$(stock 8)
S2=$(stock 2)
R=$(post sprzedawca "/panel/zamowienie?id=2" --data-urlencode "status=anulowane")
expect "wysłanego zamówienia nie da się anulować" "$(sql "SELECT status FROM orders WHERE id = 2")" "wysłane"
expect "...i stan magazynu się nie zmienia" "$(stock 2) $(stock 8)" "$S2 $S8"

section "4b. Sprzedawca: edycja produktu nie nadpisuje stanu zmienionego w międzyczasie"
R=$(post sprzedawca /panel/produkt --data-urlencode "action=save" --data-urlencode "name=Stan testowy" --data-urlencode "type=akcesoria" \
    --data-urlencode "price=5" --data-urlencode "stock=10" --data-urlencode "origin=" --data-urlencode "description=")
STOCK_ID=${R##*id=}
page sprzedawca "/panel/produkt?id=$STOCK_ID" >/dev/null
CSRF=$(hidden csrf)
SEEN=$(hidden stock_seen)
sql "UPDATE products SET stock = 8 WHERE id = $STOCK_ID"   # w tym czasie klient kupił 2 sztuki
R=$(send sprzedawca "/panel/produkt?id=$STOCK_ID" --data-urlencode "csrf=$CSRF" --data-urlencode "stock_seen=$SEEN" \
    --data-urlencode "action=save" --data-urlencode "name=Stan testowy" --data-urlencode "type=akcesoria" --data-urlencode "price=5" \
    --data-urlencode "stock=10" --data-urlencode "origin=" --data-urlencode "description=Poprawiony opis")
expect "zapis formularza otwartego przy starym stanie odrzucony" "$(flash_after sprzedawca "/panel/produkt?id=$STOCK_ID")" "Stan zmienił się w międzyczasie, sprawdź i zapisz ponownie."
expect "...stan w bazie nie nadpisany, opis bez zmian" "$(sql "SELECT stock, description FROM products WHERE id = $STOCK_ID" | tr '\t' ' ')" "8 "
UPLOADS=$(ls public/uploads | wc -l)
send sprzedawca "/panel/produkt?id=$STOCK_ID" --form-string "csrf=$CSRF" --form-string "stock_seen=$SEEN" --form-string "action=save" \
    --form-string "name=Stan testowy" --form-string "type=akcesoria" --form-string "price=5" --form-string "stock=10" \
    -F "image=@$TMP/kawa.png" >/dev/null
expect "...nowe zdjęcie z odrzuconego zapisu usunięte z uploads/" "$(ls public/uploads | wc -l)" "$UPLOADS"
expect "...a produkt bez zdjęcia" "$(sql "SELECT image IS NULL FROM products WHERE id = $STOCK_ID")" "1"
page sprzedawca "/panel/produkt?id=$STOCK_ID" >/dev/null
R=$(send sprzedawca "/panel/produkt?id=$STOCK_ID" --data-urlencode "csrf=$(hidden csrf)" --data-urlencode "stock_seen=$(hidden stock_seen)" \
    --data-urlencode "action=save" --data-urlencode "name=Stan testowy" --data-urlencode "type=akcesoria" --data-urlencode "price=5" \
    --data-urlencode "stock=8" --data-urlencode "origin=" --data-urlencode "description=")
expect "zapis z aktualnym stanem przechodzi, także bez żadnej zmiany" "$R" "303 $BASE/panel/produkt?id=$STOCK_ID"
expect "...z komunikatem o zapisie" "$(flash_after sprzedawca "/panel/produkt?id=$STOCK_ID")" "Produkt zapisany."
post sprzedawca "/panel/produkt?id=$STOCK_ID" --data-urlencode "action=delete" >/dev/null

section "5. Administrator: użytkownicy"
login admin admin@kavka.test admin-kavka-1 >/dev/null
NEW="nowy-$RUN@kavka.test"
R=$(post admin /admin/uzytkownik --data-urlencode "action=save" --data-urlencode "email=$NEW" --data-urlencode "role=klient" \
    --data-urlencode "first_name=Karol" --data-urlencode "last_name=Nowy" --data-urlencode "is_active=1" \
    --data-urlencode "phone=+48 (61) 123.45.67" --data-urlencode "password=haslo-nowego-1" --data-urlencode "password2=haslo-nowego-1")
NEW_ID=${R##*id=}
expect "admin dodaje użytkownika" "$(sql "SELECT role, is_active FROM users WHERE email = '$NEW'" | tr '\t' ' ')" "klient 1"
expect "...telefon z nawiasami i kropkami zapisany jako +48611234567" "$(sql "SELECT phone FROM users WHERE email = '$NEW'")" "+48611234567"
NEW_HASH=$(sql "SELECT password_hash FROM users WHERE id = $NEW_ID")
post admin "/admin/uzytkownik?id=$NEW_ID" --data-urlencode "action=save" --data-urlencode "email=$NEW" --data-urlencode "role=sprzedawca" \
    --data-urlencode "first_name=Karol" --data-urlencode "last_name=Zmieniony" --data-urlencode "password=" --data-urlencode "password2=" >/dev/null
expect "edycja roli i danych, odznaczone pole = dezaktywacja" "$(sql "SELECT role, last_name, is_active FROM users WHERE id = $NEW_ID" | tr '\t' ' ')" "sprzedawca Zmieniony 0"
expect "...puste pole hasła zostawia dotychczasowe hasło" "$(sql "SELECT password_hash FROM users WHERE id = $NEW_ID")" "$NEW_HASH"
post admin "/admin/uzytkownik?id=$NEW_ID" --data-urlencode "action=save" --data-urlencode "email=$NEW" --data-urlencode "role=klient" \
    --data-urlencode "first_name=Karol" --data-urlencode "last_name=Nowy" --data-urlencode "is_active=1" \
    --data-urlencode "password=inne-haslo-nowego" --data-urlencode "password2=inne-haslo-nowego" >/dev/null
R=$(login nowy "$NEW" "inne-haslo-nowego")
expect "admin ustawia hasło innemu użytkownikowi, nowe hasło działa" "${R%% *}" "303"
post admin "/admin/uzytkownik?id=$NEW_ID" --data-urlencode "action=delete" >/dev/null
expect "użytkownik bez zamówień usunięty" "$(sql "SELECT COUNT(*) FROM users WHERE id = $NEW_ID")" "0"
ANNA_ID=$(sql "SELECT id FROM users WHERE email = '$EMAIL'")
post admin "/admin/uzytkownik?id=$ANNA_ID" --data-urlencode "action=delete" >/dev/null
expect "użytkownik z zamówieniami tylko dezaktywowany" "$(sql "SELECT is_active FROM users WHERE id = $ANNA_ID")" "0"
R=$(post admin "/admin/uzytkownik?id=3" --data-urlencode "action=delete")
expect "admin nie usunie siebie" "$(flash_after admin "/admin/uzytkownik?id=3")" "Nie możesz usunąć własnego konta."
post admin "/admin/uzytkownik?id=3" --data-urlencode "action=save" --data-urlencode "email=admin@kavka.test" --data-urlencode "role=klient" \
    --data-urlencode "first_name=Karol" --data-urlencode "last_name=Rossmann" --data-urlencode "is_active=1" >/dev/null
expect "admin nie zdegraduje siebie" "$(sql "SELECT role FROM users WHERE id = 3")" "admin"
page admin "/admin/uzytkownik?id=3" >/dev/null
lacks "edycja własnego konta bez pól hasła" "$TMP/page.html" 'name="password"'
contains "...tylko z odnośnikiem do strony Konto" "$TMP/page.html" 'href="/konto">Konto</a>, podając obecne'
ADMIN_HASH=$(sql "SELECT password_hash FROM users WHERE id = 3")
post admin "/admin/uzytkownik?id=3" --data-urlencode "action=save" --data-urlencode "email=admin@kavka.test" --data-urlencode "role=admin" \
    --data-urlencode "first_name=Karol" --data-urlencode "last_name=Rossmann" --data-urlencode "is_active=1" \
    --data-urlencode "password=nowe-haslo-admina" --data-urlencode "password2=nowe-haslo-admina" >/dev/null
contains "hasło przesłane do własnego konta odrzucone z komunikatem" "$TMP/page.html" "Własne hasło zmienisz na stronie „Konto”"
expect "...i skrót hasła admina bez zmian" "$(sql "SELECT password_hash FROM users WHERE id = 3")" "$ADMIN_HASH"

section "6. Kontrola dostępu"
login klient klient@kavka.test klient-kavka-1 >/dev/null
expect "klient na stronie panelu sprzedawcy dostaje 403" "$(page klient /panel/zamowienia)" "403"
contains "strona 403 w duchu „Przed Prawem”" "$TMP/page.html" "odźwierny"
expect "klient na stronie administratora dostaje 403" "$(page klient /admin/uzytkownicy)" "403"
R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE/panel/zamowienia")
expect "gość przekierowany do logowania" "$R" "303 $BASE/logowanie"
expect "klient widzi własne zamówienie" "$(page klient /zamowienie?id=1)" "200"
expect "cudze zamówienie niedostępne (404)" "$(page klient "/zamowienie?id=$ORDER")" "404"
contains "strona 404 w duchu „Przemiany”" "$TMP/page.html" "Pewnego ranka"

section "7. CSRF, SQL injection, XSS, upload"
R=$(send klient /konto --data-urlencode "action=profile" --data-urlencode "first_name=Hacker" --data-urlencode "last_name=Bez")
expect "POST bez tokenu CSRF odrzucony (403)" "${R%% *}" "403"
R=$(send klient /konto --data-urlencode "csrf=0000" --data-urlencode "action=profile" --data-urlencode "first_name=Hacker" --data-urlencode "last_name=Bez")
expect "POST ze złym tokenem CSRF odrzucony (403)" "${R%% *}" "403"
expect "dane nie zmienione" "$(sql "SELECT first_name FROM users WHERE id = 1")" "Józef"
expect "wylogowanie przez GET nie działa (404)" "$(page klient /wyloguj)" "404"
expect "...i sesja trwa" "$(page klient /konto)" "200"
expect "wyszukiwanie ' OR 1=1 -- bez błędu" "$(page gosc "/katalog?q=%27%20OR%201%3D1%20--%20")" "200"
expect "...i bez dodatkowych wyników" "$(grep -c 'class="card"' "$TMP/page.html")" "0"
page gosc "/katalog?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E" >/dev/null
contains "<script> z adresu wyświetlony jako tekst" "$TMP/page.html" "&lt;script&gt;alert(1)&lt;/script&gt;"
lacks "...a nie jako znacznik" "$TMP/page.html" "<script>alert"
R=$(post sprzedawca /panel/produkt --data-urlencode "action=save" --data-urlencode "name=<script>alert(1)</script> Kawa" \
    --data-urlencode "type=kawa" --data-urlencode "price=10,00" --data-urlencode "stock=1" --data-urlencode "origin=" --data-urlencode "description=")
XSS_ID=${R##*id=}
page sprzedawca /panel/produkty >/dev/null
contains "<script> w nazwie produktu wyświetlony jako tekst" "$TMP/page.html" "&lt;script&gt;alert(1)&lt;/script&gt; Kawa"
post sprzedawca "/panel/produkt?id=$XSS_ID" --data-urlencode "action=delete" >/dev/null
printf '<?php echo "WYKONANO"; ?>' > "$TMP/zdjecie.jpg"
send sprzedawca /panel/produkt --form-string "csrf=$(token sprzedawca /panel/produkt)" --form-string "action=save" \
    --form-string "name=Podrzutek" --form-string "type=kawa" --form-string "price=10" --form-string "stock=1" \
    -F "image=@$TMP/zdjecie.jpg;type=image/jpeg" >/dev/null
contains "plik .php przemianowany na .jpg odrzucony" "$TMP/page.html" "Zdjęcie musi być plikiem JPG, PNG albo WebP"
expect "...i produkt nie został zapisany" "$(sql "SELECT COUNT(*) FROM products WHERE name = 'Podrzutek'")" "0"
R=$(send sprzedawca /panel/produkt --form-string "csrf=$(token sprzedawca /panel/produkt)" --form-string "action=save" \
    --form-string "name=Zdjęcie testowe" --form-string "type=akcesoria" --form-string "price=1" --form-string "stock=1" \
    --form-string "is_visible=0" -F "image=@$TMP/kawa.png;filename=moje zdjęcie.png")
IMG_ID=${R##*id=}
IMG=$(sql "SELECT image FROM products WHERE id = $IMG_ID")
if echo "$IMG" | grep -qE '^[a-f0-9]{32}\.png$'; then ok "poprawny PNG zapisany pod losową nazwą ($IMG)"; else bad "PNG nie zapisany ($IMG)"; fi
expect "zdjęcie dostępne pod /uploads/" "$(curl -s -o /dev/null -w '%{http_code} %{content_type}' "$BASE/uploads/$IMG")" "200 image/png"
post sprzedawca "/panel/produkt?id=$IMG_ID" --data-urlencode "action=delete" >/dev/null
if [ ! -e "public/uploads/$IMG" ]; then ok "usunięcie produktu kasuje plik zdjęcia"; else bad "plik zdjęcia został"; fi
printf '<?php echo "WYKONANO";' > public/uploads/proba.php
R=$(curl -s "$BASE/uploads/proba.php")
rm -f public/uploads/proba.php
if echo "$R" | grep -q "WYKONANO"; then bad "skrypt w uploads się wykonał"; else ok "skrypt .php w uploads nie wykonuje się"; fi
expect "katalog uploads nie jest listowany" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/uploads/")" "403"

section "8. Blokada po 5 błędnych hasłach"
LOCK="blokada-$RUN@kavka.test"
post admin /admin/uzytkownik --data-urlencode "action=save" --data-urlencode "email=$LOCK" --data-urlencode "role=klient" \
    --data-urlencode "first_name=Ewa" --data-urlencode "last_name=Zamkowa" --data-urlencode "is_active=1" \
    --data-urlencode "password=dobre-haslo-1" --data-urlencode "password2=dobre-haslo-1" >/dev/null
for i in 1 2 3 4 5; do login lock "$LOCK" "zle-haslo-$i" >/dev/null; done
contains "ten sam komunikat dla złego hasła" "$TMP/page.html" "Nieprawidłowy e-mail lub hasło."
login gosc2 "nie-ma-takiego-$RUN@kavka.test" "cokolwiek-1" >/dev/null
contains "...i dla nieistniejącego e-maila" "$TMP/page.html" "Nieprawidłowy e-mail lub hasło."
expect "piąta błędna próba zakłada blokadę" "$(sql "SELECT locked_until > NOW() FROM users WHERE email = '$LOCK'")" "1"
R=$(login lock "$LOCK" "dobre-haslo-1")
expect "zablokowane konto nie loguje się nawet dobrym hasłem" "${R%% *}" "200"

section "8b. Sesja: nowy identyfikator po zalogowaniu, wygaśnięcie po 30 minutach"
OLD_CSRF=$(token stara /logowanie)
BEFORE=$(sid stara)
login stara klient@kavka.test klient-kavka-1 >/dev/null
AFTER=$(sid stara)
if [ -n "$AFTER" ] && [ "$BEFORE" != "$AFTER" ]; then ok "po zalogowaniu sesja ma nowy identyfikator"; else bad "identyfikator sesji bez zmian"; fi
R=$(send stara /koszyk --data-urlencode "csrf=$OLD_CSRF" --data-urlencode "action=remove" --data-urlencode "id=0")
expect "token CSRF sprzed logowania już nie działa (403)" "${R%% *}" "403"
expect "zalogowany na stronie logowania przekierowany do konta" "$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$TMP/stara" "$BASE/logowanie")" "303 $BASE/konto"
# Cofamy zegar ostatniej aktywności w pliku sesji, zamiast czekać pół godziny.
docker compose exec -T app sed -i 's/last_activity|i:[0-9]*;/last_activity|i:1000;/' "/tmp/sess_$AFTER"
R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$TMP/stara" -c "$TMP/stara" "$BASE/konto")
expect "po 30 minutach bezczynności konto wymaga ponownego logowania" "$R" "303 $BASE/logowanie"

section "9. Nagłówki bezpieczeństwa"
curl -sI "$BASE/" > "$TMP/headers.txt"
contains "Content-Security-Policy z frame-ancestors 'none'" "$TMP/headers.txt" "frame-ancestors 'none'"
lacks "CSP bez unsafe-inline" "$TMP/headers.txt" "unsafe-inline"
contains "X-Content-Type-Options: nosniff" "$TMP/headers.txt" "X-Content-Type-Options: nosniff"
contains "Referrer-Policy" "$TMP/headers.txt" "Referrer-Policy: same-origin"
contains "ciasteczko sesji HttpOnly i SameSite=Lax" "$TMP/headers.txt" "HttpOnly; SameSite=Lax"
lacks "bez X-Powered-By (wersja PHP ukryta)" "$TMP/headers.txt" "X-Powered-By"
grep -E '^(Content-Security-Policy|X-Content-Type-Options|Referrer-Policy|Set-Cookie)' "$TMP/headers.txt" | sed 's/^/        /'

section "10. Liczba linii kodu"
LINES=$(find . -name '*.php' -not -path './lib/*' -print0 | xargs -0 cat | grep -cvE '^\s*($|//|#|/\*|\*)')
if [ "$LINES" -le 1122 ]; then ok "linie kodu PHP poza lib/: $LINES (sufit 1122)"; else bad "linie kodu: $LINES > 1122"; fi

echo
echo "Wynik: $PASS OK, $FAIL błędów."
[ "$FAIL" -eq 0 ]

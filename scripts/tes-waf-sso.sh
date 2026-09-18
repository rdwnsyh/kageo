#!/usr/bin/env bash
#
# Tes apakah WAF gateway ESDM menahan callback SSO KaGeo.
#
# Latar belakang: Keycloak menambahkan `iss=https://...` ke URL callback.
# WAF di depan ngembangin.esdm.go.id menahan (tanpa respons) request ke
# /kageo/... yang parameternya berisi `https://`, sehingga login SSO
# menggantung. Lihat docs/sso-keycloak.md.
#
# Pemakaian:
#   bash scripts/tes-waf-sso.sh                  # dari server atau laptop (VPN)
#   BASE=https://host.lain bash scripts/tes-waf-sso.sh
#   TIMEOUT=10 bash scripts/tes-waf-sso.sh
#
# Tes aman: state palsu tidak cocok dengan session mana pun, jadi KaGeo
# hanya membalas redirect ke /login tanpa menghubungi Keycloak.

set -u

BASE="${BASE:-https://ngembangin.esdm.go.id}"
HOST="$(echo "$BASE" | sed -E 's#^https?://([^/:]+).*#\1#')"
TIMEOUT="${TIMEOUT:-15}"
LOG="${LOG:-/var/log/nginx/access.log}"
TAG="ujiwaf$(date +%s)"
ISS='https%3A%2F%2Fngembangin.esdm.go.id%2Frealms%2Fdev'

if [ -t 1 ]; then
    OK=$'\e[32m'; NG=$'\e[31m'; DIM=$'\e[2m'; B=$'\e[1m'; R=$'\e[0m'
else
    OK=''; NG=''; DIM=''; B=''; R=''
fi

# probe <label> <url> [curl args...] -> set CODE & TIME
probe() {
    local label="$1" url="$2"; shift 2
    local out
    out=$(curl -s -o /dev/null --max-time "$TIMEOUT" -w '%{http_code} %{time_total}' "$@" "$url")
    CODE="${out%% *}"
    TIME="${out##* }"
    if [ "$CODE" = "000" ]; then
        printf '  %s✗%s %-44s %sTIDAK DIJAWAB%s (menyerah setelah %ss)\n' "$NG" "$R" "$label" "$NG" "$R" "$TIMEOUT"
    else
        printf '  %s✓%s %-44s HTTP %s dalam %.2fs\n' "$OK" "$R" "$label" "$CODE" "$TIME"
    fi
}

echo "${B}Tes WAF untuk callback SSO KaGeo${R}"
echo "${DIM}target: $BASE  |  penanda: state=$TAG  |  timeout: ${TIMEOUT}s${R}"
echo

echo "${B}A. Lewat WAF${R} ${DIM}(jalur yang dipakai browser user)${R}"
probe "callback, iss=abc (tanpa https://)" \
    "$BASE/kageo/auth/callback?state=${TAG}-a&iss=abc"
A1=$CODE
probe "callback, iss=https://... (seperti Keycloak)" \
    "$BASE/kageo/auth/callback?state=${TAG}-b&iss=$ISS"
A2=$CODE
probe "path root /auth/callback, iss=https://..." \
    "$BASE/auth/callback?state=${TAG}-c&iss=$ISS"
A3=$CODE
echo

# Tes langsung ke nginx hanya bisa dari server KaGeo sendiri.
DIRECT=""
# Hanya jalan kalau 127.0.0.1 benar-benar melayani halaman login KaGeo.
if [ "$(curl -s -o /dev/null --max-time 3 -w '%{http_code}' -H "Host: $HOST" "http://127.0.0.1/kageo/login")" = "200" ]; then
    echo "${B}B. Langsung ke nginx KaGeo${R} ${DIM}(tanpa WAF, hanya dari server)${R}"
    probe "callback, iss=https://..." \
        "http://127.0.0.1/kageo/auth/callback?state=${TAG}-d&iss=$ISS" -H "Host: $HOST"
    DIRECT=$CODE
    echo
fi

if [ -r "$LOG" ]; then
    echo "${B}C. Yang benar-benar sampai ke nginx${R} ${DIM}($LOG)${R}"
    sleep 1
    # Path root (/auth/callback) milik aplikasi lain, jadi tidak dicek di sini.
    for s in a b d; do
        case $s in
            a) label="A: iss=abc" ;;
            b) label="A: iss=https://..." ;;
            d) label="B: langsung" ;;
        esac
        [ "$s" = d ] && [ -z "$DIRECT" ] && continue
        if grep -q "state=${TAG}-${s}" "$LOG"; then
            printf '  %s✓%s %-24s tercatat\n' "$OK" "$R" "$label"
        else
            printf '  %s✗%s %-24s TIDAK tercatat\n' "$NG" "$R" "$label"
        fi
    done
    echo
fi

echo "${B}Kesimpulan${R}"
if [ "$A2" = "000" ] && [ "$A1" != "000" ]; then
    echo "  ${NG}WAF menahan callback KaGeo${R} yang membawa iss=https://... ."
    echo "  Request yang sama tanpa https:// lolos (HTTP $A1), jadi yang diblokir adalah isi parameternya."
    [ -n "$DIRECT" ] && [ "$DIRECT" != "000" ] && \
        echo "  Langsung ke nginx dijawab normal (HTTP $DIRECT): KaGeo sendiri tidak bermasalah."
    [ "$A3" != "000" ] && \
        echo "  Path root /auth/callback dengan parameter sama lolos (HTTP $A3): aturannya khusus path /kageo."
    echo
    echo "  Perbaikan (salah satu):"
    echo "   - Tim IAM: aktifkan \"Exclude Issuer From Authentication Response\" di client kageo"
    echo "   - Tim jaringan: whitelist /kageo/auth/callback di WAF"
    exit 1
elif [ "$A1" = "000" ]; then
    echo "  ${NG}KaGeo tidak terjangkau lewat WAF sama sekali${R}: cek VPN/jaringan, bukan masalah iss."
    exit 2
else
    echo "  ${OK}Callback dengan iss=https://... lolos WAF.${R} Masalah WAF ini sudah tidak ada."
    exit 0
fi

#!/usr/bin/env bash
# DirectAdmin legacy API helper. Wymaga: DA_URL, DA_USER, DA_PASS (sekrety), FTP_PASSWORD.
set -uo pipefail
DOMAIN=stajkowski.pl
STEP="${1:-show}"

da() { # da GET|POST CMD [curl args...]
  local method=$1 cmd=$2; shift 2
  curl -sS --max-time 120 -u "$DA_USER:$DA_PASS" -X "$method" "$@" "$DA_URL/$cmd"
}
mask() { sed -E 's/(pass(wd)?2?|password|key|certificate)=[^&]*/\1=***/Ig'; }
# Tylko bezpieczne pola (nigdy klucz/cert): error, success, text, details, result
safe() { grep -E '^(error|success|text|details|result)=' | grep -viE 'BEGIN|PRIVATE' | cut -c1-300; }
dec() { python3 -c 'import sys,urllib.parse;s=sys.stdin.read();print(urllib.parse.unquote_plus(s).replace("&","\n"))'; }

case "$STEP" in
  show)
    echo "== Domeny konta"; da GET CMD_API_SHOW_DOMAINS | dec | mask
    echo "== DNS publiczny"; for h in $DOMAIN www.$DOMAIN h94.seohost.pl; do echo "$h -> $(dig +short A $h | tr '\n' ' ')"; done
    echo "== NS"; dig +short NS $DOMAIN
    ;;
  domain)
    if da GET CMD_API_SHOW_DOMAINS | dec | grep -qx "list\[\]=$DOMAIN\|$DOMAIN"; then
      echo "Domena $DOMAIN już jest na koncie."
    else
      echo "== Dodaję $DOMAIN"
      da POST CMD_API_DOMAIN --data-urlencode action=create --data-urlencode domain=$DOMAIN \
        --data-urlencode ubandwidth=unlimited --data-urlencode uquota=unlimited \
        --data-urlencode ssl=ON --data-urlencode php=ON --data-urlencode cgi=OFF | dec | mask
    fi
    echo "== Włączam SSL na domenie (modify)"
    da POST CMD_API_DOMAIN --data-urlencode action=modify --data-urlencode domain=$DOMAIN \
      --data-urlencode ubandwidth=unlimited --data-urlencode uquota=unlimited \
      --data-urlencode ssl=ON --data-urlencode php=ON --data-urlencode cgi=OFF | dec | mask
    echo "== Domeny po zmianie"; da GET CMD_API_SHOW_DOMAINS | dec | mask
    ;;
  ftp)
    echo "== Konta FTP $DOMAIN (przed)"; da GET "CMD_API_FTP?domain=$DOMAIN" | dec | mask
    if da GET "CMD_API_FTP?domain=$DOMAIN" | dec | grep -qE '^gh(@|=)'; then ACTION=modify; else ACTION=create; fi
    echo "== FTP gh@$DOMAIN: $ACTION"
    da POST CMD_API_FTP --data-urlencode action=$ACTION --data-urlencode domain=$DOMAIN \
      --data-urlencode user=gh --data-urlencode type=domain \
      --data-urlencode "passwd=$FTP_PASSWORD" --data-urlencode "passwd2=$FTP_PASSWORD" | dec | mask
    echo "== Konta FTP $DOMAIN (po)"; da GET "CMD_API_FTP?domain=$DOMAIN" | dec | mask
    da GET "CMD_API_FTP_SHOW?domain=$DOMAIN&user=gh" | dec | mask
    ;;
  ssl)
    echo "== DNS: $(dig +short A $DOMAIN | tr '\n' ' ') / www: $(dig +short A www.$DOMAIN | tr '\n' ' ') / serwer: $(dig +short A h94.seohost.pl)"
    echo "== Let's Encrypt"
    da POST CMD_API_SSL --data-urlencode domain=$DOMAIN --data-urlencode action=save \
      --data-urlencode type=create --data-urlencode request=letsencrypt --data-urlencode name=$DOMAIN \
      --data-urlencode le_select0=$DOMAIN --data-urlencode le_select1=www.$DOMAIN \
      --data-urlencode keysize=secp384r1 --data-urlencode encryption=sha256 --data-urlencode background=auto | dec | safe
    ;;
  sslshow)
    da GET "CMD_API_SSL?domain=$DOMAIN" | dec | grep -E '^(Issuer_CN|Not After|Not Before|Subject|force_ssl|issuer_simple|ssl_on|error|text)=' | grep -viE 'BEGIN|PRIVATE' 
    echo "== Cert na porcie 443 (SNI $DOMAIN @ h94)"
    echo | timeout 20 openssl s_client -connect h94.seohost.pl:443 -servername $DOMAIN 2>/dev/null | openssl x509 -noout -subject -issuer -dates -ext subjectAltName 2>/dev/null || echo "brak certu"
    ;;
  *) echo "nieznany krok $STEP"; exit 1;;
esac

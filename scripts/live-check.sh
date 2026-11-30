#!/usr/bin/env bash
set -u
B=https://stajkowski.pl
c(){ printf '%-45s ' "$*"; curl -sS --max-time 20 --retry 2 -o /dev/null -w '%{http_code} -> %{redirect_url}\n' "$@"; sleep 1; }
echo "== Statusy"
c $B/
c http://stajkowski.pl/
c http://stajkowski.pl/o-mnie/
c http://www.stajkowski.pl/
c https://www.stajkowski.pl/
c https://www.stajkowski.pl/regulamin/
c $B/o-mnie
c $B/o-mnie/
c $B/regulamin/
c $B/polityka-prywatnosci/
c $B/nie-istnieje
c $B/.htaccess
c $B/fonts/
echo "== 404 tytuł"; curl -s --max-time 20 $B/nie-istnieje | grep -o '<title>[^<]*'
echo "== Nagłówki /"; curl -sSI --max-time 20 $B/ | grep -iE '^(content-security|strict-transport|x-frame|x-content|referrer|permissions|content-type|cache-control)'
echo "== Assety z HTML"
for p in / /o-mnie/ /regulamin/ /polityka-prywatnosci/ /404.html; do
  curl -s --max-time 20 "$B$p" | grep -oE '(src|href)="[^"#]+"' | sed -E 's/^(src|href)="//;s/"$//' | grep -vE '^(https?:|mailto:|tel:)' | while read -r u; do
    case "$u" in /*) full="$B$u";; *) full="$B$p$u";; esac; echo "$full"; done
done | python3 -c 'import sys,posixpath,urllib.parse as U
for l in sorted(set(x.strip() for x in sys.stdin)):
  p=U.urlparse(l); print(p._replace(path=posixpath.normpath(p.path)+("/" if p.path.endswith("/") else "")).geturl())' | sort -u | while read -r u; do
  printf '%s %s %s\n' "$(curl -s --max-time 20 -o /dev/null -w '%{http_code} %{content_type}' "$u")" "$u"; done
echo "== Typy"; for f in site.js base.css fonts/inter-latin-wght-normal.woff2 img/og.jpg img/kacper-okragle.webp favicon.svg sitemap.xml; do printf '%s ' $f; curl -sSI --max-time 20 $B/$f | grep -i '^content-type' ; done

#!/usr/bin/env bash
# Delikatnie: bez --retry (curl respektuje długi Retry-After), przerwy 3 s.
set -u
B=https://stajkowski.pl
c(){ printf '%-50s ' "$1"; curl -s --max-time 15 -o /dev/null -w '%{http_code} %{content_type} -> %{redirect_url}\n' "$1" || echo "ERR"; sleep 3; }
if [ "${1:-all}" = "all" ]; then
for u in $B/ http://stajkowski.pl/ http://www.stajkowski.pl/ https://www.stajkowski.pl/regulamin/ $B/o-mnie $B/o-mnie/; do c $u; done
fi
for u in $B/nie-istnieje $B/.htaccess $B/fonts/; do c $u; done
echo "== 404 tytuł"; curl -s --max-time 15 $B/nie-istnieje | grep -o '<title>[^<]*'; sleep 3
echo "== Nagłówki /"; curl -sI --max-time 15 $B/ | grep -iE '^(HTTP|content-security|strict-transport|x-frame|x-content|referrer|permissions|content-type)'; sleep 3
echo "== Assety"
for a in base.css site.js favicon.svg fonts/inter-latin-wght-normal.woff2 fonts/lora-latin-wght-normal.woff2 fonts/inter-latin-ext-wght-normal.woff2 fonts/lora-latin-wght-italic.woff2 img/app-dzienniczek-1.webp img/app-dzienniczek-2.webp img/app-wiecej.webp img/kacper-okragle.webp img/kacper-portret.jpg img/kacper-portret.webp img/og.jpg robots.txt sitemap.xml; do c $B/$a; done

# stajkowski.pl – Dietoterapia Kacper Stajkowski

Statyczna strona (czysty HTML/CSS/JS) w `site/`, hostowana na SEOHOST (DirectAdmin `h94.seohost.pl`).

- **Wdrożenie:** push do `main` (zmiany w `site/`) albo ręcznie *Deploy stajkowski.pl* → FTPS na `gh@stajkowski.pl`, katalog `public_html/`.
- **Panel:** workflow *setup-directadmin* (tylko ręcznie): `show`, `domain`, `ftp`, `ssl`, `sslshow`.
- **Sekrety:** `DA_URL`, `DA_USER`, `DA_PASS`, `FTP_PASSWORD` (nigdy w repo).
- `site/.htaccess`: 301 na `https://stajkowski.pl` (bez www), slash dla katalogów, 404, CSP (`'self'`), HSTS.

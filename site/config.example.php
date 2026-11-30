<?php
// Konfiguracja formularza kontaktowego stajkowski.pl
// 1. Skopiuj ten plik jako config.php (w tym samym katalogu co kontakt.php
//    albo – lepiej – piętro wyżej, poza public_html, jako stajkowski-config.php).
// 2. Wpisz prawdziwy adres odbiorcy. Dopóki RECIPIENT jest pusty lub zawiera
//    „DO UZUPEŁNIENIA”, formularz NICZEGO nie wysyła i nie zapisuje – pokazuje
//    komunikat „Formularz będzie aktywny wkrótce”.
// config.php NIE trafia do repozytorium (.gitignore) i jest zablokowany w .htaccess.
return [
    'RECIPIENT' => '[DO UZUPEŁNIENIA]',          // np. kontakt@stajkowski.pl – skrzynka Kacpra
    'FROM'      => 'formularz@stajkowski.pl',    // adres w domenie stajkowski.pl (SPF/DKIM SEOHOST)
    'FROM_NAME' => 'Formularz stajkowski.pl',
    'SUBJECT'   => 'Nowa wiadomość ze stajkowski.pl',
    'RATE_LIMIT'  => 5,      // maks. wysyłek z jednego IP…
    'RATE_WINDOW' => 3600,   // …w tylu sekundach
    'MIN_SECONDS' => 3,      // minimalny czas od otwarcia strony do wysłania (przy włączonym JS)
];

<?php
// Formularz kontaktowy stajkowski.pl. Nic nie zapisuje poza tymczasowym licznikiem limitu:
// HMAC-SHA256(IP, RATE_SALT) + znaczniki czasu, usuwany przy KAŻDYM żądaniu po RATE_WINDOW (1 godz.).
// Wysyła e-mail przez mail().
declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

const FIELD_MSG = [
    'imie'      => 'Wpisz imię.',
    'email'     => 'Wpisz poprawny adres e-mail.',
    'telefon'   => 'Wpisz poprawny numer telefonu albo zostaw pole puste.',
    'wiadomosc' => 'Napisz kilka słów wiadomości (do 3000 znaków).',
    'info'      => 'Potwierdź, że znasz informację o danych.',
];
const TOPICS = ['konsultacja' => 'Konsultacja online (200 zł)', 'pakiet' => 'Pakiet', 'pytanie' => 'Pytanie'];
const IG = 'https://www.instagram.com/kacper.stajkowski/';
const NO_HEALTH = 'Nie wysyłaj tam informacji o zdrowiu ani wyników badań.';
const MSG_INACTIVE = 'Formularz będzie aktywny wkrótce. Do tego czasu napisz do mnie na Instagramie. ' . NO_HEALTH;

function wants_json(): bool {
    return stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function respond(int $code, array $data, ?string $redirect = null): void {
    if (wants_json()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($redirect !== null) {
        header('Location: ' . $redirect, true, 303);
        exit;
    }
    // Bez JS: prosta strona z komunikatem w stylu witryny.
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    $h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $items = '';
    foreach (($data['fields'] ?? []) as $m) { $items .= '<li>' . $h($m) . '</li>'; }
    $ig = (($data['error'] ?? '') === 'inactive' || ($data['error'] ?? '') === 'server')
        ? '<p><a class="link" href="' . IG . '" rel="noopener">Napisz na Instagramie: @kacper.stajkowski</a></p>' : '';   // komunikat zawiera już NO_HEALTH
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="robots" content="noindex, nofollow"><title>Formularz | Dietoterapia Kacper Stajkowski</title>'
       . '<link rel="stylesheet" href="/base.css"></head><body><main id="main"><section class="legal bg-cream"><div class="container">'
       . '<p class="eyebrow">FORMULARZ KONTAKTOWY</p><h1>' . $h($data['message'] ?? 'Wystąpił błąd.') . '</h1>'
       . ($items ? '<ul class="muted">' . $items . '</ul>' : '') . $ig
       . '<p class="back"><a class="link" href="/#kontakt">← Wróć do formularza</a></p></div></section></main></body></html>';
    exit;
}

function load_config(): array {
    foreach ([dirname(__DIR__) . '/stajkowski-config.php', __DIR__ . '/config.php'] as $f) {
        if (is_file($f)) { $c = include $f; if (is_array($c)) return $c; }
    }
    return [];
}

function rate_dirs(): array {
    return [dirname(__DIR__) . '/stajkowski-ratelimit', __DIR__ . '/_rl'];
}

// Usuwa liczniki starsze niż okno limitu. Wywoływane na początku KAŻDEGO żądania.
function purge_rate(int $window): void {
    $now = time();
    foreach (rate_dirs() as $d) {
        if (!is_dir($d)) continue;
        foreach (glob($d . '/*.rl') ?: [] as $f) {
            $m = @filemtime($f);
            if ($m === false || $m < $now - $window) @unlink($f);
        }
    }
}

function clean_line(string $s, int $max): string {
    $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? '';   // usuwa CR/LF i znaki sterujące
    return mb_substr(trim($s), 0, $max);
}

$cfg = load_config();
$window = max(60, (int)($cfg['RATE_WINDOW'] ?? 3600));
purge_rate($window);

// --- tylko POST ---
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'error' => 'method', 'message' => 'Ten adres przyjmuje tylko wysyłkę formularza.']);
}

$recipient = trim((string)($cfg['RECIPIENT'] ?? ''));
$salt = (string)($cfg['RATE_SALT'] ?? '');
$active = $recipient !== '' && stripos($recipient, 'UZUPE') === false
    && filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false
    && strlen($salt) >= 16 && stripos($salt, 'UZUPE') === false;   // bez soli formularz zostaje nieaktywny

// --- formularz nieaktywny: nic nie wysyłamy, nic nie zapisujemy ---
if (!$active) {
    respond(200, ['ok' => false, 'error' => 'inactive', 'message' => MSG_INACTIVE, 'instagram' => IG]);
}

// --- honeypot i czas wypełnienia: udajemy sukces, nic nie wysyłamy ---
$minSec = (int)($cfg['MIN_SECONDS'] ?? 3);
$t = $_POST['t'] ?? '';
if (trim((string)($_POST['www'] ?? '')) !== '' || ($t !== '' && (!ctype_digit((string)$t) || (int)$t < $minSec))) {
    respond(200, ['ok' => true, 'message' => 'Dziękuję! Wiadomość wysłana.'], '/dziekuje/');
}

// --- walidacja ---
$name  = clean_line((string)($_POST['imie'] ?? ''), 80);
$email = clean_line((string)($_POST['email'] ?? ''), 160);
$phone = clean_line((string)($_POST['telefon'] ?? ''), 30);
$topic = (string)($_POST['temat'] ?? 'konsultacja');
$msg   = str_replace(["\r\n", "\r"], "\n", (string)($_POST['wiadomosc'] ?? ''));
$msg   = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $msg) ?? '');
$consent = ($_POST['info'] ?? '') === '1';

$err = [];
if ($name === '' || !mb_check_encoding($name, 'UTF-8')) $err['imie'] = FIELD_MSG['imie'];
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) $err['email'] = FIELD_MSG['email'];
if ($phone !== '' && !preg_match('/^[0-9 +()\-]{6,20}$/', $phone)) $err['telefon'] = FIELD_MSG['telefon'];
if (mb_strlen($msg) < 5 || mb_strlen($msg) > 3000 || !mb_check_encoding($msg, 'UTF-8')) $err['wiadomosc'] = FIELD_MSG['wiadomosc'];
if (!$consent) $err['info'] = FIELD_MSG['info'];
if (!isset(TOPICS[$topic])) $topic = 'pytanie';
if ($err) {
    respond(422, ['ok' => false, 'error' => 'validation', 'fields' => $err, 'message' => 'Popraw zaznaczone pola i wyślij ponownie.']);
}

// --- limit na IP (plik poza public_html, a jeśli się nie da – katalog _rl z deny-all) ---
function rate_dir(): ?string {
    foreach (rate_dirs() as $d) {
        if (!is_dir($d)) @mkdir($d, 0700, true);
        if (is_dir($d) && is_writable($d)) {
            if (str_starts_with($d, __DIR__) && !is_file($d . '/.htaccess')) {
                @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
            }
            return $d;
        }
    }
    return null;
}
$limit = (int)($cfg['RATE_LIMIT'] ?? 5);
$dir = rate_dir();
if ($dir !== null) {
    $now = time();
    $key = hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''), $salt);   // HMAC z tajną solą, bez jawnego IP
    $file = $dir . '/' . $key . '.rl';
    $fh = @fopen($file, 'c+');
    if ($fh) {
        flock($fh, LOCK_EX);
        $hits = array_filter(array_map('intval', explode(',', (string)stream_get_contents($fh))), fn($x) => $x > $now - $window);
        if (count($hits) >= $limit) {
            flock($fh, LOCK_UN); fclose($fh);
            respond(429, ['ok' => false, 'error' => 'rate', 'message' => 'Wysłano już kilka wiadomości. Spróbuj ponownie za jakiś czas.']);
        }
        $hits[] = $now;
        ftruncate($fh, 0); rewind($fh); fwrite($fh, implode(',', $hits));
        flock($fh, LOCK_UN); fclose($fh);
    }
}

// --- e-mail (nagłówki tylko z wartości stałych lub zwalidowanych, bez CR/LF) ---
$from = (string)($cfg['FROM'] ?? 'formularz@stajkowski.pl');
if (filter_var($from, FILTER_VALIDATE_EMAIL) === false) $from = 'formularz@stajkowski.pl';
$fromName = clean_line((string)($cfg['FROM_NAME'] ?? 'Formularz stajkowski.pl'), 60);
$subject = clean_line((string)($cfg['SUBJECT'] ?? 'Nowa wiadomość ze stajkowski.pl'), 120) . ' – ' . TOPICS[$topic];
$enc = fn(string $s): string => mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n");

$body = "Nowa wiadomość z formularza na stajkowski.pl\n\n"
      . "Imię: {$name}\nE-mail: {$email}\nTelefon: " . ($phone !== '' ? $phone : '—') . "\n"
      . "Temat: " . TOPICS[$topic] . "\n\nWiadomość:\n{$msg}\n\n"
      . "---\nOdpowiedz na tego maila, żeby odpisać nadawcy (Reply-To).\n"
      . "Formularz prosi, żeby nie wpisywać danych o zdrowiu. Jeśli mimo to są w treści, nie przenoś ich dalej i usuń wiadomość po obsłudze.\n";

$headers = [
    'From' => $enc($fromName) . ' <' . $from . '>',
    'Reply-To' => $enc($name) . ' <' . $email . '>',
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => 'base64',
    'X-Mailer' => 'stajkowski.pl',
];
$ok = @mail($recipient, $enc($subject), chunk_split(base64_encode($body)), $headers, '-f' . $from);

if (!$ok) {
    respond(500, ['ok' => false, 'error' => 'server', 'message' => 'Nie udało się wysłać wiadomości. Spróbuj ponownie później albo napisz na Instagramie. ' . NO_HEALTH]);
}
respond(200, ['ok' => true, 'message' => 'Dziękuję! Wiadomość wysłana. Odpiszę na podany e-mail.'], '/dziekuje/');

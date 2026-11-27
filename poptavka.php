<?php
/**
 * Odeslání nezávazné poptávky e-mailem.
 *
 * Volá se z formuláře #poptavka na úvodní stránce (fetch s Accept: application/json),
 * funguje i bez JavaScriptu (pak přesměruje zpět na /?poptavka=odeslano|chyba).
 *
 * Antispam: skryté pole (honeypot) + minimální doba vyplnění + limit odeslání z jedné IP
 * + volitelně Cloudflare Turnstile (zapne se vyplněním klíčů v config.php).
 *
 * Nastavení: zkopírujte config.example.php → config.php a upravte.
 */
declare(strict_types=1);

$config = [
    'to' => 'info@cool-team.cz',
    'from' => 'web@cool-team.cz',
    'subject_prefix' => 'Poptávka z webu',
    'turnstile_secret' => '',
    'min_seconds' => 3,
    'max_per_hour' => 5,
];
if (is_file(__DIR__ . '/config.php')) {
    $config = array_merge($config, (array) require __DIR__ . '/config.php');
}

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $message, int $status = 200): never
{
    global $wantsJson;
    if ($wantsJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ./?poptavka=' . ($ok ? 'odeslano' : 'chyba') . '#nezavazna-poptavka', true, 303);
    }
    exit;
}

function field(string $name, int $max = 200): string
{
    $v = $_POST[$name] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '');
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(false, 'Neplatný požadavek.', 405);
}

$generic = 'Poptávku se nepodařilo odeslat. Zkuste to prosím znovu, nebo nám napište na info@cool-team.cz.';

// 1) Honeypot – skryté pole musí zůstat prázdné. Robotovi tváříme úspěch.
if (field('web') !== '') {
    respond(true, 'Děkujeme, poptávku jsme přijali.');
}

// 2) Minimální doba vyplnění (pole t nastavuje JavaScript při načtení stránky)
$t = field('t', 20);
if ($t !== '' && ctype_digit($t)) {
    $elapsed = time() - intdiv((int) $t, 1000);
    if ($elapsed < (int) $config['min_seconds']) {
        respond(false, 'Formulář byl odeslán příliš rychle. Zkuste to prosím za chvíli znovu.', 429);
    }
}

// 3) Limit odeslání z jedné IP za hodinu
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = sys_get_temp_dir() . '/coolteam-poptavka-' . hash('sha256', $ip);
$now = time();
$hits = [];
if (is_file($rateFile)) {
    $hits = array_filter(
        array_map('intval', explode(',', (string) file_get_contents($rateFile))),
        fn (int $ts) => $ts > $now - 3600
    );
}
if (count($hits) >= (int) $config['max_per_hour']) {
    respond(false, 'Z vašeho připojení přišlo v poslední hodině už několik poptávek. Zavolejte nám prosím na +420 608 114 404.', 429);
}

// 4) Cloudflare Turnstile (jen pokud je nastaven tajný klíč)
if ($config['turnstile_secret'] !== '') {
    $token = field('cf-turnstile-response', 2048);
    $verified = false;
    if ($token !== '') {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query([
                'secret' => $config['turnstile_secret'],
                'response' => $token,
                'remoteip' => $ip,
            ]),
            'timeout' => 8,
        ]]);
        $res = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
        $verified = $res !== false && (json_decode($res, true)['success'] ?? false) === true;
    }
    if (!$verified) {
        respond(false, 'Nepodařilo se ověřit, že nejste robot. Zkuste to prosím znovu.', 400);
    }
}

// 5) Validace
$data = [
    'Jméno / firma' => field('jmeno'),
    'Telefon' => field('telefon', 40),
    'E-mail' => field('email', 120),
    'Termín konání' => field('termin', 20),
    'Přibližný čas' => field('cas', 60),
    'Počet osob' => field('osob', 10),
    'Místo konání' => field('misto'),
    'Typ akce' => field('typ', 60),
    'Další požadavky' => field('pozadavky', 5000),
];

if ($data['Jméno / firma'] === '') {
    respond(false, 'Vyplňte prosím jméno nebo název firmy.', 422);
}
if ($data['Telefon'] === '' && $data['E-mail'] === '') {
    respond(false, 'Vyplňte prosím telefon nebo e-mail, ať se vám můžeme ozvat.', 422);
}
if ($data['E-mail'] !== '' && !filter_var($data['E-mail'], FILTER_VALIDATE_EMAIL)) {
    respond(false, 'E-mailová adresa nevypadá správně.', 422);
}
if ($data['Telefon'] !== '' && !preg_match('/^[0-9+()\/\s.-]{6,40}$/', $data['Telefon'])) {
    respond(false, 'Telefonní číslo nevypadá správně.', 422);
}
if ($data['Počet osob'] !== '' && !ctype_digit($data['Počet osob'])) {
    respond(false, 'Počet osob zadejte číslem.', 422);
}
if ($data['Termín konání'] !== '' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data['Termín konání'], $m)) {
    $data['Termín konání'] = (int) $m[3] . '. ' . (int) $m[2] . '. ' . $m[1];
}
if (field('souhlas', 5) === '') {
    respond(false, 'Potvrďte prosím souhlas se zpracováním osobních údajů.', 422);
}

// 6) Sestavení a odeslání e-mailu
$lines = [];
foreach ($data as $label => $value) {
    if ($label === 'Další požadavky') {
        continue;
    }
    $lines[] = $label . ':' . str_repeat(' ', max(1, 17 - mb_strlen($label))) . ($value !== '' ? $value : '–');
}
$body = "Nová nezávazná poptávka z webu cool-team.cz\n"
    . str_repeat('=', 44) . "\n\n"
    . implode("\n", $lines) . "\n\n"
    . "Další požadavky:\n" . ($data['Další požadavky'] !== '' ? $data['Další požadavky'] : '–') . "\n\n"
    . str_repeat('-', 44) . "\n"
    . 'Odesláno: ' . date('j. n. Y H:i') . "\n"
    . "Souhlas se zpracováním osobních údajů: ano\n";

$subjectText = $config['subject_prefix'] . ': ' . ($data['Typ akce'] ?: 'akce')
    . ($data['Termín konání'] !== '' ? ', ' . $data['Termín konání'] : '')
    . ' – ' . $data['Jméno / firma'];
$subject = '=?UTF-8?B?' . base64_encode($subjectText) . '?=';

$headers = [
    'From' => '=?UTF-8?B?' . base64_encode('Web COOL TEAM') . '?= <' . $config['from'] . '>',
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => '8bit',
    'X-Mailer' => 'cool-team.cz',
];
if ($data['E-mail'] !== '') {
    $headers['Reply-To'] = $data['E-mail'];
}

$sent = mail($config['to'], $subject, $body, $headers, '-f' . $config['from']);
if (!$sent) {
    error_log('poptavka.php: mail() selhal');
    respond(false, $generic, 500);
}

$hits[] = $now;
@file_put_contents($rateFile, implode(',', $hits), LOCK_EX);

respond(true, 'Děkujeme, poptávku jsme přijali. Ozveme se vám co nejdřív.');

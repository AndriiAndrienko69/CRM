<?php
// Універсальний обробник для CPAGetti: create + update
// success.php має форму з action="cpagetti_api.php?mode=update" для оновлення

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// ---- Налаштування CPAGetti ----
const CPAGETTI_API     = 'https://api.cpagetti.com/order/register';
const CPAGETTI_API_KEY = 'OdY-MMlE4GkdqyeQpdjeuWyJ5crRkG6Y'; // <-- заміни на свій
const OFFER_ID         = '14935';                              // <-- заміни на свій
const THANKS_PAGE      = 'success.php';

// Режим: create | update
$mode = (($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update') ? 'update' : 'create';

// Працюємо лише з POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($mode === 'update') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => 0, 'error' => 'POST required']);
        exit;
    }
    header('Location: /'); exit;
}

// Безпечний IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Простий мапінг країна -> мова (ISO-639-1). За потреби доповни.
function country_to_lang($country) {
    $c = strtoupper(trim($country));
    $map = [
        'AF'=>'FA', 'AL'=>'SQ', 'DZ'=>'AR', 'AS'=>'EN', 'AD'=>'CA', 'AO'=>'PT', 'AI'=>'EN', 'AQ'=>'EN', 'AG'=>'EN',
        'AR'=>'ES', 'AM'=>'HY', 'AW'=>'NL', 'AU'=>'EN', 'AT'=>'DE', 'AZ'=>'AZ', 'BS'=>'EN', 'BH'=>'AR', 'BD'=>'BN',
        'BB'=>'EN', 'BY'=>'BE', 'BE'=>'NL', 'BZ'=>'EN', 'BJ'=>'FR', 'BM'=>'EN', 'BT'=>'DZ', 'BO'=>'ES', 'BA'=>'BS',
        'BW'=>'EN', 'BV'=>'NO', 'BR'=>'PT', 'IO'=>'EN', 'BN'=>'MS', 'BG'=>'BG', 'BF'=>'FR', 'BI'=>'FR', 'KH'=>'KM',
        'CM'=>'FR', 'CA'=>'EN', 'CV'=>'PT', 'KY'=>'EN', 'CF'=>'FR', 'TD'=>'FR', 'CL'=>'ES', 'CN'=>'ZH', 'CX'=>'EN',
        'CC'=>'EN', 'CO'=>'ES', 'KM'=>'AR', 'CG'=>'FR', 'CD'=>'FR', 'CK'=>'EN', 'CR'=>'ES', 'CI'=>'FR', 'HR'=>'HR',
        'CU'=>'ES', 'CY'=>'EL', 'CZ'=>'CS', 'DK'=>'DA', 'DJ'=>'FR', 'DM'=>'EN', 'DO'=>'ES', 'EC'=>'ES', 'EG'=>'AR',
        'SV'=>'ES', 'GQ'=>'ES', 'ER'=>'TI', 'EE'=>'ET', 'ET'=>'AM', 'FK'=>'EN', 'FO'=>'FO', 'FJ'=>'EN', 'FI'=>'FI',
        'FR'=>'FR', 'GF'=>'FR', 'PF'=>'FR', 'TF'=>'FR', 'GA'=>'FR', 'GM'=>'EN', 'GE'=>'KA', 'DE'=>'DE', 'GH'=>'EN',
        'GI'=>'EN', 'GR'=>'EL', 'GL'=>'KL', 'GD'=>'EN', 'GP'=>'FR', 'GU'=>'EN', 'GT'=>'ES', 'GG'=>'EN', 'GN'=>'FR',
        'GW'=>'PT', 'GY'=>'EN', 'HT'=>'FR', 'HM'=>'EN', 'VA'=>'IT', 'HN'=>'ES', 'HK'=>'ZH', 'HU'=>'HU', 'IS'=>'IS',
        'IN'=>'HI', 'ID'=>'ID', 'IR'=>'FA', 'IQ'=>'AR', 'IE'=>'EN', 'IM'=>'EN', 'IL'=>'HE', 'IT'=>'IT', 'JM'=>'EN',
        'JP'=>'JA', 'JE'=>'EN', 'JO'=>'AR', 'KZ'=>'KK', 'KE'=>'EN', 'KI'=>'EN', 'KP'=>'KO', 'KR'=>'KO', 'KW'=>'AR',
        'KG'=>'KY', 'LA'=>'LO', 'LV'=>'LV', 'LB'=>'AR', 'LS'=>'EN', 'LR'=>'EN', 'LY'=>'AR', 'LI'=>'DE', 'LT'=>'LT',
        'LU'=>'LU', 'MO'=>'ZH', 'MK'=>'MK', 'MG'=>'FR', 'MW'=>'EN', 'MY'=>'MS', 'MV'=>'DV', 'ML'=>'FR', 'MT'=>'MT',
        'MH'=>'EN', 'MQ'=>'FR', 'MR'=>'AR', 'MU'=>'EN', 'YT'=>'FR', 'MX'=>'ES', 'FM'=>'EN', 'MD'=>'RO', 'MC'=>'FR',
        'MN'=>'MN', 'ME'=>'SR', 'MS'=>'EN', 'MA'=>'AR', 'MZ'=>'PT', 'MM'=>'MY', 'NA'=>'EN', 'NR'=>'EN', 'NP'=>'NE',
        'NL'=>'NL', 'AN'=>'NL', 'NC'=>'FR', 'NZ'=>'EN', 'NI'=>'ES', 'NE'=>'FR', 'NG'=>'EN', 'NU'=>'EN', 'NF'=>'EN',
        'MP'=>'EN', 'NO'=>'NO', 'OM'=>'AR', 'PK'=>'UR', 'PW'=>'EN', 'PS'=>'AR', 'PA'=>'ES', 'PG'=>'EN', 'PY'=>'ES',
        'PE'=>'ES', 'PH'=>'EN', 'PN'=>'EN', 'PL'=>'PL', 'PT'=>'PT', 'PR'=>'ES', 'QA'=>'AR', 'RE'=>'FR', 'RO'=>'RO',
        'RU'=>'RU', 'RW'=>'RW', 'BL'=>'FR', 'SH'=>'EN', 'KN'=>'EN', 'LC'=>'EN', 'MF'=>'FR', 'PM'=>'FR', 'VC'=>'EN',
        'WS'=>'EN', 'SM'=>'IT', 'ST'=>'PT', 'SA'=>'AR', 'SN'=>'FR', 'RS'=>'SR', 'SC'=>'EN', 'SL'=>'EN', 'SG'=>'EN',
        'SK'=>'SK', 'SI'=>'SL', 'SB'=>'EN', 'SO'=>'SO', 'ZA'=>'EN', 'GS'=>'EN', 'ES'=>'ES', 'LK'=>'SI', 'SD'=>'AR',
        'SR'=>'NL', 'SJ'=>'NO', 'SZ'=>'EN', 'SE'=>'SV', 'CH'=>'DE', 'SY'=>'AR', 'TW'=>'ZH', 'TJ'=>'TG', 'TZ'=>'SW',
        'TH'=>'TH', 'TL'=>'PT', 'TG'=>'FR', 'TK'=>'EN', 'TO'=>'EN', 'TT'=>'EN', 'TN'=>'AR', 'TR'=>'TR', 'TM'=>'TK',
        'TC'=>'EN', 'TV'=>'EN', 'UG'=>'EN', 'UA'=>'UK', 'AE'=>'AR', 'GB'=>'EN', 'US'=>'EN', 'UM'=>'EN', 'UY'=>'ES',
        'UZ'=>'UZ', 'VU'=>'BI', 'VE'=>'ES', 'VN'=>'VI', 'VG'=>'EN', 'VI'=>'EN', 'WF'=>'FR', 'EH'=>'AR', 'YE'=>'AR',
        'ZM'=>'EN', 'ZW'=>'EN',
        // Додаткові мапінги для специфічних кейсів
        'EL'=>'EL', 'EN'=>'EN', 'UK'=>'UK', 'KA'=>'KA', 'CS'=>'CS', 'SR'=>'SR', 'SL'=>'SL', 'SV'=>'SV', 'IS'=>'IS',
        'FI'=>'FI', 'NO'=>'NO', 'DA'=>'DA', 'NL'=>'NL', 'PT'=>'PT', 'DE'=>'DE', 'FR'=>'FR', 'ES'=>'ES', 'IT'=>'IT',
        'PL'=>'PL', 'RO'=>'RO', 'HU'=>'HU', 'BG'=>'BG', 'SK'=>'SK', 'RU'=>'RU', 'TR'=>'TR', 'HE'=>'HE', 'JA'=>'JA',
        'ZH'=>'ZH', 'KO'=>'KO', 'HI'=>'HI', 'ID'=>'ID', 'MS'=>'MS', 'TH'=>'TH', 'VI'=>'VI', 'FA'=>'FA', 'AR'=>'AR',
        'UR'=>'UR', 'BN'=>'BN', 'AM'=>'AM', 'HY'=>'HY', 'AZ'=>'AZ', 'KK'=>'KK', 'KY'=>'KY', 'UZ'=>'UZ', 'MN'=>'MN',
        'KA'=>'KA', 'ET'=>'ET', 'LT'=>'LT', 'LV'=>'LV', 'MK'=>'MK', 'SQ'=>'SQ', 'BS'=>'BS', 'HR'=>'HR', 'SR'=>'SR',
        'BG'=>'BG', 'SL'=>'SL', 'CS'=>'CS', 'SK'=>'SK', 'UK'=>'UK', 'BE'=>'BE', 'TI'=>'TI', 'RW'=>'RW', 'SW'=>'SW',
        'DV'=>'DV', 'LO'=>'LO', 'KM'=>'KM', 'MY'=>'MY', 'SI'=>'SI', 'NE'=>'NE', 'TG'=>'TG', 'TK'=>'TK', 'FO'=>'FO',
        'KL'=>'KL', 'MT'=>'MT', 'LU'=>'LU', 'GA'=>'GA', 'CY'=>'EL', 'LB'=>'AR', 'PS'=>'AR', 'SD'=>'AR', 'SY'=>'AR',
        'IQ'=>'AR', 'YE'=>'AR', 'OM'=>'AR', 'QA'=>'AR', 'BH'=>'AR', 'KW'=>'AR', 'AE'=>'AR', 'SA'=>'AR', 'DZ'=>'AR',
        'MA'=>'AR', 'TN'=>'AR', 'LY'=>'AR', 'MR'=>'AR', 'SO'=>'SO', 'SN'=>'FR', 'ML'=>'FR', 'BF'=>'FR', 'NE'=>'FR',
        'TG'=>'FR', 'BJ'=>'FR', 'CI'=>'FR', 'GN'=>'FR', 'GW'=>'PT', 'GQ'=>'ES', 'CF'=>'FR', 'CM'=>'FR', 'GA'=>'FR',
        'CG'=>'FR', 'CD'=>'FR', 'AO'=>'PT', 'MZ'=>'PT', 'ST'=>'PT', 'CV'=>'PT', 'GW'=>'PT', 'TL'=>'PT', 'BR'=>'PT',
        'PT'=>'PT', 'ES'=>'ES', 'MX'=>'ES', 'AR'=>'ES', 'CO'=>'ES', 'CL'=>'ES', 'PE'=>'ES', 'VE'=>'ES', 'EC'=>'ES',
        'BO'=>'ES', 'PY'=>'ES', 'UY'=>'ES', 'GT'=>'ES', 'CU'=>'ES', 'DO'=>'ES', 'HN'=>'ES', 'NI'=>'ES', 'SV'=>'ES',
        'CR'=>'ES', 'PA'=>'ES', 'PR'=>'ES', 'BZ'=>'EN', 'JM'=>'EN', 'TT'=>'EN', 'BS'=>'EN', 'BB'=>'EN', 'AG'=>'EN',
        'KN'=>'EN', 'LC'=>'EN', 'VC'=>'EN', 'GD'=>'EN', 'DM'=>'EN', 'MS'=>'EN', 'AI'=>'EN', 'BM'=>'EN', 'VG'=>'EN',
        'KY'=>'EN', 'TC'=>'EN', 'VI'=>'EN', 'SX'=>'NL', 'CW'=>'NL', 'AW'=>'NL', 'BQ'=>'NL', 'MF'=>'FR', 'BL'=>'FR',
        'GP'=>'FR', 'MQ'=>'FR', 'GF'=>'FR', 'RE'=>'FR', 'YT'=>'FR', 'PM'=>'FR', 'WF'=>'FR', 'NC'=>'FR', 'PF'=>'FR',
        'TF'=>'FR', 'SB'=>'EN', 'FJ'=>'EN', 'PG'=>'EN', 'VU'=>'BI', 'NC'=>'FR', 'FM'=>'EN', 'MH'=>'EN', 'PW'=>'EN',
        'KI'=>'EN', 'NR'=>'EN', 'TV'=>'EN', 'WS'=>'EN', 'TO'=>'EN', 'CK'=>'EN', 'NU'=>'EN', 'TK'=>'EN', 'NZ'=>'EN',
        'AU'=>'EN', 'SG'=>'EN', 'MY'=>'MS', 'BN'=>'MS', 'ID'=>'ID', 'PH'=>'EN', 'TH'=>'TH', 'KH'=>'KM', 'LA'=>'LO',
        'VN'=>'VI', 'MM'=>'MY', 'LK'=>'SI', 'MV'=>'DV', 'IN'=>'HI', 'PK'=>'UR', 'BD'=>'BN', 'NP'=>'NE', 'BT'=>'DZ',
        'AF'=>'FA', 'IR'=>'FA', 'TJ'=>'TG', 'TM'=>'TK', 'UZ'=>'UZ', 'KG'=>'KY', 'KZ'=>'KK', 'MN'=>'MN', 'CN'=>'ZH',
        'TW'=>'ZH', 'HK'=>'ZH', 'MO'=>'ZH', 'JP'=>'JA', 'KR'=>'KO', 'KP'=>'KO'
    ];
    return $map[$c] ?? 'EN';
}

// --------------------- UPDATE (зі сторінки подяки) ---------------------
if ($mode === 'update') {
    header('Content-Type: application/json; charset=UTF-8');

    $lead = $_SESSION['lead'] ?? null;
    if (!$lead || empty($lead['data']) || empty($lead['receive'])) {
        echo json_encode(['ok' => 0, 'error' => 'No session lead data']); exit;
    }

    $new_name  = trim($_POST['name']  ?? '');
    $new_phone = trim($_POST['phone'] ?? '');
    if ($new_name === '' || $new_phone === '') {
        echo json_encode(['ok' => 0, 'error' => 'Name/phone required']); exit;
    }

    // 1) антидубль на вашому receive.php
    $receive_data          = $lead['receive'];
    $receive_data['name']  = $new_name;
    $receive_data['phone'] = $new_phone;
    if (empty($receive_data['ip'])) { $receive_data['ip'] = getUserIP(); }

    $ch2 = curl_init();
    curl_setopt_array($ch2, [
        CURLOPT_URL            => 'https://tear1.world/api/receive.php',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($receive_data),
        CURLOPT_TIMEOUT        => 5,
    ]);
    $result2   = curl_exec($ch2);
    $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);

    $ok_receive = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

    // Якщо дубль/не ОК — у CPAGetti НЕ шлемо, але оновимо сесію і дамо ок для галочки
    if (!$ok_receive) {
        @file_put_contents("cpagetti_update_receive_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        $_SESSION['lead']['receive'] = $receive_data;
        $saved = $lead['data'];
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        if (empty($saved['ip'])) $saved['ip'] = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]); exit;
    }

    // 2) якщо ОК — шлемо в CPAGetti
    $args = $lead['data']; // повний payload, збережений на create
    $args['name']  = $new_name;
    $args['phone'] = $new_phone;
    if (empty($args['ip'])) $args['ip'] = $receive_data['ip'];

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => CPAGETTI_API,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $args, // x-www-form-urlencoded
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => [
            'User-Agent: ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0'),
            'Referer: '    . ($_SERVER['HTTP_REFERER'] ?? ''),
        ],
    ]);
    $resp    = curl_exec($curl);
    $errno   = curl_errno($curl);
    $err     = curl_error($curl);
    $status  = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    // Оновимо сесію
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $args;

    // CPAGetti часто повертає текст/JSON; якщо 200 — вважаємо ок
    if ($status === 200 && $errno === 0) {
        echo json_encode(['ok' => 1, 'pp_response' => $resp]); exit;
    } else {
        @file_put_contents("cpagetti_update_errors.log", date("c")." | HTTP $status | CURL $errno:$err | BODY: $resp\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']); exit;
    }
}

// --------------------- CREATE (перша відправка) ---------------------

// Загальні поля з форми
$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id     = $_POST['_sub_id_2'] ?? null;
$category     = $_POST['category']   ?? '';
$offer_name   = $_POST['offer_name'] ?? '';
$user_country = $_POST['user_country'] ?? ($_POST['country'] ?? 'PL'); // якщо форми різні
$name         = $_POST['name']  ?? '';
$phone        = $_POST['phone'] ?? '';

if ($name === '' || $phone === '') {
    header('Location: /'); exit;
}

$ip       = getUserIP();
$lang     = $_POST['lang'] ?? country_to_lang($user_country);
$referrer = $_SERVER['HTTP_REFERER'] ?? '';

// 1) антидубль на вашому receive.php
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'CPAGetti',
    'offer'    => $offer_name,
    'subid'    => $subid,
    'auth_key' => 't3u22mt1rld6@322m'
];

$ch2 = curl_init();
curl_setopt_array($ch2, [
    CURLOPT_URL            => 'https://tear1.world/api/receive.php',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($receive_data),
    CURLOPT_TIMEOUT        => 5,
]);
$result2   = curl_exec($ch2);
$httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);

$ok_receive = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

// 2) payload для CPAGetti
$args = [
    'api_key'   => CPAGETTI_API_KEY,
    'name'      => $name,
    'phone'     => $phone,
    'offer_id'  => OFFER_ID,
    'country'   => strtoupper($user_country),     // ISO-3166-1
    'lang'      => strtoupper($lang),             // ISO-639-1
    'ip'        => $ip,
    'sub1'      => $subid,                        // клік/саб
    'sub2'      => $buyer_id,                     // баєр/джерело
];

// Збережемо в сесію для можливого update
$_SESSION['lead'] = [
    'data'    => $args,         // усе, що потрібно для повторної відправки в CPAGetti
    'receive' => $receive_data, // payload для вашого receive.php
];

// Якщо receive НЕ ОК — в CPAGetti не шлемо; ведемо на дякую (юзер зможе виправити)
if (!$ok_receive) {
    @file_put_contents("cpagetti_receive_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header('Location: ' . THANKS_PAGE); exit;
}

// 3) Відправка у CPAGetti
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL            => CPAGETTI_API,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $args, // x-www-form-urlencoded
    CURLOPT_TIMEOUT        => 8,
    CURLOPT_HTTPHEADER     => [
        'User-Agent: ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0'),
        'Referer: '    . $referrer,
    ],
]);
$resp    = curl_exec($curl);
$errno   = curl_errno($curl);
$err     = curl_error($curl);
$status  = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

// Лог (опційно)
@file_put_contents("cpagetti_create.log", date("c")." | HTTP $status | CURL $errno:$err | BODY: $resp | ARGS: ".print_r($args, true)."\n", FILE_APPEND);

// Більшість інтеграцій перенаправляють на дякую незалежно від відповіді
header('Location: ' . THANKS_PAGE);
exit;

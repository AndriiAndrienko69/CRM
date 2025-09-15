<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// <input type="hidden" name="user_country" value="HU">
// <input type="hidden" name="offer_name" value="Urosaf">
// <input type="hidden" name="category" value="prostate">
// <input type="hidden" name="_sub_id_2" value="{sub_id_2}">
// <input type="hidden" name="_subid" value="{subid}">

// ---- Config ----
const API_URL  = "https://api.adcombo.com/api/v2/order/create/";
const API_KEY  = "315698e9a300555f0e1f5ce5325acc7a";
const OFFER_ID = 39968;    // TODO: за потреби заміни
const FLOW_ID  = 411628;   // rotator_id (якщо не треба — можна прибрати)
const THANKS   = "success.php";

// Режим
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

// =================== UPDATE (зі сторінки подяки) ===================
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

    // Якщо дубль/не ОК — у AdCombo не шлемо, але оновимо сесію й повернемо ok=1
    if (!$ok_receive) {
        @file_put_contents("adcombo_update_receive_errors.log", date('c')." | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        $_SESSION['lead']['receive'] = $receive_data;
        $saved = $lead['data'];           // повний payload для AdCombo, збережений на create
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        if (empty($saved['ip'])) $saved['ip'] = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]); exit;
    }

    // 2) якщо ОК — шлемо в AdCombo (GET-параметри)
    $args          = $lead['data'];
    $args['name']  = $new_name;
    $args['phone'] = $new_phone;
    if (empty($args['ip'])) $args['ip'] = $receive_data['ip'];

    // обов'язкові ключі підстрахуємо (раптом хтось почистив сесію)
    $args['api_key']      = $args['api_key']      ?? API_KEY;
    $args['offer_id']     = $args['offer_id']     ?? OFFER_ID;
    $args['country_code'] = $args['country_code'] ?? ($receive_data['country'] ?? '');
    $args['base_url']     = $args['base_url']     ?? ($_SERVER['REQUEST_URI'] ?? '');
    $args['referrer']     = $args['referrer']     ?? ($_SERVER['HTTP_REFERER'] ?? '');

    $url = API_URL . '?' . http_build_query($args);
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
    ]);
    $res     = curl_exec($curl);
    $curlErr = curl_error($curl);
    curl_close($curl);

    $decoded = json_decode($res, true);
    // оновимо сесію
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $args;

    if (is_array($decoded) && ($decoded['code'] ?? '') === 'ok') {
        echo json_encode(['ok' => 1, 'pp_response' => $decoded]); exit;
    } else {
        @file_put_contents("adcombo_update_errors.log", date('c')." | RESP: $res | CURL: $curlErr | URL: $url\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']); exit;
    }
}

// =================== CREATE (перша відправка з форми) ===================

$name         = $_POST['name']  ?? '';
$phone        = $_POST['phone'] ?? '';
$offer_name   = $_POST['offer_name'] ?? '';
$user_country = $_POST['user_country'] ?? '';
$category     = $_POST['category'] ?? '';

$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id = $_POST['_sub_id_2'] ?? '';

$ip        = getUserIP();
$referrer  = $_SERVER['HTTP_REFERER'] ?? '';
$base_url  = $_SERVER['REQUEST_URI'] ?? '';

if ($name === '' || $phone === '') {
    header('Location: /'); exit;
}

// 1) receive.php (антидубль)
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'ADCombo',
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
    CURLOPT_TIMEOUT        => 3,
]);
$result2   = curl_exec($ch2);
$httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);

$j = json_decode($result2, true);

// якщо чорний cписок — показуємо просту сторінку, без редіректів і без пікселя
if ($httpCode2 === 403 && is_array($j) && ($j['error'] ?? '') === 'blacklisted') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Thank You</title></head><body><h1>THANK YOU!</h1></body></html>';
    exit;
}

$ok = ($httpCode2 === 200 && is_array($j) && !empty($j['ok']));

// 2) Готуємо payload для AdCombo (GET)
$args = [
    'api_key'      => API_KEY,
    'name'         => $name,
    'phone'        => $phone,
    'offer_id'     => OFFER_ID,
    'country_code' => $user_country,
    'price'        => 59,                 // за потреби змінити/прибрати
    'base_url'     => $base_url,
    'ip'           => $ip,
    'referrer'     => $referrer,
    'clickid'      => $subid,
    'utm_campaign' => $buyer_id,          // макрос баєра
    'subacc2'      => $buyer_id,          // дубль у subacc2
    'rotator_id'   => FLOW_ID,            // якщо не треба — прибери
];

// Збережемо payload-и для можливого update
$_SESSION['lead'] = [
    'data'    => $args,         // усе, що потрібно для повторної відправки в AdCombo
    'receive' => $receive_data, // payload для receive.php
];

// Якщо receive НЕ ОК — в AdCombo не шлемо; ведемо на дякую (юзер зможе виправити)
if (!$ok) {
    @file_put_contents("adcombo_receive_errors.log", date('c')." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header('Location: ' . THANKS); exit;
}

// 3) Відправка в AdCombo
$url = API_URL . '?' . http_build_query($args);
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 3,
]);
$res     = curl_exec($curl);
$curlErr = curl_error($curl);
curl_close($curl);

$decoded = json_decode($res, true);

if (is_array($decoded) && ($decoded['code'] ?? '') === 'ok') {
    header('Location: ' . THANKS); exit;
} else {
    @file_put_contents("adcombo_errors.log", date('c')." | RESP: $res | CURL: $curlErr | URL: $url\n", FILE_APPEND);
    // можно теж просто вести на дякую:
    header('Location: ' . THANKS); exit;
}
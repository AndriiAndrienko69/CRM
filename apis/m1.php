<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

/*
  Приклад прихованих полів у формі:
  <input type="hidden" name="user_country" value="BG">
  <input type="hidden" name="offer_name" value="Cardioser">
  <input type="hidden" name="category" value="blood_pressure">
  <input type="hidden" name="_sub_id_2" value="{sub_id_2}">
  <input type="hidden" name="_subid" value="{subid}">
*/

// ---- M1 config ----
const M1_URL        = 'http://m1.top/send_order/';
const M1_REF        = 1026331;                               // <--  account_id
const M1_API_KEY    = '21a3b4dd83841d445b583cef0ca93ed7'; // <--  api_key
const M1_PRODUCT_ID = 2805;                                // <-- id офера/товару (змінити)
const THANKS_PAGE   = 'success.php';

// режим: create | update
$mode = (($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update') ? 'update' : 'create';

// працюємо лише з POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($mode === 'update') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => 0, 'error' => 'POST required']);
        exit;
    }
    header('Location: /'); exit;
}

// IP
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

    // Якщо дубль/не ОК — у M1 НЕ шлемо, але оновимо сесію і повернемо ok=1 (для галочки)
    if (!$ok_receive) {
        @file_put_contents("m1_update_receive_errors.log", date('c')." | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        $_SESSION['lead']['receive'] = $receive_data;
        $saved = $lead['data'];          // збережений payload для M1
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        if (empty($saved['ip'])) $saved['ip'] = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]); exit;
    }

    // 2) якщо ОК — шлемо в M1
    $payload = $lead['data'];
    $payload['name']  = $new_name;
    $payload['phone'] = $new_phone;
    $payload['ip']    = $receive_data['ip'] ?? getUserIP();

    // підстрахуємо обов'язкові
    $payload['ref']        = $payload['ref']        ?? M1_REF;
    $payload['api_key']    = $payload['api_key']    ?? M1_API_KEY;
    $payload['product_id'] = $payload['product_id'] ?? M1_PRODUCT_ID;

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => M1_URL,
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_FOLLOWLOCATION => 0,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload, // x-www-form-urlencoded
        CURLOPT_USERAGENT      => $_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0',
    ]);
    $resp    = curl_exec($ch);
    $errno   = curl_errno($ch);
    $err     = curl_error($ch);
    $status  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // оновимо сесію
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $payload;

    if ($errno === 0 && $status >= 200 && $status < 400) {
        echo json_encode(['ok' => 1, 'pp_response' => $resp]); exit;
    } else {
        @file_put_contents("m1_update_errors.log", date('c')." | HTTP $status | CURL $errno:$err | BODY: $resp\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']); exit;
    }
}

// =================== CREATE (перша відправка) ===================

$name         = $_POST['name']  ?? '';
$phone        = $_POST['phone'] ?? '';
$offer_name   = $_POST['offer_name'] ?? '';
$user_country = $_POST['user_country'] ?? ($_POST['country'] ?? '');
$category     = $_POST['category'] ?? '';

$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id = $_POST['_sub_id_2'] ?? null;

if ($name === '' || $phone === '') {
    header('Location: /'); exit;
}

$ip = getUserIP();

// 1) антидубль на вашому receive.php
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'M1',
    'offer'    => $offer_name,
    'subid'    => $subid,
    'auth_key' => 't3u22mt1rld6@322m',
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

$ok_receive = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

// 2) payload для M1
$payload = [
    'ref'        => M1_REF,
    'api_key'    => M1_API_KEY,
    'product_id' => M1_PRODUCT_ID,
    'phone'      => $phone,
    'name'       => $name,
    'ip'         => $ip,
    's'          => $subid,     // click/subid
    'w'          => $buyer_id,  // buyer/source
];

// збережемо в сесію (щоб success.php міг робити update)
$_SESSION['lead'] = [
    'data'    => $payload,      // усе для повторної відправки в M1
    'receive' => $receive_data, // payload для вашого receive.php
];

// Якщо receive НЕ ОК — у M1 не шлемо; ведемо на дякую (юзер зможе виправити)
if (!$ok_receive) {
    @file_put_contents("m1_receive_errors.log", date('c')." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header('Location: ' . THANKS_PAGE); exit;
}

// 3) відправка в M1
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => M1_URL,
    CURLOPT_HEADER         => 0,
    CURLOPT_RETURNTRANSFER => 1,
    CURLOPT_FOLLOWLOCATION => 0,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload, // x-www-form-urlencoded
    CURLOPT_USERAGENT      => $_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0',
]);
$resp    = curl_exec($ch);
$errno   = curl_errno($ch);
$err     = curl_error($ch);
$status  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// лог (опційно)
@file_put_contents("m1_create.log", date('c')." | HTTP $status | CURL $errno:$err | BODY: $resp | PAYLOAD: ".print_r($payload, true)."\n", FILE_APPEND);

// майже завжди ведемо на дякую
header('Location: ' . THANKS_PAGE);
exit;
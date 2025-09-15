<?php
session_start();
error_reporting(0);

// <input type="hidden" name="user_country" value="HU">
// <input type="hidden" name="offer_name" value="Urosaf">
// <input type="hidden" name="category" value="prostate">
// <input type="hidden" name="_sub_id_2" value="{sub_id_2}">
// <input type="hidden" name="_subid" value="{subid}">

// Працюємо тільки з POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { exit; }

// ---- Вхідні для режиму create/update
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

// Отримання IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// ======================= UPDATE (зі сторінки подяки) =======================
if ($mode === 'update') {
    header('Content-Type: application/json; charset=UTF-8');

    $lead = $_SESSION['lead'] ?? null;
    if (!$lead || empty($lead['data']) || empty($lead['receive'])) {
        echo json_encode(['ok' => 0, 'error' => 'No session lead data']);
        exit;
    }

    $new_name  = trim($_POST['name']  ?? '');
    $new_phone = trim($_POST['phone'] ?? '');
    if ($new_name === '' || $new_phone === '') {
        echo json_encode(['ok' => 0, 'error' => 'Name/phone required']);
        exit;
    }

    // 1) для вашого receive.php (антидубль/логіка)
    $receive_data          = $lead['receive'];
    $receive_data['name']  = $new_name;
    $receive_data['phone'] = $new_phone;
    if (empty($receive_data['ip'])) {
        $receive_data['ip'] = getUserIP();
    }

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

    // Якщо дубль/не ok — у Everad НЕ шлемо, але повертаємо ok=1 (щоб показати галочку)
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);
        // оновимо сесію, щоб відображались нові name/phone
        $_SESSION['lead']['receive'] = $receive_data;

        // Підготовка збережених даних Everad і оновлення тільки name/phone
        $saved = $lead['data'];
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) Якщо ok — готуємо дані для Everad і шлемо
    $params = $lead['data'];       // повний збережений payload для Everad (із UTM, sid, campaign_id тощо)
    $params['name']  = $new_name;  // міняємо тільки ці два
    $params['phone'] = $new_phone;
    $params['ip']    = $receive_data['ip']; // синхронно

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://tracker.rocketprofit.com/conversion/new');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    $result  = curl_exec($ch);
    $httpCode= curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Оновлюємо сесію на нові name/phone
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $params;

    if ($httpCode === 200) {
        $response = json_decode($result, true);
        if (isset($response['id'])) { $_SESSION['conversion_id'] = $response['id']; }
        echo json_encode(['ok' => 1, 'pp_response' => $response]);
    } else {
        @file_put_contents("lead_errors.log", date("Y-m-d H:i:s") . " | HTTP $httpCode | " . print_r($result, true) . "\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']);
    }
    exit;
}

// ======================= CREATE (перша відправка з форми) =======================

// Вхідні з форми
$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id    = $_POST['_sub_id_2'] ?? '';
$category    = $_POST['category'] ?? '';
$partner     = 'Everad';
$offer_name  = $_POST['offer_name'] ?? '';
$user_country= $_POST['user_country'] ?? '';
$auth_key    = 't3u22mt1rld6@322m';

$name        = $_POST['name'] ?? '';
$phone       = $_POST['phone'] ?? '';
$campaign_id = $_POST['campaign_id'] ?? '';    // якщо приходить з форми
$country_code= $_POST['country_code'] ?? '';   // не використовуємо, беремо user_country

$ip = getUserIP();

// 1) Антидубль/логіка на ваш сервер
$receive_data = [
  'name'     => $name,
  'phone'    => $phone,
  'country'  => $user_country,
  'ip'       => $ip,
  'category' => $category,
  'partner'  => $partner,
  'offer'    => $offer_name,
  'subid'    => $subid,
  'auth_key' => $auth_key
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

$ok = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

// 2) Підготуємо payload для Everad і збережемо в сесію (щоб success.php міг оновлювати)
$params = [
    'campaign_id'   => $campaign_id,
    'ip'            => $ip,
    'name'          => $name,
    'phone'         => $phone,
    'country_code'  => $user_country, // для Everad
    'sid5'          => $subid,
    'is_smart_form' => 1,
    'sid1'          => $buyer_id,
];

// Додамо UTM з referer (якщо є)
$referer_query = [];
if (!empty($_SERVER['HTTP_REFERER'])) {
    $parsed_q = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
    if ($parsed_q) { parse_str($parsed_q, $referer_query); }
}
$params = array_merge($params, $referer_query);

// Зберігаємо в сесію payload-и
$_SESSION['lead'] = [
    'data'    => $params,       // усе, що потрібно для повторної відправки в Everad
    'receive' => $receive_data, // payload для вашого receive.php
];

// Якщо не ок — НЕ шлемо в Everad, йдемо на success (юзер зможе виправити)
if (!$ok) {
    @file_put_contents("server_lead_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header("Location: success.php");
    exit;
}

// 3) Запит до Everad
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://tracker.rocketprofit.com/conversion/new');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

$result  = curl_exec($ch);
$httpCode= curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $response = json_decode($result, true);
    if (isset($response['id'])) {
        $_SESSION['conversion_id'] = $response['id'];
    }
} else {
    @file_put_contents("lead_errors.log", date("Y-m-d H:i:s") . " | HTTP $httpCode | " . print_r($result, true) . "\n", FILE_APPEND);
    // За бажанням можна повертати на success і дозволити виправити, а не назад:
    // header('Location: success.php?error=1'); exit;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php') . '?error=1');
    exit;
}


$_SESSION['lead'] = [
    // Оригінал усього, що шлеться в ПП (щоб можна було перевикористати)
    'data'        => $params,

    // Те, що потрібно для receive.php 
    'receive'     => [
        'name'     => $name,
        'phone'    => $phone,
        'country'  => $user_country,
        'ip'       => $ip,
        'category' => $category,
        'partner'  => $partner,
        'offer'    => $offer_name,
        'subid'    => $subid,
        'auth_key' => 't3u22mt1rld6@322m',
    ],
];

// Фінальний редірект на сторінку подяки
header("Location: success.php");
exit;

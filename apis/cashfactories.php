<?php
session_start();
error_reporting(0);

// Працюємо тільки з POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit;
}

// --- Безпечний IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Постав URL CashFactories push.json (можна лишити один).
 * Приклад: https://cashfactories.com/api/wm/push.json?id=3157-4b8859f7823b1159bf14a6b6ae830339&offer=2672&flow=25304
 */
$urls = [
    "https://cashfactories.com/api/wm/push.json?id=REPLACE_ID&offer=REPLACE_OFFER&flow=REPLACE_FLOW",
];

// Режим роботи
$mode = (($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update') ? 'update' : 'create';


// ===================== UPDATE (зі сторінки подяки) =====================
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

    // 1) для receive.php (антидубль)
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
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);
        // нічого в CashFactories не шлемо, але сесію оновимо
        $_SESSION['lead']['receive'] = $receive_data;
        $tmp = $lead['data'];
        $tmp['name']  = $new_name;
        $tmp['phone'] = $new_phone;
        $_SESSION['lead']['data'] = $tmp;
        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) Якщо ок — готуємо дані для CashFactories і шлемо
    $data          = $lead['data'];     // повний payload, збережений при create
    $data['name']  = $new_name;
    $data['phone'] = $new_phone;
    if (isset($data['phonecc'])) {
        $data['phone'] = ($data['phonecc'] ?? '') . ($data['phone'] ?? '');
    }
    $data['ip']     = $receive_data['ip'];
    $data['ua']     = $_SERVER['HTTP_USER_AGENT'] ?? ($data['ua'] ?? '');
    $data['domain'] = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_X_HOST'] ?? $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ($data['domain'] ?? '');

    $payload = http_build_query($data);
    $sent_ok = false; $resp = null;

    foreach ($urls as $url) {
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 65);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($curl, CURLOPT_USERAGENT, $_SERVER["HTTP_USER_AGENT"] ?? '');
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        $exec = curl_exec($curl);
        curl_close($curl);

        $decoded = json_decode($exec, true);
        if (is_array($decoded)) {
            $sent_ok = true; $resp = $decoded; break;
        }
    }

    // оновлюємо сесію
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $data;

    echo json_encode($sent_ok ? ['ok' => 1, 'pp_response' => $resp]
                              : ['ok' => 0, 'error' => 'Partner API error']);
    exit;
}


// ===================== CREATE (перша відправка) =====================

// Вхідні з форми
$name         = $_POST['name'] ?? '';
$phone        = $_POST['phone'] ?? '';
$category     = $_POST['category'] ?? '';
$buyer_id     = $_POST['_sub_id_2'] ?? '';  // піде в utm_campaign
$subid        = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$offer_name   = $_POST['offer_name'] ?? '';
$user_country = $_POST['user_country'] ?? '';
$ip           = getUserIP();

// 1) Спочатку — receive.php (антидубль/логіка)
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'CashFactories',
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

$ok = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

// Якщо не ок — НЕ шлемо в CashFactories, йдемо на success
if (!$ok) {
    file_put_contents("server_lead_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header("Location: success.php");
    exit;
}

// 2) Якщо ок — готуємо дані для CashFactories і шлемо
$data = $_POST;

// Проставимо корисні технічні поля
$data['subid']       = $subid;               // клік-тег
$data['utm_campaign']= $buyer_id;            // buyer_id → utm_campaign
$data['ip']          = $ip;
$data['ua']          = $_SERVER['HTTP_USER_AGENT'] ?? '';
$data['domain']      = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_X_HOST'] ?? $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';

if (isset($data['phonecc'])) {
    $data['phone'] = ($data['phonecc'] ?? '') . ($data['phone'] ?? '');
}

$payload = http_build_query($data);
$result  = null;

foreach ($urls as $url) {
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_TIMEOUT, 65);
    curl_setopt($curl, CURLOPT_POST, 1);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($curl, CURLOPT_USERAGENT, $_SERVER["HTTP_USER_AGENT"] ?? '');
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

    $exec    = curl_exec($curl);
    $decoded = json_decode($exec, true);
    curl_close($curl);

    if (is_array($decoded)) {
        $result = $decoded;
        break;
    }
}

// Додамо GET-параметри у фінальний редірект
if (!is_array($result)) { $result = []; }
if (!empty($_GET)) { $result = array_merge($result, $_GET); }

// Збережемо в сесію для можливого апдейту на success.php
$_SESSION['lead'] = [
    'data'    => $data,        // усе, що летіло у CashFactories (щоб перевикористати)
    'receive' => $receive_data // пейлоад для вашого receive.php
];

// Фінальний редірект
header("Location: success.php?" . http_build_query($result));
exit;
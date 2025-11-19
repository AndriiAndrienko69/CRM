<?php
session_start();
error_reporting(0);

// Працюємо тільки з POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { exit; }

// ======================= КОНФІГ DRCASH =======================
$DRCASH_TOKEN       = 'ODBKMJK3NZETNZQYMS00MTNKLWFHYJQTM2U5ZJAYZJQ2MZBJ';
$DRCASH_STREAM_CODE = 'kltd2w';

// ---- Режим create/update
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

// Отримання IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Функція відправки ліда в dr.cash
function sendToDrCash(array $payload, $token) {
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://order.drcash.sh/v1/order");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 7);

    $response   = curl_exec($ch);
    $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $body       = substr($response, $headerSize);
    curl_close($ch);

    $bodyJson = json_decode($body, true);

    return [
        'http_code' => $httpCode,
        'response_raw' => $response,
        'body' => $body,
        'json' => $bodyJson
    ];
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

    // Якщо дубль/не ok — у dr.cash НЕ шлемо, але повертаємо ok=1 (щоб показати галочку)
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        // оновимо сесію, щоб відображались нові name/phone
        $_SESSION['lead']['receive'] = $receive_data;

        // Оновимо збережений payload dr.cash: тільки ім'я/телефон
        $saved = $lead['data'];
        if (isset($saved['client'])) {
            $saved['client']['name']  = $new_name;
            $saved['client']['phone'] = $new_phone;
        }
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) Якщо ok — готуємо дані для dr.cash і шлемо
    $params = $lead['data'];                 // повний збережений payload для dr.cash
    if (isset($params['client'])) {
        $params['client']['name']  = $new_name;
        $params['client']['phone'] = $new_phone;
        if (empty($params['client']['ip']) && !empty($receive_data['ip'])) {
            $params['client']['ip'] = $receive_data['ip'];
        }
    }

    $sendRes = sendToDrCash($params, $DRCASH_TOKEN);
    $httpCode = $sendRes['http_code'];

    // Оновлюємо сесію
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $params;

    if ($httpCode === 200) {
        // Можеш зберегти id замовлення, якщо воно є в json
        $respJson = $sendRes['json'] ?? [];
        if (isset($respJson['id'])) {
            $_SESSION['conversion_id'] = $respJson['id'];
        }
        echo json_encode(['ok' => 1, 'pp_response' => $respJson]);
    } else {
        @file_put_contents(
            "lead_errors.log",
            date("Y-m-d H:i:s") . " | UPDATE | HTTP $httpCode | " . print_r($sendRes['response_raw'], true) . "\n",
            FILE_APPEND
        );
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']);
    }
    exit;
}

// ======================= CREATE (перша відправка з форми) =======================

// Вхідні з форми / кук
$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id    = $_POST['_sub_id_2'] ?? '';     // наприклад в sub2
$category    = $_POST['category'] ?? '';
$partner     = 'DrCash';
$offer_name  = $_POST['offer_name'] ?? '';
$user_country= $_POST['user_country'] ?? '';
$auth_key    = 't3u22mt1rld6@322m';

$name        = $_POST['name'] ?? '';
$phone       = $_POST['phone'] ?? '';

$ip = getUserIP();

// 1) Антидубль/логіка на вашому сервері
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

// 2) Підготуємо payload для dr.cash і збережемо в сесію
$post_fields = [
    'stream_code' => $DRCASH_STREAM_CODE,
    'client'      => [
        'phone'   => $phone,
        'name'    => $name,
        'ip'      => $ip,
        'country' => $user_country,
    ],
    'sub1' => $subid,
    'sub2' => $buyer_id
];

// можна додати ще UTM-и з реферера в якісь sub* або залишити як є
// (dr.cash їх як UTM не розбере, але для себе можна)
$referer_query = [];
if (!empty($_SERVER['HTTP_REFERER'])) {
    $parsed_q = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
    if ($parsed_q) { parse_str($parsed_q, $referer_query); }
}

// Зберігаємо в сесію payload-и
$_SESSION['lead'] = [
    'data'    => $post_fields,   // усе, що потрібно для повторної відправки в dr.cash
    'receive' => $receive_data,  // payload для receive.php
];

// Якщо не ок — НЕ шлемо в dr.cash, йдемо на success (юзер зможе виправити)
if (!$ok) {
    @file_put_contents("server_lead_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header("Location: success.php");
    exit;
}

// 3) Запит до dr.cash
$sendRes = sendToDrCash($post_fields, $DRCASH_TOKEN);
$httpCode = $sendRes['http_code'];

if ($httpCode === 200) {
    $respJson = $sendRes['json'] ?? [];
    if (isset($respJson['id'])) {
        $_SESSION['conversion_id'] = $respJson['id'];
    }
} else {
    @file_put_contents(
        "lead_errors.log",
        date("Y-m-d H:i:s") . " | CREATE | HTTP $httpCode | " . print_r($sendRes['response_raw'], true) . "\n",
        FILE_APPEND
    );
    // при помилці — повертаємо на форму з ?error=1
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php') . '?error=1');
    exit;
}

// Фінальний редірект на сторінку подяки
header("Location: success.php");
exit;
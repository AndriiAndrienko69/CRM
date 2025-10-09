<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// <input type="hidden" name="user_country" value="HU">
// <input type="hidden" name="offer_name" value="Urosaf">
// <input type="hidden" name="category" value="prostate">
// <input type="hidden" name="_sub_id_2" value="{sub_id_2}">
// <input type="hidden" name="_subid" value="{subid}">

// Lemonad API integration
const API_URL         = 'https://sendmelead.com/api/v3/lead/add';
const OFFER_ID        = '0d6130cd-306c-4590549d8c';
const WEBMASTER_TOKEN = '7e828fcefbe5787e1d8125679f06a094';
const NAME_FIELD      = 'name';
const PHONE_FIELD     = 'phone';
const COST            = 280;

// Redirect targets
$urlForNotPost             = 'index.html';
$urlForEmptyRequiredFields = 'index.html';
$urlForNotJson             = 'index.html';
$urlSuccess                = 'success.php';

// Режим: create | update
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

// Працюємо лише з POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($mode === 'update') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => 0, 'error' => 'POST required']);
        exit;
    }
    header('Location: '.$urlForNotPost);
    exit;
}

// Safe IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function writeToLog(array $data, $response, $prefix = 'log') {
    $log  = date("c").PHP_EOL.
            "----------- DATA -------------".PHP_EOL.
            print_r($data, true) .PHP_EOL.
            "----------- RESPONSE ---------".PHP_EOL.
            (is_string($response) ? $response : print_r($response, true)) .PHP_EOL.
            "----------- END --------------".PHP_EOL;
    @file_put_contents("./{$prefix}_".date("Y-m-d").".log", $log, FILE_APPEND);
}

// ======================= UPDATE (зі сторінки подяки) =======================
if ($mode === 'update') {
    header('Content-Type: application/json; charset=UTF-8');

    $lead = $_SESSION['lead'] ?? null;
    if (!$lead || empty($lead['data']) || empty($lead['receive'])) {
        echo json_encode(['ok' => 0, 'error' => 'No session lead data']);
        exit;
    }

    $new_name  = trim($_POST[NAME_FIELD]  ?? '');
    $new_phone = trim($_POST[PHONE_FIELD] ?? '');
    if ($new_name === '' || $new_phone === '') {
        echo json_encode(['ok' => 0, 'error' => 'Name/phone required']);
        exit;
    }

    // 1) антидубль/ваш receive.php
    $receive_data            = $lead['receive'];
    $receive_data['name']    = $new_name;
    $receive_data['phone']   = $new_phone;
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

    $j = json_decode($result2, true);

    if ($httpCode2 === 403 && is_array($j) && ($j['error'] ?? '') === 'blacklisted') {
        http_response_code(403);
        echo json_encode(['ok' => 0, 'error' => 'blacklisted']);
        exit;
    }

    $ok_receive = ($httpCode2 === 200 && is_array($j) && !empty($j['ok']));


    // Якщо дубль/не ОК — у LemonAD не шлемо, але оновимо сесію і повернемо ok=1
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        $_SESSION['lead']['receive'] = $receive_data;
        $saved = $lead['data'];
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        if (empty($saved['ip'])) $saved['ip'] = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) якщо OK — шлемо в LemonAD (JSON)
    $args          = $lead['data']; // повний збережений payload
    $args['name']  = $new_name;
    $args['phone'] = $new_phone;
    if (empty($args['ip'])) $args['ip'] = $receive_data['ip'];

    $payload = json_encode($args, JSON_UNESCAPED_UNICODE);
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
            'X-Token: ' . WEBMASTER_TOKEN,
        ],
        CURLOPT_TIMEOUT        => 5,
    ]);

    $result   = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($curl);
    curl_close($curl);

    writeToLog($args, $result, 'lemonad_update');

    // оновимо сесію
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $args;

    if ($httpCode === 200) {
        $decoded = json_decode($result, true);
        echo json_encode(['ok' => 1, 'pp_response' => $decoded]);
    } else {
        @file_put_contents("lemonad_response.log", date("c")." | UPDATE HTTP $httpCode | CURL: $curlErr | BODY: $result\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']);
    }
    exit;
}

// ======================= CREATE (перша відправка з форми) =======================

// Загальні поля
$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }

$buyer_id     = $_POST['_sub_id_2'] ?? null;
$category     = $_POST['category']   ?? '';
$offer_name   = $_POST['offer_name'] ?? '';
$user_country = $_POST['user_country'] ?? '';

if (empty($_POST[NAME_FIELD]) || empty($_POST[PHONE_FIELD])) {
    header('Location: '.$urlForEmptyRequiredFields);
    exit;
}

$ip        = getUserIP();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referrer  = $_SERVER['HTTP_REFERER']   ?? '';

$name  = $_POST[NAME_FIELD];
$phone = $_POST[PHONE_FIELD];

// 1) антидубль/ваш receive.php
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'LemonAD',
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
if ($result2 === false) {
    @file_put_contents("server_lead_errors.log", date("c")." | CURL ERR ".curl_error($ch2)."\n", FILE_APPEND);
}
curl_close($ch2);

$ok = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

if ($httpCode2 === 403 && isset($j['error']) && $j['error'] === 'blacklisted') {
    // Відповідь одразу користувачу без редіректу
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Thank You</title>
</head>
<body>
  <h1>THANK YOU!</h1>
</body>
</html>';
    exit;
}

// 2) якщо OK — підготуємо JSON для LemonAD
$args = [
    'name'      => $name,
    'phone'     => $phone,
    'offerId'   => OFFER_ID,
    'domain'    => "http://" . ($_SERVER["HTTP_HOST"] ?? '') . ($_SERVER["REQUEST_URI"] ?? ''),
    'ip'        => $ip,

    // UTM / tracking
    'utm_campaign' => $_POST['utm_campaign'] ?? null,
    'utm_content'  => $_POST['utm_content']  ?? null,
    'utm_medium'   => $buyer_id,    // передаємо buyer_id
    'utm_source'   => $_POST['utm_source']   ?? null,
    'utm_term'     => $_POST['utm_term']     ?? null,
    'clickid'      => $subid,       // subid
    'fbpxl'        => $_POST['fbpxl'] ?? null,

    'cost'         => COST,
    // можна додати свої поля тут за потреби
];

// Збережемо payload-и для можливого update
$_SESSION['lead'] = [
    'data'    => $args,         // повний payload для LemonAD
    'receive' => $receive_data, // payload для вашого receive.php
];

if (!$ok) {
    @file_put_contents("server_lead_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header('Location: '.$urlSuccess);
    exit;
}

// 3) Відправка в LemonAD
$payload = json_encode($args, JSON_UNESCAPED_UNICODE);
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL            => API_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload),
        'X-Token: ' . WEBMASTER_TOKEN,
    ],
    CURLOPT_TIMEOUT        => 3,
]);

$result   = curl_exec($curl);
$curlErr  = curl_error($curl);
curl_close($curl);

writeToLog($args, $result, 'lemonad_create');

$decoded = json_decode($result, true);
if ($decoded === null) {
    header('Location: '.$urlForNotJson);
    exit;
}

// Success redirect (залишаю як у тебе: додаємо трохи параметрів)
$parameters = [
    'fbpxl' => $args['fbpxl'],
    'name'  => $args['name'],
    'phone' => $args['phone'],
];
$urlSuccess .= '?' . http_build_query($parameters);
header('Location: '.$urlSuccess);
exit;
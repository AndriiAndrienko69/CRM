<?php
/**
 * Adbrt short-lead API — create + update (success.php)
 * POST create:  action="adbrt.php"
 * POST update:  action="adbrt.php?mode=update"   (тільки name/phone)
 */
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// =============== CONFIG ===================
// API з доки:
const API_URL_BASE   = 'https://trk.adbrt.network/api/v2/affiliate/leads';
const API_KEY        = '75f6b956057ac0533684b574999201529a9609f1';
const AFFILIATE_ID   = '1376';                         // static affiliate_id
const OFFER_ID       = '561';                           // !!! offer_id в Adbrt
const GOAL_ID        = '813';                           // !!! goal_id з Goals Pending
const NAME_FIELD     = 'name';
const PHONE_FIELD    = 'phone';

// Redirect targets
$urlForNotPost             = 'index.html';
$urlForEmptyRequiredFields = 'index.html';
$urlForNotJson             = 'index.html';
$urlSuccess                = 'success.php';

// Режим: create | update
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

// ================= HELPER FUNCTIONS =================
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

// ================== UPDATE ==================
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

    // --- антидубль receive.php ---
    $receive_data = $lead['receive'];
    $receive_data['name']  = $new_name;
    $receive_data['phone'] = $new_phone;
    if (empty($receive_data['ip'])) $receive_data['ip'] = getUserIP();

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

    // Якщо дубль — не шлемо в Adbrt, але зберігаємо сесію
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        $_SESSION['lead']['receive'] = $receive_data;
        $saved = $lead['data'];
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // --- якщо OK — шлемо оновлені дані в Adbrt ---
    $args = $lead['data'];
    $args['name']  = $new_name;
    $args['phone'] = $new_phone;
    if (empty($args['ip'])) $args['ip'] = $receive_data['ip'];

    // payload під Adbrt
    $payloadArray = [
        'offer_id'     => OFFER_ID,
        'affiliate_id' => AFFILIATE_ID,
        'phone'        => $args['phone'],
        'firstname'    => $args['name'],
        'conv_status'  => 'pending',
        'goal_id'      => GOAL_ID,
        'aff_click_id' => $args['subid']     ?? null, // клік ід
        'sub_id1'      => $args['buyer_id']  ?? null, // вебнейм 
    ];

    // прибираємо null-и, щоб не засмічувати запит
    $payloadArray = array_filter($payloadArray, static fn($v) => $v !== null && $v !== '');

    $payload = json_encode($payloadArray, JSON_UNESCAPED_UNICODE);

    $url = API_URL_BASE . '?api-key=' . urlencode(API_KEY);

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 5,
    ]);
    $result   = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($curl);
    curl_close($curl);

    writeToLog($payloadArray, $result, 'adbrt_update');

    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $args;

    if ($httpCode === 200) {
        $decoded = json_decode($result, true);
        echo json_encode(['ok' => 1, 'pp_response' => $decoded]);
    } else {
        @file_put_contents("adbrt_response.log", date("c")." | UPDATE HTTP $httpCode | CURL: $curlErr | BODY: $result\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']);
    }
    exit;
}

// ================== CREATE ==================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: '.$urlForNotPost);
    exit;
}

if (empty($_POST[NAME_FIELD]) || empty($_POST[PHONE_FIELD])) {
    header('Location: '.$urlForEmptyRequiredFields);
    exit;
}

// Основні поля
$subid        = $_POST['_subid']      ?? ($_COOKIE['_subid'] ?? ''); // aff_click_id
$buyer_id     = $_POST['_sub_id_2']   ?? null;                       // sub_id1
$category     = $_POST['category']    ?? '';
$offer_name   = $_POST['offer_name']  ?? '';
$user_country = $_POST['user_country'] ?? '';

$ip        = getUserIP();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referrer  = $_SERVER['HTTP_REFERER']   ?? '';

$name  = $_POST[NAME_FIELD];
$phone = $_POST[PHONE_FIELD];

// --- антидубль receive.php ---
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'Adbrt',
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
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Thank You</title></head><body><h1>THANK YOU!</h1></body></html>';
    exit;
}

// --- JSON для Adbrt ---
$args = [
    'name'      => $name,
    'phone'     => $phone,
    'ip'        => $ip,
    'subid'     => $subid,
    'buyer_id'  => $buyer_id
];

$_SESSION['lead'] = [
    'data'    => $args,
    'receive' => $receive_data,
];

// якщо антидубль не пройшов — просто редірект
if (!$ok) {
    @file_put_contents("server_lead_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header('Location: '.$urlSuccess);
    exit;
}

// --- Відправка в adbrt ---
$payloadArray = [
    'offer_id'     => OFFER_ID,
    'affiliate_id' => AFFILIATE_ID,
    'phone'        => $args['phone'],
    'firstname'    => $args['name'],
    'conv_status'  => 'pending',
    'goal_id'      => GOAL_ID,
    'aff_click_id' => $args['subid']    ?? null,
    'sub_id1'      => $args['buyer_id'] ?? null,
];

$payloadArray = array_filter($payloadArray, static fn($v) => $v !== null && $v !== '');
$payload = json_encode($payloadArray, JSON_UNESCAPED_UNICODE);

$url = API_URL_BASE . '?api-key=' . urlencode(API_KEY);

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 3,
]);
$result   = curl_exec($curl);
$curlErr  = curl_error($curl);
curl_close($curl);

writeToLog($payloadArray, $result, 'adbrt_create');

$decoded = json_decode($result, true);
if ($decoded === null) {
    header('Location: '.$urlForNotJson);
    exit;
}

// --- Redirect success ---
$parameters = [
    'name'  => $args['name'],
    'phone' => $args['phone'],
];
$urlSuccess .= '?' . http_build_query($parameters);
header('Location: '.$urlSuccess);
exit;
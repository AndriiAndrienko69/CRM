<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
error_reporting(0);

/**
 * TL API handler (create/update)
 * POST https://api.cpa.tl/api/lead/send
 *
 * Body (JSON або x-www-form-urlencoded): 
 *   phone, oid, country, name, sub1, sub2, ip_address
 *   + key (токен)
 */

// ================= CONFIG =================
const TL_API_URL  = 'http://api.cpa.tl/api/lead/send';
const TL_TOKEN    = 'JDgUEeiwLse2on8FFfu7LoKzYLnBvpNoliUwjkDAc9vvwhhk3hZI5vaQB3Sr'; 
const TL_OID      = 'YOUR_OFFER_ID_OR_UUID_HERE'; // <-- встав Offer ID

const SUCCESS_PAGE = 'success.php';

// ============== HELPERS ==============
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function writeLog($file, $data) {
    @file_put_contents($file, date('c') . ' | ' . (is_string($data) ? $data : print_r($data, true)) . "\n", FILE_APPEND);
}

// ============== MODE / METHOD GUARD ==============
$mode = (($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update') ? 'update' : 'create';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($mode === 'update') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => 0, 'error' => 'POST required']);
        exit;
    }
    header('Location: /'); exit;
}

// ============== UPDATE (from success page) ==============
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

    // 1) антидубль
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

    $j = json_decode($result2, true);
    $ok_receive = ($httpCode2 === 200 && is_array($j) && !empty($j['ok']));

    if (!$ok_receive) {
        writeLog('server_lead_update_errors.log', "HTTP $httpCode2 | $result2");
        $_SESSION['lead']['receive'] = $receive_data;

        $saved = $lead['data'];
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        if (empty($saved['ip_address']) && !empty($receive_data['ip'])) $saved['ip_address'] = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) оновлення в TL (JSON) — додаємо обов'язкові поля
    $args = $lead['data'];
    $args['key']   = TL_TOKEN;
    $args['oid']   = TL_OID;
    $args['name']  = $new_name;
    $args['phone'] = $new_phone;

    // якщо раніше зберігали country як TL-гео — мапимо
    if (!empty($args['country']) && empty($args['geo'])) {
        $args['geo'] = strtoupper($args['country']);
    }

    $payload = json_encode($args, JSON_UNESCAPED_UNICODE);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => TL_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 8,
    ]);
    $resp     = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr     = curl_error($ch);
    curl_close($ch);

    writeLog('tl_update.log', ['req' => $args, 'http' => $httpCode, 'resp' => $resp, 'curl' => $cerr]);

    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $args;

    if ($httpCode >= 200 && $httpCode < 300) {
        $decoded = json_decode($resp, true);
        echo json_encode(['ok' => 1, 'pp_response' => $decoded]);
    } else {
        echo json_encode(['ok' => 0, 'error' => 'Partner API error', 'http' => $httpCode]);
    }
    exit;
}

// ============== CREATE (first submit) ==============
$name         = trim($_POST['name']  ?? '');
$phone        = trim($_POST['phone'] ?? '');
$category     = $_POST['category']     ?? '';
$offer_name   = $_POST['offer_name']   ?? '';
$user_country = strtoupper(trim($_POST['user_country'] ?? '')); // джерело країни
$ip           = getUserIP();

$subid    = $_POST['_subid']    ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id = $_POST['_sub_id_2'] ?? '';

if ($name === '' || $phone === '') { header('Location: /'); exit; }

// 1) антидубль
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'TrafficLight',
    'offer'    => $offer_name,
    'subid'    => $subid ?: null,
    'auth_key' => 't3u22mt1rld6@322m',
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

$j = json_decode($result2, true);
$ok_receive = ($httpCode2 === 200 && is_array($j) && !empty($j['ok']));

$args = [
    'key'    => TL_TOKEN,
    'oid'    => TL_OID,
    'id'     => (string) round(microtime(true) * 1000), // унікальний ID
    'phone'  => $phone,
    'name'   => $name !== '' ? $name : null,
    'country'    => $user_country,     
    'sub1'       => $subid ?: null,
    'sub2'       => $buyer_id ?: null,
    'ip_address' => $ip,
];

// збережемо для можливого update
$_SESSION['lead'] = [
    'data'    => $args,
    'receive' => $receive_data,
];

// якщо антидубль не ок — у TL не шлемо, ведемо на «дякую»
if (!$ok_receive) {
    writeLog('server_lead_errors.log', "HTTP $httpCode2 | $result2");
    header('Location: ' . SUCCESS_PAGE);
    exit;
}

// 3) шлемо у TL
$payload = json_encode($args, JSON_UNESCAPED_UNICODE);
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => TL_API_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 8,
]);
$resp     = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cerr     = curl_error($ch);
curl_close($ch);

writeLog('tl_create.log', ['req' => $args, 'http' => $httpCode, 'resp' => $resp, 'curl' => $cerr]);

header('Location: ' . SUCCESS_PAGE);
exit;
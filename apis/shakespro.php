<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// ==================== CONFIG ====================
const SHAKES_API_KEY = '2dd93893d42a1564aad47ec6f0c6db4f';
const SHAKES_DOMAIN  = 'shakes.pro';
const OFFER_ID       = '18728';
const LANDING_URL    = 'landing.com';

const SUCCESS_PAGE = 'success.php';
const ERROR_PAGE   = 'index.html';

// Anti-duplicate
const RECEIVE_URL  = 'https://tear1.world/api/receive.php';
const RECEIVE_AUTH = 't3u22mt1rld6@322m';

const NAME_FIELD  = 'name';
const PHONE_FIELD = 'phone';

// Mode
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

// safe IP getter
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function writeToLog($data, $response, $prefix) {
    $log = date("c")."\n----- DATA ------\n".print_r($data, true)
         ."\n----- RESPONSE ------\n".$response."\n----------------------\n";
    @file_put_contents("./{$prefix}_".date("Y-m-d").".log", $log, FILE_APPEND);
}

// ========================= UPDATE =========================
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

    // --------- 1) Anti-duplicate ---------
    $receive_data = $lead['receive'];
    $receive_data['name']  = $new_name;
    $receive_data['phone'] = $new_phone;

    if (empty($receive_data['ip'])) {
        $receive_data['ip'] = getUserIP();
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => RECEIVE_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($receive_data),
        CURLOPT_TIMEOUT => 5,
    ]);
    $result = curl_exec($ch);
    $code   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $j = json_decode($result, true);

    if ($code === 403 && isset($j['error']) && $j['error'] === 'blacklisted') {
        http_response_code(403);
        echo json_encode(['ok' => 0, 'error' => 'blacklisted']);
        exit;
    }

    $ok_receive = ($code === 200 && is_array($j) && !empty($j['ok']));

    if (!$ok_receive) {
        // update only session
        $_SESSION['lead']['receive'] = $receive_data;
        $_SESSION['lead']['data']['name']  = $new_name;
        $_SESSION['lead']['data']['phone'] = $new_phone;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // --------- 2) Send updated lead to SHAKES ---------
    $args = $lead['data'];
    $args['name']  = $new_name;
    $args['phone'] = $new_phone;

    $order = [
        'createdAt' => date('Y-m-d H:i:s'),
        'offerId'     => OFFER_ID,
        'landingUrl'  => LANDING_URL,
        'ip'          => $args['ip'],
        'userAgent'   => $args['userAgent'],
        'name'        => $args['name'],
        'phone'       => $args['phone'],
        'countryCode' => $args['country'],
        'sub1'        => $args['subid'],     // subid
        'sub2'        => $args['buyerid'],   // buyerid
    ];

    $url = "http://".SHAKES_DOMAIN."?r=/api/order/in&key=".SHAKES_API_KEY;

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $order,
        CURLOPT_TIMEOUT => 5,
    ]);

    $resp = curl_exec($curl);
    curl_close($curl);

    writeToLog($order, $resp, 'shakes_update');

    $decoded = json_decode($resp, true);

    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $args;

    echo json_encode([
        'ok' => ($decoded['status'] ?? '') === 'ok',
        'response' => $decoded
    ]);
    exit;
}

// ========================= CREATE =========================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ".ERROR_PAGE);
    exit;
}

$name  = trim($_POST[NAME_FIELD]  ?? '');
$phone = trim($_POST[PHONE_FIELD] ?? '');

if ($name === '' || $phone === '') {
    header("Location: ".ERROR_PAGE);
    exit;
}

$subid     = $_POST['_subid']     ?? ($_COOKIE['_subid'] ?? '');
$buyerid   = $_POST['_sub_id_2']  ?? null;
$country   = $_POST['country']    ?? ($_POST['user_country'] ?? '');
$category  = $_POST['category']   ?? '';
$offername = $_POST['offer_name'] ?? '';

$ip        = getUserIP();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referrer  = $_SERVER['HTTP_REFERER']   ?? '';

// --------- 1) Anti-duplicate ---------
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'Shakes',
    'offer'    => $offername,
    'subid'    => $subid,
    'auth_key' => RECEIVE_AUTH,
];

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => RECEIVE_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($receive_data),
    CURLOPT_TIMEOUT => 5,
]);

$result = curl_exec($ch);
$code   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$j = json_decode($result, true);
$ok = ($code === 200 && $j && !empty($j['ok']));

if ($code === 403 && isset($j['error']) && $j['error'] === 'blacklisted') {
    header('Content-Type: text/html; charset=UTF-8');
    echo "<h1>THANK YOU!</h1>";
    exit;
}

// --------- 2) Build Shakes order ---------
$args = [
    'name'     => $name,
    'phone'    => $phone,
    'ip'       => $ip,
    'country'  => $country,
    'subid'    => $subid,
    'buyerid'  => $buyerid,
    'referrer' => $referrer,
    'userAgent'=> $userAgent,
];

// save for UPDATE
$_SESSION['lead'] = [
    'data'    => $args,
    'receive' => $receive_data,
];

if (!$ok) {
    header("Location: ".SUCCESS_PAGE);
    exit;
}

$order = [
    'createdAt'   => date('Y-m-d H:i:s'),
    'offerId'     => OFFER_ID,
    'landingUrl'  => LANDING_URL,
    'ip'          => $ip,
    'userAgent'   => $userAgent,
    'name'        => $name,
    'phone'       => $phone,
    'countryCode' => $country,
    'sub1'        => $subid,
    'sub2'        => $buyerid,
];

$url = "http://".SHAKES_DOMAIN."?r=/api/order/in&key=".SHAKES_API_KEY;

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $order,
    CURLOPT_TIMEOUT => 5,
]);

$resp = curl_exec($curl);
curl_close($curl);

writeToLog($order, $resp, 'shakes_create');

// --------- 3) Redirect ---------
header("Location: ".SUCCESS_PAGE);
exit;
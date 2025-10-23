<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
error_reporting(0);

/**
 * INB API handler (create/update)
 * POST https://api.inb.bio/r/v1/order/store
 * Headers: X-INB-Par-Key: Bearer <TOKEN>
 *
 * Body: phone (req), oid (req), geo (req), name (opt)
 */

// ================= CONFIG =================
const INB_API_URL  = 'https://api.inb.bio/r/v1/order/store';
const INB_TOKEN    = 'Bearer 241|szhbMj7ASrfxJbX6LbabiSo8NOnEdqDX0f7eMVhn'; 
const INB_OID      = 'YOUR_OFFER_ID_OR_UUID_HERE'; // <-- встав свій Offer ID/UUID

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

    // 1) антидубль -> receive.php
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

    // Якщо не ок — у INB не шлемо, але оновлюємо сесію й повертаємо ok=1 (щоб показати чекмарк)
    if (!$ok_receive) {
        writeLog('server_lead_update_errors.log', "HTTP $httpCode2 | $result2");
        $_SESSION['lead']['receive'] = $receive_data;

        $saved = $lead['data'];
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        if (empty($saved['ip'])) $saved['ip'] = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) якщо ок — шлемо в INB (JSON)
    $args = $lead['data'];             // збережений payload
    $args['name']  = $new_name;
    $args['phone'] = $new_phone;

    $payload = json_encode($args, JSON_UNESCAPED_UNICODE);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => INB_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'X-INB-Par-Key: Bearer ' . INB_TOKEN,
        ],
        CURLOPT_TIMEOUT        => 8,
    ]);
    $resp     = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr     = curl_error($ch);
    curl_close($ch);

    writeLog('inb_update.log', ['req' => $args, 'http' => $httpCode, 'resp' => $resp, 'curl' => $cerr]);

    // оновимо сесію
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
$user_country = strtoupper(trim($_POST['user_country'] ?? '')); // INB geo
$ip           = getUserIP();

$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id = $_POST['_sub_id_2'] ?? '';

if ($name === '' || $phone === '') { header('Location: /'); exit; }

// 1) антидубль -> receive.php
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'INB',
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

// 2) готуємо payload у INB (JSON)
$args = [
    'phone' => $phone,
    'name'  => $name !== '' ? $name : null,
    'oid'   => INB_OID,            // ID/UUID офера
    'geo'   => $user_country,      // ISO (наприклад: MA, CI, RO, BG, ...)

    'source_id'  => $subid ?: null,     // subid
    'arbitrator_id'  => $buyer_id ?: null,  // buyer id 
];

// збережемо для можливого update
$_SESSION['lead'] = [
    'data'    => $args,         // payload у INB
    'receive' => $receive_data, // payload у ваш receive.php
];

// якщо антидубль не ок — у INB не шлемо, просто ведемо на дякую
if (!$ok_receive) {
    writeLog('server_lead_errors.log', "HTTP $httpCode2 | $result2");
    header('Location: ' . SUCCESS_PAGE);
    exit;
}

// 3) шлемо у INB
$payload = json_encode($args, JSON_UNESCAPED_UNICODE);
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => INB_API_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-INB-Par-Key: Bearer ' . INB_TOKEN,
    ],
    CURLOPT_TIMEOUT        => 8,
]);
$resp     = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$cerr     = curl_error($ch);
curl_close($ch);

writeLog('inb_create.log', ['req' => $args, 'http' => $httpCode, 'resp' => $resp, 'curl' => $cerr]);

// фінальний редірект
header('Location: ' . SUCCESS_PAGE);
exit;
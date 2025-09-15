<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// Працюємо лише з POST
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($mode === 'update') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => 0, 'error' => 'POST required']); exit;
    }
    header('Location: /'); exit;
}

// --- Безпечний IP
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
        echo json_encode(['ok' => 0, 'error' => 'No session lead data']); exit;
    }

    $new_name  = trim($_POST['name']  ?? '');
    $new_phone = trim($_POST['phone'] ?? '');
    if ($new_name === '' || $new_phone === '') {
        echo json_encode(['ok' => 0, 'error' => 'Name/phone required']); exit;
    }

    // 1) антидубль/логіка на вашому сервері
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

    // Якщо дубль/не ОК — у LeadBit не шлемо, але оновимо сесію і дамо ok=1 для UX
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        // оновимо збережені payload-и
        $_SESSION['lead']['receive'] = $receive_data;
        $saved            = $lead['data'];   // це вже змерджений payload для LeadBit
        $saved['name']    = $new_name;
        $saved['phone']   = $new_phone;
        if (empty($saved['ip'])) $saved['ip'] = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]); exit;
    }

    // 2) якщо ОК — шлемо в LeadBit
    $data          = $lead['data'];   // повний payload, збережений на create
    $data['name']  = $new_name;
    $data['phone'] = $new_phone;
    if (empty($data['ip'])) $data['ip'] = $receive_data['ip'];

    // Токен, реф та UA вже є у $data (ми їх зберегли на create)
    $token = $data['_token'] ?? null;
    if (!$token) { $token = "_68231040ae088506167295"; } // fallback, якщо не зберегли

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "http://wapi.leadbit.com/api/pub/new-order/$token");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);

    $result   = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $data;

    if ($httpCode === 200) {
        $resp = json_decode($result, true);
        if (isset($resp['id'])) { $_SESSION['conversion_id'] = $resp['id']; }
        echo json_encode(['ok' => 1, 'pp_response' => $resp]); exit;
    } else {
        @file_put_contents("leadbit_response.log", date("Y-m-d H:i:s") . " | UPDATE HTTP $httpCode | CURL: $curlErr | BODY: $result\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']); exit;
    }
}

// ======================= CREATE (перша відправка з форми) =======================

$ip           = getUserIP();
$name         = $_POST['name'] ?? '';
$phone        = $_POST['phone'] ?? '';
$category     = $_POST['category'] ?? '';
$offer_name   = $_POST['offer_name'] ?? '';
$user_country = $_POST['user_country'] ?? '';
$buyer_id     = $_POST['_sub_id_2'] ?? '';

$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }

$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referrer  = $_SERVER['HTTP_REFERER']   ?? '';
$token     = "_68231040ae088506167295"; // LeadBit токен
$flow_hash = $_POST['flow_hash'] ?? '';
$landing   = $_POST['landing']   ?? '';

// базова перевірка
if ($name === '' || $phone === '') {
    header('Location: ' . ($referrer ?: '/')); exit;
}

// (необов'язково) лог форми
@file_put_contents("form_input.log", date("Y-m-d H:i:s") . " | FROM FORM: " . print_r($_POST, true) . "\n", FILE_APPEND);

// 1) receive.php (антидубль)
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'LeadBit',
    'offer'    => $offer_name,
    'subid'    => $subid ?: null,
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
$curlErr2  = curl_error($ch2);
curl_close($ch2);

$ok = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

// 2) готуємо payload у LeadBit
$params = [
    'ip'        => $ip,
    'name'      => $name,
    'phone'     => $phone,
    'country'   => $user_country,
    'sub1'      => $subid,
    'sub2'      => $buyer_id,
    'flow_hash' => $flow_hash,
    'landing'   => $landing,
    'referrer'  => $referrer,
    'userAgent' => $userAgent,
];

// UTM з реферера
$referer_query = [];
if ($referrer) {
    $q = parse_url($referrer, PHP_URL_QUERY);
    if (is_string($q)) parse_str($q, $referer_query);
}

// Остаточний payload для LeadBit (збережемо саме його)
$merged = array_merge($referer_query, $params);
// ЗАФІКСУЄМО токен всередині payload, щоб update не залежав від оточення:
$merged['_token'] = $token;

// Збережемо для можливого update
$_SESSION['lead'] = [
    'data'    => $merged,       // повний payload для LeadBit
    'receive' => $receive_data, // payload для вашого receive.php
];

// Якщо receive не ОК — у LeadBit не шлемо; ведемо на дякую (юзер зможе відредагувати)
if (!$ok) {
    @file_put_contents("server_lead_errors.log", date("c") . " | HTTP $httpCode2 | CURL: $curlErr2 | BODY: $result2\n", FILE_APPEND);
    header("Location: success.php"); exit;
}

// 3) Запит у LeadBit
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://wapi.leadbit.com/api/pub/new-order/$token");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($merged));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);

@file_put_contents("leadbit_request.log", date("Y-m-d H:i:s") . " | TO LEADBIT: " . print_r($merged, true) . "\n", FILE_APPEND);

$result   = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($httpCode === 200) {
    $response = json_decode($result, true);
    @file_put_contents("leadbit_response.log", date("Y-m-d H:i:s") . " | RESPONSE: " . print_r($response, true) . "\n", FILE_APPEND);
    if (isset($response['id'])) { $_SESSION['conversion_id'] = $response['id']; }
} else {
    @file_put_contents("leadbit_response.log", date("Y-m-d H:i:s") . " | HTTP $httpCode | CURL: $curlErr | BODY: $result\n", FILE_APPEND);
    header('Location: ' . ($referrer ?: '/') . '?error=1'); exit;
}

// Success
header("Location: success.php"); exit;
<?php
session_start();
error_reporting(0);

// <input type="hidden" name="user_country" value="BG">
// <input type="hidden" name="offer_name" value="Power Pulse XXL">
// <input type="hidden" name="category" value="prostate">
// <input type="hidden" name="_sub_id_2" value="{sub_id_2}">
// <input type="hidden" name="_subid" value="{subid}">

if (is_file('config.php')) {
    require_once 'config.php';
} else {
    exit('Для начала работы необходимо сконфигурировать приложение');
}

$token   = defined('KMA_ACCESS_TOKEN') ? KMA_ACCESS_TOKEN : 'access token';
$channel = defined('KMA_CHANNEL')      ? KMA_CHANNEL      : 'channel';
$debug   = defined('KMA_DEBUG')        ? KMA_DEBUG        : false;

if ($debug) { error_reporting(E_ALL); ini_set('display_errors', 1); }

// ---- Режим (create/update)
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

// ---- IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// ---- KMA спец-роути (без змін)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['order_status'])) {
    switch ($_GET['order_status']) {
        case 'success': include_once 'template/success.php'; break;
        case 'error':   include_once 'template/error.php';   break;
        default: exit();
    }
    exit();
}
if (isset($_SERVER['HTTP_X_KMA_API']) && $_SERVER['HTTP_X_KMA_API'] === 'click') {
    require_once 'KmaLead.php';
    $kma = new KmaLead($token);
    echo $kma->getClick($channel);
    exit();
}

// ---- Працюємо тільки з POST далі
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { exit(); }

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

    // 1) ваш receive.php (антидубль)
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

    // Якщо дубль/не ОК — у KMA НЕ шлемо, але оновимо сесію і повернемо ok=1 для UX
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        $_SESSION['lead']['receive']        = $receive_data;
        $saved                               = $lead['data'];       // KMA payload із create
        $saved['name']                       = $new_name;
        $saved['phone']                      = $new_phone;
        $saved['ip']                         = $receive_data['ip']; // синхрон
        $_SESSION['lead']['data']           = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) Якщо ОК — шлемо в KMA (створення/дозапис)
    require_once 'KmaLead.php';
    $kma    = new KmaLead($token);
    $kma->debug = $debug;

    $data          = $lead['data'];   // те, що зберегли при create
    $data['name']  = $new_name;
    $data['phone'] = $new_phone;
    $data['ip']    = $receive_data['ip'];

    // Якщо був спец-флоу return_page — тут його ігноруємо, працюємо як звичайний addLead
    $order = $kma->addLead($data);

    // Оновимо сесію
    $_SESSION['lead']['receive'] = $receive_data;
    $_SESSION['lead']['data']    = $data;

    if (empty($order)) {
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']);
    } else {
        echo json_encode(['ok' => 1, 'order' => $order]); // структуру від KmaLead залишаємо як є
    }
    exit;
}

// ======================= CREATE (перша відправка з форми) =======================

// Вхідні
$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }
$buyer_id     = $_POST['_sub_id_2'] ?? '';
$category     = $_POST['category'] ?? '';
$pixel        = $_COOKIE['pixel'] ?? '';
$name         = $_POST['name'] ?? '';
$phone        = $_POST['phone'] ?? '';
$user_country = $_POST['user_country'] ?? ($_POST['country'] ?? 'BG');
$offer_name   = $_POST['offer_name'] ?? '';
$partner      = 'KMA.biz'; // фіксована назва ПП
$auth_key     = 't3u22mt1rld6@322m';
$ip           = getUserIP();

// 1) антидубль на вашому сервері
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => $partner,
    'offer'    => $offer_name,
    'subid'    => $subid ?? "",
    'auth_key' => $auth_key,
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

// 2) Підготовка payload для KMA
require_once 'KmaLead.php';
$kma    = new KmaLead($token);
$kma->debug = $debug;

$data = [
    'channel' => $channel,
    'ip'      => $ip,
    'data1'   => $subid,
    'data2'   => $buyer_id,
];

// Підтягуємо інші, якщо прийшли (твоє правило зберігаємо)
foreach ([
    'name','phone','data1','data2','data3','data4','data5','fbp','click','referer','return_page',
    'client_data','address','country','language','landing','transit'
] as $item) {
    if (isset($_POST[$item]) && $_POST[$item] !== '') {
        $data[$item] = $_POST[$item];
    }
}

// Збережемо payload-и в сесію для можливого апдейту на success.php
$_SESSION['lead'] = [
    'data'    => $data,         // усе, що потрібно, щоб потім відправити в KMA ще раз
    'receive' => $receive_data, // payload для вашого receive.php
];

// Якщо антидубль не ОК — у KMA не шлемо, ведемо на сторінку подяки (юзер зможе виправити)
if (!$ok) {
    @file_put_contents("server_lead_errors.log", date("c")." | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header('Location: success.php'); exit;
}

// 3) Стандартний флоу KMA
if (!empty($_POST['return_page'])) {
    echo $kma->addLeadAndReturnPage($data); exit();
}

$order = $kma->addLead($data);

// --- Фінальні редіректи (залишаю як у тебе)
$name  = $data['name']  ?? $name;
$phone = $data['phone'] ?? $phone;

if (empty($order)) {
    header('Location: success.php?order_status=error');
} else {
    $_SESSION['order']    = $order;
    $_SESSION['name']     = $name;
    $_SESSION['phone']    = $phone;
    $_SESSION['language'] = $_POST['language'] ?? 'bg';
    $_SESSION['fbp']      = $_POST['fbp'] ?? $pixel;
    header('Location: ./success.php');
}
exit;

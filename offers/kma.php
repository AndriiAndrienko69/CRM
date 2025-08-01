<?php

if (is_file('config.php')) {
    require_once 'config.php';
} else {
    exit('Для начала работы необходимо сконфигурировать приложение');
}

$token = defined('KMA_ACCESS_TOKEN') ? KMA_ACCESS_TOKEN : 'access token';
$channel = defined('KMA_CHANNEL') ? KMA_CHANNEL : 'channel';
$debug = defined('KMA_DEBUG') ? KMA_DEBUG : false;

$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') {
    $subid = $_COOKIE['_subid'] ?? '';
}
$buyer_id = $_POST['_sub_id_2'] ?? null;
$category = $_POST['category'] ?? '';
$pixel = $_COOKIE['pixel'] ?? '';

function getUserIP() {
    // Get real visitor IP behind CloudFlare network
    if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) {
        $_SERVER['REMOTE_ADDR'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
        $_SERVER['HTTP_CLIENT_IP'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
    }
    $client  = @$_SERVER['HTTP_CLIENT_IP'];
    $forward = @$_SERVER['HTTP_X_FORWARDED_FOR'];
    $remote  = $_SERVER['REMOTE_ADDR'];

    if (filter_var($client, FILTER_VALIDATE_IP)) {
        $ip = $client;
    } elseif (filter_var($forward, FILTER_VALIDATE_IP)) {
        $ip = $forward;
    } else {
        $ip = $remote;
    }

    return $ip;
}

if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['order_status'])) {
    switch ($_GET['order_status']) {
        case 'success':
            include_once 'template/success.php';
            break;
        case 'error':
            include_once 'template/error.php';
            break;
        default:
            exit();
    }
    exit();
}

require_once 'KmaLead.php';

/** @var KmaLead $kma */
$kma = new KmaLead($token);

if (isset($_SERVER['HTTP_X_KMA_API']) && $_SERVER['HTTP_X_KMA_API'] === 'click') {
    echo $kma->getClick($channel);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit();
}

$data = [
    'channel' => $channel,
    'ip' => $kma->getIp(),
    'data1' => $subid,
    'data2' => $buyer_id,
];

foreach (['name', 'phone', 'data1', 'data2', 'data3', 'data4', 'data5', 'fbp', 'click', 'referer', 'return_page', 'client_data', 'address', 'country', 'language', 'landing', 'transit'] as $item) {
    if (isset($_POST[$item]) && !empty($_POST[$item])) {
        $data[$item] = $_POST[$item];
    }
}

$kma->debug = $debug;

if (isset($_POST['return_page']) && !empty($_POST['return_page'])) {
    echo $kma->addLeadAndReturnPage($data);
    exit();
} else {
    $order = $kma->addLead($data);
    $name = $data['name'];
    $phone = $data['phone'];
}

$receive_data = [
        'name' => $_POST['name'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'country' => 'PT', // країна таргету
        'ip' => getUserIP(),
        'category' => $category,
        'partner' => 'KMA.biz', // назва ПП
        'subid' => $subid,
        'auth_key' => 't3u22mt1rld6@322m'
    ];

    $ch2 = curl_init();
    curl_setopt($ch2, CURLOPT_URL, 'https://tear1.world/api/receive.php');
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch2, CURLOPT_POST, 1);
    curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query($receive_data));
    curl_exec($ch2);
    curl_close($ch2); 

if (empty($order)) {
    header('Location: success.php?order_status=error');
} else {
    session_start();
    $_SESSION['order'] = $order;
    $_SESSION['name'] = $name;
    $_SESSION['phone'] = $phone;
    $_SESSION['language'] = isset($_POST['language']) ? $_POST['language'] : 'pt';
    $_SESSION['fbp'] = isset($_POST['fbp']) ? $_POST['fbp'] : $pixel;
    header('Location: success.php?order_status=success');
}

exit();

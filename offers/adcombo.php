<?php
const API_URL = "https://api.adcombo.com/api/v2/order/create/";
const API_KEY = "315698e9a300555f0e1f5ce5325acc7a";
$offer_id = 39663; // ID оффера уточнити
$country = 'ES'; // Код країни
$price = 39; // Ціна зі знижкою
$thanks = 'thanks.php'; // шлях до сторінки подяки

$subid = $_POST['_subid'] ?? 'unknown';
if ($subid === '' || $subid === '{subid}') {
    $subid = $_COOKIE['_subid'] ?? 'unknown';
}
$buyer_id = $_POST['_sub_id_2'] ?? 'unknown';
$category = $_POST['category'] ?? 'unknown';
$pixel = $_COOKIE['pixel'] ?? 'unknown'; // ПРИ ПОТРЕБІ


$args = [
    'api_key' => API_KEY,
    'name' => $_POST['name'],
    'phone' => $_POST['phone'],
    'offer_id' => $offer_id,
    'country_code' => $country,
    'price' => $price,
    'base_url' => $_SERVER['REQUEST_URI'],
    'ip' => $_SERVER['REMOTE_ADDR'],
    'referrer' => $_SERVER['REQUEST_URI'],
    'clickid' => $subid,
    'utm_campaign' => $buyer_id, // пакрос баєра
    'subacc2' => $buyer_id, // макрос баєра
    'rotator_id' => 409192, // ID потоку
];

$url = API_URL . '?' . http_build_query($args);
$curl = curl_init();
curl_setopt_array($curl, array(
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true
));
$res = curl_exec($curl);
curl_close($curl);
$res = json_decode($res, true);
if ($res['code'] == 'ok') {
    header('Location: ' . $thanks);
} else {
    echo $res['error'];
}


function getUserIP()
{
    // Get real visitor IP behind CloudFlare network
    if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) {
        $_SERVER['REMOTE_ADDR'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
        $_SERVER['HTTP_CLIENT_IP'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
    }
    $client = @$_SERVER['HTTP_CLIENT_IP'];
    $forward = @$_SERVER['HTTP_X_FORWARDED_FOR'];
    $remote = $_SERVER['REMOTE_ADDR'];

    if (filter_var($client, FILTER_VALIDATE_IP)) {
        $ip = $client;
    } elseif (filter_var($forward, FILTER_VALIDATE_IP)) {
        $ip = $forward;
    } else {
        $ip = $remote;
    }

    return $ip;
}

$receive_data = [
    'name' => $_POST['name'] ?? 'unknown',
    'phone' => $_POST['phone'] ?? 'unknown',
    'country' => 'ES', // ОБОВ'ЯЗКОВО ЗМІНИТИ
    'ip' => getUserIP(),
    'category' => $category,
    'partner' => 'ADCombo', // ОБОВ'ЯЗКОВО ЗМІНИТИ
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
?>
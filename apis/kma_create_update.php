<?php
session_start();
error_reporting(0);

// Константи з config.php (перенесено сюди)
if (!defined('KMA_ACCESS_TOKEN')) define('KMA_ACCESS_TOKEN', 'ltX9EWBL0eimLN0gtMa8YeynOBUq0TVQ');
if (!defined('KMA_CHANNEL'))      define('KMA_CHANNEL',      'abSbJw');
if (!defined('KMA_DEBUG'))        define('KMA_DEBUG',        false);

// <input type="hidden" name="user_country" value="BG">
// <input type="hidden" name="offer_name" value="Power Pulse XXL">
// <input type="hidden" name="category" value="prostate">
// <input type="hidden" name="_sub_id_2" value="{sub_id_2}">
// <input type="hidden" name="_subid" value="{subid}">

$token   = defined('KMA_ACCESS_TOKEN') ? KMA_ACCESS_TOKEN : 'access token';
$channel = defined('KMA_CHANNEL')      ? KMA_CHANNEL      : 'channel';
$debug   = defined('KMA_DEBUG')        ? KMA_DEBUG        : false;

if ($debug) { error_reporting(E_ALL); ini_set('display_errors', 1); }

// ---- IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// ---- Вбудований клас KmaLead (раніше був окремим файлом)
if (!class_exists('KmaLead')) {
    class KmaLead
    {
        private $leadUrl = 'https://api.kma.biz/lead/add';
        private $clickUrl = 'https://api.kma.biz/click/make';
        private $token;
        private $headers = [];
        public $debug = false;

        public function __construct($token = '')
        {
            $this->token = $token;
        }

        public function getClick($channel)
        {
            $this->setHeaders();
            $this->setClickHeaders($channel);
            if ($curl = curl_init()) {
                curl_setopt($curl, CURLOPT_URL, $this->clickUrl . "?" . http_build_query($_GET));
                curl_setopt($curl, CURLOPT_HEADER, false);
                curl_setopt($curl, CURLOPT_HTTPHEADER, $this->getHeaders());
                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                $result = curl_exec($curl);
                curl_close($curl);
                header('Content-Type: application/json');
                return $result;
            }
            return "{}";
        }

        public function addLead($data)
        {
            $result = $this->sendRequest($data);
            $array = json_decode($result, true);
            if (isset($array['order'])) {
                return $array['order'];
            }
            if (isset($array['code'], $array['message'])) {
                $this->echoDebugMessage("<strong>Код ошибки: {$array['code']}. Текст ошибки: {$array['message']}</strong>");
            }
            return false;
        }

        public function addLeadAndReturnPage($data)
        {
            return $this->sendRequest($data);
        }

        private function sendRequest($data)
        {
            $this->setHeaders();
            if ($curl = curl_init()) {
                $headers = $this->getHeaders();
                curl_setopt($curl, CURLOPT_URL, $this->leadUrl);
                curl_setopt($curl, CURLOPT_HEADER, true);
                curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($curl, CURLINFO_HEADER_OUT, true);
                curl_setopt($curl, CURLOPT_TIMEOUT, 15);
                curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                $response = curl_exec($curl);
                $header = substr($response, 0, curl_getinfo($curl, CURLINFO_HEADER_SIZE));
                $result = substr($response, curl_getinfo($curl, CURLINFO_HEADER_SIZE));
                if (in_array(curl_errno($curl), [CURLE_OPERATION_TIMEDOUT]) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) != 200) {
                    try {
                        $fp = fopen(__DIR__ . '/lead-' . sha1(KMA_ACCESS_TOKEN . KMA_CHANNEL) . '.txt', 'a+');
                        fwrite($fp, json_encode(['ts' => time(), 'data' => $data, 'headers' => $headers], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\r\n");
                        fclose($fp);
                    } catch (Exception $e) {}
                    $result = json_encode(['order' => 'X', 'code' => 0, 'message' => 'LOCAL SAVE']);
                }
                $this->echoDebugMessage(curl_getinfo($curl, CURLINFO_HEADER_OUT));
                $this->echoDebugMessage($data);
                $this->echoDebugMessage($header);
                $this->echoDebugMessage($result);
                curl_close($curl);
                return $result;
            }
            return false;
        }

        public function resendRequest($data, $headers)
        {
            if ($curl = curl_init()) {
                curl_setopt($curl, CURLOPT_URL, $this->leadUrl);
                curl_setopt($curl, CURLOPT_HEADER, false);
                curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($curl, CURLINFO_HEADER_OUT, true);
                curl_setopt($curl, CURLOPT_TIMEOUT, 5);
                curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                $result = curl_exec($curl);
                curl_close($curl);
                return $result;
            }
            return false;
        }

        private function getHeaders()
        {
            array_walk($this->headers, function (&$value, $key) {
                $value = "$key: $value";
            });
            return array_values($this->headers);
        }

        private function setHeaders()
        {
            foreach ($_SERVER as $name => $value) {
                if (substr($name, 0, 5) == 'HTTP_') {
                    $this->headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
                }
            }
            if (isset($this->headers['Host']) && !empty($this->headers['Host'])) {
                $rs = isset($_SERVER['REQUEST_SCHEME']) ? $_SERVER['REQUEST_SCHEME'] : 'http';
                $this->headers['X-Host-Url'] = $rs . "://" . $this->headers['Host'] . $_SERVER['REQUEST_URI'];
            }
            $this->filterHeaders();
            $this->headers['Accept'] = 'application/json';
            $this->headers['Authorization'] = "Bearer {$this->token}";
        }

        private function filterHeaders()
        {
            unset($this->headers['Host']);
            unset($this->headers['Cookie']);
            unset($this->headers['Content-Type']);
            unset($this->headers['Content-Length']);
            unset($this->headers['Referer']);
        }

        private function setClickHeaders($channel)
        {
            $this->headers['X-Forwarded-For'] = $this->getIp();
            $this->headers['X-Kma-Channel'] = $channel;
            if (isset($this->headers['X-Referer']) && !empty($this->headers['X-Referer'])) {
                $this->headers['Referer'] = $this->headers['X-Referer'];
                unset($this->headers['X-Referer']);
            }
        }

        private function echoDebugMessage($data)
        {
            if ($this->debug) {
                if (is_array($data)) {
                    echo '<pre>';
                    print_r($data);
                    echo '</pre>';
                } else {
                    echo "<pre>$data</pre>";
                }
            }
        }

        public function getIp()
        {
            foreach ([
                         'HTTP_CF_CONNECTING_IP',
                         'HTTP_X_FORWARDED_FOR',
                         'REMOTE_ADDR',
                     ] as $key) {
                if (array_key_exists($key, $_SERVER)) {
                    $ips = explode(',', $_SERVER[$key]);
                    $ips = array_map('trim', $ips);
                    $ips = array_filter($ips);
                    foreach ($ips as $ip) {
                        $ip = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
                        if (!empty($ip)) {
                            return $ip;
                        }
                        $ip = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
                        if (!empty($ip)) {
                            return $ip;
                        }
                    }
                }
            }
            return '127.0.0.1';
        }
    }
}

// ---- Режим (create/update)
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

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
<?php
session_start(); 

// <input type="hidden" name="user_country" value="HU">
// <input type="hidden" name="offer_name" value="Urosaf">
// <input type="hidden" name="category" value="prostate">
// <input type="hidden" name="_sub_id_2" value="{sub_id_2}">
// <input type="hidden" name="_subid" value="{subid}">

// Режим: create | update
$mode = ($_GET['mode'] ?? $_POST['mode'] ?? '') === 'update' ? 'update' : 'create';

// Працюємо лише з POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($mode === 'update') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => 0, 'error' => 'POST required']);
        exit;
    }
    if (!empty($_SERVER['HTTP_REFERER'])) header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

// ---- Безпечний IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP']))       return $_SERVER['HTTP_X_REAL_IP'];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// ========================= UPDATE (зі сторінки подяки) =========================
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

    // 1) receive.php (антидубль/логіка)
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

    // Якщо дубль/не ОК — у TL не шлемо, але оновимо сесію і відповімо ок для UX
    if (!$ok_receive) {
        @file_put_contents("server_lead_update_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);

        $_SESSION['lead']['receive'] = $receive_data;
        $saved = $lead['data'];              // збережений TL-payload
        $saved['name']  = $new_name;
        $saved['phone'] = $new_phone;
        $saved['ip']    = $receive_data['ip'];
        $_SESSION['lead']['data'] = $saved;

        echo json_encode(['ok' => 1, 'duplicate' => true]);
        exit;
    }

    // 2) Якщо ОК — шлемо в Terraleads з оновленими name/phone
    try {
        $apiConnector = new CApiConnector();

        $tl = $lead['data'];
        $tl['name']  = $new_name;
        $tl['phone'] = $new_phone;
        // важливо: offer_id тягнеться з config, але ти можеш передати свій
        if (empty($tl['offer_id'])) $tl['offer_id'] = '7731';
        if (empty($tl['country']) && !empty($receive_data['country'])) $tl['country'] = $receive_data['country'];
        if (empty($tl['ip'])) $tl['ip'] = $receive_data['ip'];

        $leadResp = $apiConnector->create($tl);

        // оновимо сесію
        $_SESSION['lead']['receive'] = $receive_data;
        $_SESSION['lead']['data']    = $tl;

        echo json_encode(['ok' => 1, 'tl_response' => $leadResp]);
    } catch (Exception $e) {
        @file_put_contents("lead_errors.log", date("Y-m-d H:i:s") . " | UPDATE | " . $e->getMessage() . "\n", FILE_APPEND);
        echo json_encode(['ok' => 0, 'error' => 'Partner API error']);
    }
    exit;
}

// ========================= CREATE (перша відправка з форми) =========================

$ip           = getUserIP();
$name         = $_POST['name'] ?? '';
$phone        = $_POST['phone'] ?? '';
$category     = $_POST['category'] ?? '';
$offer_name   = $_POST['offer_name'] ?? '';
$user_country = $_POST['user_country'] ?? '';
$buyer_id     = $_POST['_sub_id_2'] ?? '';

$subid = $_POST['_subid'] ?? '';
if ($subid === '' || $subid === '{subid}') { $subid = $_COOKIE['_subid'] ?? ''; }

// базова перевірка форми
if ($name === '' || $phone === '') {
    if (!empty($_SERVER['HTTP_REFERER'])) header('Location: ' . $_SERVER['HTTP_REFERER']);
    else header('Location: /');
    exit;
}

// --- Сформуємо TL-payload ОДРАЗУ (щоб зберегти в сесію навіть якщо receive not ok)
$tl_payload = [
    'name'         => $name,
    'phone'        => $phone,
    'region'       => $_POST['region']  ?? null,
    'city'         => $_POST['city']    ?? null,
    'count'        => $_POST['count']   ?? null,
    'offer_id'     => '7731',                 // обов’язково
    'stream_id'    => '',
    'country'      => $user_country,          // динамічна країна
    'tz'           => '',
    'address'      => $_POST['address'] ?? null,
    'email'        => $_POST['email']   ?? null,
    'zip'          => $_POST['zip']     ?? null,
    'user_comment' => $_POST['user_comment'] ?? null,
    'referer'      => $_GET['referer'] ?? ($_SERVER['HTTP_REFERER'] ?? null),

    // utm
    'utm_source'   => $_GET['utm_source']   ?? null,
    'utm_medium'   => $_GET['utm_medium']   ?? null,
    'utm_campaign' => $_GET['utm_campaign'] ?? null,
    'utm_term'     => $_GET['utm_term']     ?? null,
    'utm_content'  => $_GET['utm_content']  ?? null,

    // subs
    'sub_id'       => $subid ?: null,
    'sub_id_1'     => $buyer_id ?: null,
    'sub_id_2'     => $_GET['sub_id_2'] ?? null,
    'sub_id_3'     => $_GET['sub_id_3'] ?? null,
    'sub_id_4'     => $offer_name ?: null,

    // додатково IP
    'ip'           => $ip,
];

// 1) Спочатку — receive.php (антидубль/логіка)
$receive_data = [
    'name'     => $name,
    'phone'    => $phone,
    'country'  => $user_country,
    'ip'       => $ip,
    'category' => $category,
    'partner'  => 'Terraleads',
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
curl_close($ch2);

$ok = ($httpCode2 === 200 && ($j = json_decode($result2, true)) && !empty($j['ok']));

// Збережемо payload-и в сесію для подальшого update
$_SESSION['lead'] = [
    'data'    => $tl_payload,   // усе для повторної відправки в TL
    'receive' => $receive_data, // для повторного антидубля
];

// якщо не ок — НЕ шлемо в Terraleads; редіректимо на дякую
if (!$ok) {
    file_put_contents("server_lead_errors.log", date("c") . " | HTTP $httpCode2 | $result2\n", FILE_APPEND);
    header('Location: success.php');
    exit;
}

// 2) Якщо ок — шлемо в Terraleads
try {
    $apiConnector = new CApiConnector();
    $lead = $apiConnector->create($tl_payload);

    if ($lead && !empty($lead->id)) {
        header('Location: success.php?id=' . $lead->id);
        exit;
    } else {
        header('Location: success.php');
        exit;
    }

} catch (Exception $e) {
    // На проді краще редірект на дякую і дати можливість оновити дані
    @file_put_contents("lead_errors.log", date("Y-m-d H:i:s") . " | CREATE | " . $e->getMessage() . "\n", FILE_APPEND);
    header('Location: success.php');
    exit;
}

/* ==================== КЛАС CApiConnector (без змін) ==================== */
class CApiConnector
{
    public $config = array(
        'api_key'   => '554d679a9550fbf6e68246c409d7f76f',
        'offer_id'  => '7731', // замінити за потреби
        'user_id'   => '78589',
        'api_domain'=> 'https://t-api.org',
    );

    public function create($params)
    {
        $data = [
            'name'     => empty($params['name']) ? '' : trim($params['name']),
            'phone'    => empty($params['phone']) ? '' : trim($params['phone']),
            'offer_id' => empty($params['offer_id']) ? $this->config['offer_id'] : $params['offer_id'],
            'country'  => empty($params['country']) ? '' : trim($params['country']),
        ];

        $not_require_params = [
            'tz','address','region','city','zip','stream_id','count','email','user_comment',
            'utm_source','utm_medium','utm_campaign','utm_term','utm_content',
            'sub_id','sub_id_1','sub_id_2','sub_id_3','sub_id_4',
            'referer','user_agent','ip',
        ];

        if (!empty($params)) {
            foreach ($params as $param_key => $param_value) {
                if (in_array($param_key, $not_require_params, true)) {
                    $data[$param_key] = $param_value;
                }
            }
        }

        return $this->get_data($data, 'lead', 'create');
    }

    public function status($id)
    {
        $data = ['id' => $id];
        return $this->get_data($data, 'lead', 'status');
    }

    protected function check_sum($json_data): string
    {
        return sha1($json_data . $this->config['api_key']);
    }

    protected function request($data, $model, $method, array $headers = array()): array
    {
        $data = ['user_id' => $this->config['user_id'], 'data' => $data];
        $json_data = json_encode($data);

        $api_url = $this->config['api_domain'] . '/api/' . $model . '/' . $method . '?' . http_build_query([
            'check_sum' => $this->check_sum($json_data)
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

        if (!empty($headers)) {
            $http_headers = [];
            foreach ($headers as $header_name => $header_value) {
                $http_headers[] = $header_name . ': ' . $header_value;
            }
            curl_setopt($ch, CURLOPT_HTTPHEADER, $http_headers);
        }

        $result    = curl_exec($ch);
        $curl_error= curl_error($ch);
        $curl_errno= curl_errno($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'error'     => $curl_error,
            'errno'     => $curl_errno,
            'http_code' => $http_code,
            'result'    => $result,
        ];
    }

    protected function get_data($data, $model, $method)
    {
        $response = $this->request($data, $model, $method);

        if ($response['http_code'] == 200 && $response['errno'] === 0) {
            $body = json_decode($response['result']);
            if (json_last_error() === JSON_ERROR_NONE) {
                if ($body->status == 'ok') {
                    return $body->data;
                } elseif ($body->status == 'error') {
                    throw new Exception($body->error);
                } else {
                    throw new Exception('Unknown response status');
                }
            } else {
                throw new Exception('JSON response error');
            }
        } else {
            if (!empty($response['result'])) {
                $body = json_decode($response['result']);
                if (json_last_error() === JSON_ERROR_NONE) {
                    if ($body->status == 'error') {
                        throw new Exception($body->error);
                    } else {
                        throw new Exception('Unknown response status');
                    }
                } else {
                    throw new Exception('JSON response error');
                }
            } else {
                throw new Exception('HTTP request error. ' . $response['error']);
            }
        }
    }
}

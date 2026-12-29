<?php

if (isset($argv[1]) && $argv[1] === 'child') {
    if (extension_loaded('curl') || extension_loaded('mbstring')) {
        throw new RuntimeException('Run this test child with php -n');
    }
    define('NGCMS', true);
    foreach (['CURLOPT_RETURNTRANSFER', 'CURLOPT_POST', 'CURLOPT_POSTFIELDS', 'CURLOPT_HTTPHEADER', 'CURLOPT_TIMEOUT', 'CURLINFO_HTTP_CODE'] as $i => $name) {
        define($name, $i + 1);
    }
    function mb_strlen($value, $encoding = null) { return strlen($value); }
    function mb_substr($value, $start, $length = null) { return substr($value, $start, $length); }
    function mb_strpos($value, $needle) { return strpos($value, $needle); }
    function mb_strtolower($value, $encoding = null) { return strtolower($value); }
    function curl_init($url) { return (object)['url' => $url]; }
    function curl_setopt($handle, $option, $value)
    {
        if ($option === CURLOPT_POSTFIELDS) {
            $GLOBALS['crmPayload'] = json_decode($value, true);
        }
        return true;
    }
    function curl_exec($handle) { return '{"result":123}'; }
    function curl_error($handle) { return ''; }
    function curl_getinfo($handle, $option) { return 200; }
    function curl_close($handle) {}
    function db_squote($value) { return "'" . addslashes((string)$value) . "'"; }

    class CrmSubmitDatabase
    {
        public function record($sql)
        {
            if (strpos($sql, 'test_avtek_callback_forms') !== false) {
                return [
                    'id' => 1,
                    'title' => 'Test',
                    'emails' => '',
                    'fields' => json_encode([
                        ['name' => 'name', 'label' => 'Customer', 'type' => 'text'],
                        ['name' => 'phone', 'label' => 'Mobile', 'type' => 'phone'],
                        ['name' => 'email', 'label' => 'Contact', 'type' => 'email'],
                    ]),
                    'settings' => json_encode([
                        'crm_type' => 'bitrix24',
                        'crm_settings' => json_encode(['webhook_url' => 'https://example.test/unused']),
                    ]),
                ];
            }
            return null;
        }
        public function query($sql) { return true; }
        public function lastid() { return 41; }
    }

    $mysql = new CrmSubmitDatabase();
    $config = ['prefix' => 'test'];
    $crmPayload = null;
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    $_POST = ['form_id' => 1, 'f' => ['name' => 'Test', 'phone' => '+123', 'email' => 'test@example.test']];
    register_shutdown_function(function () {
        fwrite(STDERR, 'PAYLOAD:' . json_encode($GLOBALS['crmPayload']) . "\n");
    });
    require dirname(__DIR__) . '/functions.php';
    avtek_cb_handle_submit();
    exit;
}

$process = proc_open([PHP_BINARY, '-n', __FILE__, 'child'], [
    0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
], $pipes);
if (!is_resource($process)) {
    throw new RuntimeException('Unable to start CRM integration test');
}
fclose($pipes[0]);
$output = stream_get_contents($pipes[1]);
$errors = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($process);
if ($exitCode !== 0 || !preg_match('/PAYLOAD:(\{[^\r\n]+\})/', $errors, $match)) {
    throw new RuntimeException('CRM integration test failed: ' . $errors . $output);
}
$response = json_decode($output, true);
$payload = json_decode($match[1], true);
if (empty($response['ok']) || ($payload['fields']['NAME'] ?? null) !== 'Test'
    || ($payload['fields']['PHONE'][0]['VALUE'] ?? null) !== '+123'
    || ($payload['fields']['EMAIL'][0]['VALUE'] ?? null) !== 'test@example.test') {
    throw new RuntimeException('Submission did not pass customized standard fields to Bitrix24');
}
echo "CRM submission test passed\n";

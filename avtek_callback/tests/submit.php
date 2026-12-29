<?php

if (isset($argv[1])) {
    define('NGCMS', true);
    $config = ['prefix' => 'test'];
    $lang = ['avtek_callback_error_save' => 'Save failed'];
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    $_POST = ['form_id' => 1, 'f' => ['name' => 'Test']];
    if ($argv[1] === 'invalid') {
        $_POST['f']['name'] = '';
    }

    class SubmitTestDatabase
    {
        public $mode;
        public $settingsReads = 0;
        public $lastIdCalls = 0;
        public $updates = 0;

        public function record($sql)
        {
            if (strpos($sql, 'test_avtek_callback_forms') !== false) {
                return [
                    'id' => 1, 'title' => 'Test', 'emails' => '',
                    'fields' => '[{"name":"name","label":"Name","type":"text","required":1}]',
                    'settings' => '{}',
                ];
            }
            $this->settingsReads++;
            return null;
        }

        public function query($sql)
        {
            if (strpos($sql, 'INSERT INTO') === 0) {
                if ($this->mode === 'false') {
                    return false;
                }
                if ($this->mode === 'null') {
                    return null;
                }
                return true;
            }
            $this->updates++;
            return true;
        }

        public function lastid()
        {
            $this->lastIdCalls++;
            return $this->mode === 'no-id' ? 0 : 41;
        }
    }

    function db_squote($value) { return "'" . addslashes((string)$value) . "'"; }

    $mysql = new SubmitTestDatabase();
    $mysql->mode = $argv[1];
    register_shutdown_function(function () {
        global $mysql;
        fwrite(STDERR, 'STATE:' . json_encode([
            'status' => http_response_code(),
            'settings_reads' => $mysql->settingsReads,
            'last_id_calls' => $mysql->lastIdCalls,
            'updates' => $mysql->updates,
        ]) . "\n");
    });
    require dirname(__DIR__) . '/functions.php';
    avtek_cb_handle_submit();
    exit;
}

function verifySubmit($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function runSubmitCase($mode)
{
    $process = proc_open([PHP_BINARY, __FILE__, $mode], [
        0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
    ], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start submission test');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    verifySubmit($exitCode === 0, 'Submission test failed: ' . $errors);
    verifySubmit(preg_match('/STATE:(\{[^\r\n]+\})/', $errors, $match) === 1, 'Missing test state: ' . $errors);
    $payload = json_decode($output, true);
    $state = json_decode($match[1], true);
    verifySubmit(is_array($payload) && is_array($state), 'Invalid submission test response');
    return [$payload, $state];
}

foreach (['false', 'null'] as $mode) {
    [$payload, $state] = runSubmitCase($mode);
    verifySubmit($payload['ok'] === false && $payload['error'] === 'Save failed' && $state['status'] === 500,
        'A failed insert must produce a localized error and HTTP 500');
    verifySubmit($state['settings_reads'] === 0 && $state['last_id_calls'] === 0 && $state['updates'] === 0,
        'A failed insert must not send notifications or use a stale insert ID');
}
[$payload, $state] = runSubmitCase('no-id');
verifySubmit($payload['ok'] === false && $state['status'] === 500 && $state['settings_reads'] === 0,
    'A missing insert ID must not be reported as a successful submission');
[$payload, $state] = runSubmitCase('success');
verifySubmit($payload['ok'] === true && $payload['id'] === 41 && $state['status'] === 200 && $state['updates'] === 1,
    'A successful submission must continue through the existing notification flow');
[$payload, $state] = runSubmitCase('invalid');
verifySubmit($payload['ok'] === false && $state['status'] === 422 && $state['last_id_calls'] === 0,
    'Missing required fields must still fail validation before insertion');

echo "Submission tests passed\n";

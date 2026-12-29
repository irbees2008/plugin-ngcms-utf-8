<?php
if (!defined('NGCMS')) die('HAL');

function geo_block_lines($value)
{
    return array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', (string)$value)), 'strlen'));
}

function geo_block_valid_network($network)
{
    $parts = explode('/', $network);
    if (count($parts) > 2 || !filter_var($parts[0], FILTER_VALIDATE_IP)) {
        return false;
    }
    if (count($parts) === 1) {
        return true;
    }
    $bits = strlen(inet_pton($parts[0])) * 8;
    return $parts[1] !== '' && ctype_digit($parts[1]) && (int)$parts[1] <= $bits;
}

function geo_block_matches($ip, $network)
{
    if (!filter_var($ip, FILTER_VALIDATE_IP) || !geo_block_valid_network($network)) {
        return false;
    }
    $parts = explode('/', $network);
    $address = inet_pton($ip);
    $base = inet_pton($parts[0]);
    if (strlen($address) !== strlen($base)) {
        return false;
    }
    $bits = isset($parts[1]) ? (int)$parts[1] : strlen($base) * 8;
    $bytes = intdiv($bits, 8);
    $remaining = $bits % 8;
    return substr($address, 0, $bytes) === substr($base, 0, $bytes)
        && (!$remaining || ((ord($address[$bytes]) ^ ord($base[$bytes])) & (0xff << (8 - $remaining))) === 0);
}

function geo_block_in_list($ip, $list)
{
    foreach (geo_block_lines($list) as $network) {
        if (geo_block_matches($ip, $network)) {
            return true;
        }
    }
    return false;
}

function geo_block_client($server, $source, $trusted)
{
    $peer = (string)($server['REMOTE_ADDR'] ?? '');
    $peer = filter_var($peer, FILTER_VALIDATE_IP) ? $peer : '';
    $isTrusted = $peer !== '' && geo_block_in_list($peer, $trusted);
    $forwarded = (string)($server['HTTP_CF_CONNECTING_IP'] ?? '');
    if ($source === 'cloudflare' && $isTrusted && filter_var($forwarded, FILTER_VALIDATE_IP)) {
        return [$forwarded, true];
    }
    return [$peer, false];
}

function geo_block_database_path($path)
{
    return $path !== '' ? $path : __DIR__ . '/data/ip-country.csv';
}

function geo_block_country_codes()
{
    $path = __DIR__ . '/data/countries.txt';
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        throw new RuntimeException('geo_block: cannot read country list');
    }
    return array_values(array_filter($lines, static function ($code) {
        return (bool)preg_match('/^[A-Z]{2}$/D', $code);
    }));
}

function geo_block_indexed_country($ip, $path)
{
    $address = inet_pton($ip);
    if ($address === false) {
        return '';
    }
    $file = fopen($path, 'rb');
    if ($file === false) {
        error_log('geo_block: cannot open bundled country database');
        return '';
    }
    $size = fstat($file)['size'];
    if ($size === 0 || $size % 71 !== 0) {
        fclose($file);
        error_log('geo_block: invalid bundled country database size');
        return '';
    }
    $key = (strlen($address) === 4 ? '4' : '6') . ',' . str_pad(bin2hex($address), 32, '0', STR_PAD_LEFT);
    $low = 0;
    $high = intdiv($size, 71) - 1;
    $country = '';
    while ($low <= $high) {
        $middle = intdiv($low + $high, 2);
        if (fseek($file, $middle * 71) !== 0 || strlen($row = fread($file, 71)) !== 71
            || !preg_match('/^[46],[0-9a-f]{32},[0-9a-f]{32},[A-Z]{2}\n$/D', $row)) {
            error_log('geo_block: invalid bundled country database record');
            break;
        }
        $family = $row[0] . ',';
        $start = $family . substr($row, 2, 32);
        $end = $family . substr($row, 35, 32);
        if (strcmp($key, $start) < 0) {
            $high = $middle - 1;
        } elseif (strcmp($key, $end) > 0) {
            $low = $middle + 1;
        } else {
            $country = substr($row, 68, 2);
            break;
        }
    }
    fclose($file);
    return $country;
}

function geo_block_local_country($ip, $path)
{
    $path = geo_block_database_path($path);
    if ($path === '' || !is_file($path) || !is_readable($path)) {
        error_log('geo_block: local country database is missing or unreadable');
        return '';
    }
    if (realpath($path) === realpath(geo_block_database_path(''))) {
        return geo_block_indexed_country($ip, $path);
    }
    $file = fopen($path, 'rb');
    if ($file === false) {
        error_log('geo_block: cannot open local country database');
        return '';
    }
    $country = '';
    $invalidRows = false;
    while (($row = fgetcsv($file, 0, ',', '"', '\\')) !== false) {
        if (count($row) !== 2) {
            $invalidRows = true;
            continue;
        }
        $network = trim($row[0]);
        $code = strtoupper(trim($row[1]));
        if (!preg_match('/^[A-Z]{2}$/D', $code) || !geo_block_valid_network($network)) {
            $invalidRows = true;
            continue;
        }
        if (geo_block_matches($ip, $network)) {
            $country = $code;
            break;
        }
    }
    fclose($file);
    if ($invalidRows) {
        error_log('geo_block: invalid rows in local country database');
    }
    return $country;
}

function geo_block_api_country($ip)
{
    if (!function_exists('curl_init')) {
        error_log('geo_block: cURL extension is required for the external service');
        return '';
    }
    $curl = curl_init('https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country_code');
    if ($curl === false) {
        error_log('geo_block: cannot initialize external country lookup');
        return '';
    }
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 4,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    if ($response === false || $status !== 200 || strlen($response) > 4096) {
        error_log('geo_block: external country lookup failed (HTTP ' . $status . ')');
        curl_close($curl);
        return '';
    }
    curl_close($curl);
    $data = json_decode($response, true);
    $country = is_array($data) && ($data['success'] ?? false) === true ? strtoupper((string)($data['country_code'] ?? '')) : '';
    if (!preg_match('/^[A-Z]{2}$/D', $country)) {
        error_log('geo_block: external country lookup returned no valid country');
        return '';
    }
    return $country;
}

function geo_block_context()
{
    static $context;
    if ($context !== null) {
        return $context;
    }
    $source = pluginGetVariable('geo_block', 'source');
    $source = ($source === null || $source === '') ? 'local' : (string)$source;
    list($ip, $trustedCloudflare) = geo_block_client($_SERVER, $source, pluginGetVariable('geo_block', 'trusted_proxies'));
    $country = '';
    if ($ip !== '') {
        if ($source === 'local') {
            $country = geo_block_local_country($ip, (string)pluginGetVariable('geo_block', 'database'));
        } elseif ($source === 'cloudflare') {
            if (!$trustedCloudflare) {
                error_log('geo_block: Cloudflare client IP missing or proxy is not trusted');
            } else {
                $header = strtoupper((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''));
                if ($header === '') {
                    error_log('geo_block: Cloudflare country header is missing');
                } elseif (preg_match('/^[A-Z]{2}$/D', $header) && $header !== 'XX') {
                    $country = $header;
                } elseif ($header !== 'T1' && $header !== 'XX') {
                    error_log('geo_block: invalid Cloudflare country header');
                }
            }
        } elseif ($source === 'api') {
            $cache = $_SESSION['geo_block_country'] ?? [];
            if (($cache['ip'] ?? '') === $ip && ($cache['expires'] ?? 0) > time()) {
                $country = $cache['country'];
            } else {
                $country = geo_block_api_country($ip);
                if ($country !== '' && session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['geo_block_country'] = ['ip' => $ip, 'country' => $country, 'expires' => time() + 3600];
                }
            }
        }
    }
    if (in_array($country, ['XX', 'ZZ', 'T1'], true)) {
        $country = '';
    }
    $countries = array_map('strtoupper', geo_block_lines(pluginGetVariable('geo_block', 'countries')));
    $mode = (string)pluginGetVariable('geo_block', 'country_mode');
    $inCountries = in_array($country, $countries, true);
    $context = [
        'ip' => $ip,
        'country' => $country,
        'blocked_ip' => $ip !== '' && geo_block_in_list($ip, pluginGetVariable('geo_block', 'blocked_ips')),
        'blocked_country' => $country !== '' && ($mode === 'allow' ? !$inCountries : $inCountries),
    ];
    $context['blocked'] = $context['blocked_ip'] || $context['blocked_country'];
    $unknownBlock = pluginGetVariable('geo_block', 'unknown_block');
    $unknownBlock = ($unknownBlock === null || $unknownBlock === '') ? '1' : (string)$unknownBlock;
    if (!in_array($unknownBlock, ['0', '1'], true)) {
        error_log('geo_block: invalid unknown country block setting');
        $unknownBlock = '1';
    }
    $context['show_block'] = !$context['blocked'] && ($country !== '' || $unknownBlock === '1');
    return $context;
}

function geo_block_validate_settings($values)
{
    if (!in_array($values['source'], ['none', 'local', 'cloudflare', 'api'], true)
        || !in_array($values['enforce'], ['0', '1'], true)
        || !in_array($values['country_mode'] ?? 'block', ['block', 'allow'], true)
        || !in_array($values['unknown_block'] ?? '1', ['0', '1'], true)) {
        return 'Недопустимый режим работы.';
    }
    foreach (['blocked_ips', 'trusted_proxies'] as $name) {
        foreach (geo_block_lines($values[$name]) as $network) {
            if (!geo_block_valid_network($network)) {
                return 'Некорректный IP-адрес или сеть: ' . $network;
            }
        }
    }
    foreach (geo_block_lines($values['countries']) as $country) {
        if (!preg_match('/^[A-Za-z]{2}$/D', $country)) {
            return 'Некорректный код страны: ' . $country;
        }
    }
    if (($values['country_mode'] ?? 'block') === 'allow' && !geo_block_lines($values['countries'])) {
        return 'Выберите хотя бы одну разрешённую страну.';
    }
    $database = geo_block_database_path($values['database']);
    if ($values['source'] === 'local' && (!is_file($database) || !is_readable($database))) {
        return 'Укажите доступный для чтения файл локальной базы.';
    }
    if ($values['source'] === 'cloudflare' && !geo_block_lines($values['trusted_proxies'])) {
        return 'Укажите доверенные адреса прокси Cloudflare.';
    }
    if ($values['source'] === 'api' && !function_exists('curl_init')) {
        return 'Для внешнего сервиса необходимо расширение PHP cURL.';
    }
    return '';
}

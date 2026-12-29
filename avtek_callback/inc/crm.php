<?php
if (!defined('NGCMS')) { die('HAL'); }

require_once __DIR__ . '/helpers.php';

function avtek_cb_http_post_json(string $url, array $payload, array $headers = [], int $timeout = 12): array {
    $ch = curl_init($url);
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $hdrs = array_merge(['Content-Type: application/json'], $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $hdrs);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'ok' => ($resp !== false && $code >= 200 && $code < 300),
        'http' => $code,
        'error' => ($resp === false ? ($err ?: 'cURL error') : ''),
        'raw' => ($resp === false ? '' : $resp),
    ];
}

function avtek_cb_bitrix_fields(array $lead, array $fieldValues = []): array {
    $data = $lead['data'] ?? [];
    $name = $fieldValues['name'] ?? $data['Имя'] ?? $data['Name'] ?? '';
    $fields = [
        'TITLE' => (string)($lead['title'] ?? 'Заявка с сайта'),
        'NAME' => is_scalar($name) ? (string)$name : '',
        'PHONE' => [],
        'EMAIL' => [],
        'COMMENTS' => (string)($lead['message'] ?? ''),
    ];
    $phone = $fieldValues['phone'] ?? $data['Номер телефона +3'] ?? $data['Номер телефона'] ?? $data['Телефон'] ?? $data['Phone'] ?? '';
    $email = $fieldValues['email'] ?? $data['Электронный адрес'] ?? $data['Єлектронный адрес'] ?? $data['Email'] ?? '';
    if (is_scalar($phone) && (string)$phone !== '') {
        $fields['PHONE'][] = ['VALUE' => (string)$phone, 'VALUE_TYPE' => 'WORK'];
    }
    if (is_scalar($email) && (string)$email !== '') {
        $fields['EMAIL'][] = ['VALUE' => (string)$email, 'VALUE_TYPE' => 'WORK'];
    }
    return $fields;
}

function avtek_cb_send_to_crm(string $type, array $settings, array $lead, array $fieldValues = []): array {
    $type = trim(mb_strtolower($type, 'UTF-8'));

    // Универсальный режим: webhook на ваш обработчик (любой CRM / Zapier / Make / n8n)
    if ($type === 'webhook') {
        $url = trim((string)($settings['url'] ?? ''));
        if ($url === '') {
            return ['ok' => false, 'error' => 'CRM webhook URL is empty'];
        }
        $headers = [];
        if (!empty($settings['header_auth'])) {
            $headers[] = (string)$settings['header_auth'];
        }
        return avtek_cb_http_post_json($url, $lead, $headers);
    }

    // Bitrix24 (самый частый сценарий: входящий вебхук)
    if ($type === 'bitrix24') {
        $url = trim((string)($settings['webhook_url'] ?? ''));
        if ($url === '') {
            return ['ok' => false, 'error' => 'Bitrix24 webhook URL is empty'];
        }
        // ожидаем url вида https://your.bitrix24.ua/rest/1/xxxx/crm.lead.add.json
        return avtek_cb_http_post_json($url, ['fields' => avtek_cb_bitrix_fields($lead, $fieldValues)]);
    }

    // Заготовки под расширение. Реальные OAuth-CRM (amoCRM/Zoho/Salesforce и т.п.)
    // требуют полноценной авторизации и токен-обновления.
    return ['ok' => false, 'error' => 'CRM type not implemented: ' . $type . ' (use Webhook mode)'];
}

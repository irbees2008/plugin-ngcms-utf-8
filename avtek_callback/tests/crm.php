<?php

define('NGCMS', true);
require dirname(__DIR__) . '/inc/crm.php';

function verifyCrm($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$lead = [
    'title' => 'Test',
    'message' => 'Details',
    'data' => ['Имя' => 'Anna', 'Номер телефона +3' => '+380123', 'Электронный адрес' => 'a@example.test'],
];
$fields = avtek_cb_bitrix_fields($lead);
verifyCrm($fields['NAME'] === 'Anna' && $fields['PHONE'][0]['VALUE'] === '+380123'
    && $fields['EMAIL'][0]['VALUE'] === 'a@example.test', 'Default field labels must map to Bitrix24');

$fields = avtek_cb_bitrix_fields($lead, [
    'name' => 'Custom name', 'phone' => '+123', 'email' => 'custom@example.test',
]);
verifyCrm($fields['NAME'] === 'Custom name' && $fields['PHONE'][0]['VALUE'] === '+123'
    && $fields['EMAIL'][0]['VALUE'] === 'custom@example.test',
    'Standard field identifiers must work independently of customized labels');

$fields = avtek_cb_bitrix_fields(['data' => ['Phone' => '+456', 'Email' => 'old@example.test']]);
verifyCrm($fields['PHONE'][0]['VALUE'] === '+456' && $fields['EMAIL'][0]['VALUE'] === 'old@example.test',
    'Previously supported labels must remain compatible');
$fields = avtek_cb_bitrix_fields(['data' => []], ['phone' => '', 'email' => '']);
verifyCrm($fields['PHONE'] === [] && $fields['EMAIL'] === [], 'Empty optional fields must not produce contact entries');

echo "CRM mapping tests passed\n";

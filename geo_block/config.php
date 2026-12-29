<?php
if (!defined('NGCMS')) die('HAL');
require_once __DIR__ . '/helpers.php';
pluginsLoadConfig();

$defaults = ['enforce' => '0', 'source' => 'local', 'database' => '', 'country_mode' => 'block', 'countries' => '', 'unknown_block' => '1', 'blocked_ips' => '', 'trusted_proxies' => ''];
$values = [];
foreach ($defaults as $key => $default) {
    $value = pluginGetVariable('geo_block', $key);
    $values[$key] = is_string($value) && !($key === 'source' && $value === '') ? $value : $default;
}

$commit = ($_REQUEST['action'] ?? '') === 'commit';
if ($commit) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !is_string($_POST['token'] ?? null)
        || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token'])) {
        throw new RuntimeException('geo_block: invalid configuration request');
    }
    foreach ($defaults as $key => $default) {
        if ($key === 'countries') {
            $postedCountries = $_POST['countries'] ?? null;
            if (!is_array($postedCountries) || count($postedCountries) > 300) {
                throw new RuntimeException('geo_block: missing or invalid country selection');
            }
            foreach ($postedCountries as $country) {
                if (!is_string($country) || ($country !== '' && !preg_match('/^[A-Z]{2}$/D', $country))) {
                    throw new RuntimeException('geo_block: invalid country selection');
                }
            }
            $values[$key] = implode(', ', array_unique(array_filter($postedCountries, 'strlen')));
            continue;
        }
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            throw new RuntimeException('geo_block: missing or invalid configuration field ' . $key);
        }
        $values[$key] = trim($_POST[$key]);
    }
    $error = geo_block_validate_settings($values);
    if ($error !== '') {
        msgSticker(htmlspecialchars($error, ENT_QUOTES, 'UTF-8'), 'error');
    } else {
        foreach ($values as $key => $value) {
            pluginSetVariable('geo_block', $key, $value);
        }
        if (!pluginsSaveConfig()) {
            throw new RuntimeException('geo_block: unable to save settings');
        }
        print_commit_complete('geo_block');
        return;
    }
}

$selectedCountries = array_map('strtoupper', geo_block_lines($values['countries']));
$countryCodes = array_unique(array_merge(geo_block_country_codes(), $selectedCountries));
sort($countryCodes, SORT_STRING);
$countryOptions = '';
foreach ($countryCodes as $code) {
    $name = $code === 'AP' ? 'Азиатско-Тихоокеанский регион' : (class_exists('Locale') ? Locale::getDisplayRegion('und_' . $code, 'ru') : $code);
    $label = $code . ' — ' . ($name ?: $code);
    $escaped = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    $countryOptions .= '<label class="mb-1" style="display:block"><input type="checkbox" name="countries[]" value="'
        . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '"'
        . (in_array($code, $selectedCountries, true) ? ' checked' : '')
        . '> <span>' . $escaped . '</span></label>';
}
$countryInput = '<input type="hidden" name="countries[]" value="">'
    . '<label for="geo-block-country-search">Поиск страны</label> '
    . '<input type="search" id="geo-block-country-search" class="form-control mb-2" placeholder="Название или код">'
    . '<div id="geo-block-countries" style="max-height: 300px; overflow-y: auto">' . $countryOptions . '</div>'
    . '<script>
(function () {
    var source = document.getElementById("geo-block-source");
    var database = document.getElementById("geo-block-database");
    var row = database.closest("tr");
    function updateSource() { row.hidden = source.value !== "local"; }
    source.addEventListener("change", updateSource);
    updateSource();
    var search = document.getElementById("geo-block-country-search");
    var labels = document.querySelectorAll("#geo-block-countries label");
    search.addEventListener("input", function () {
        var term = search.value.toLocaleLowerCase().trim();
        labels.forEach(function (label) { label.style.display = label.textContent.toLocaleLowerCase().indexOf(term) === -1 ? "none" : "block"; });
    });
})();
</script>';

$entries = [
    ['name' => 'enforce', 'title' => 'Блокировать доступ к сайту', 'descr' => 'Если выключено, правила доступны только в Twig.', 'type' => 'select', 'values' => ['0' => 'Нет', '1' => 'Да']],
    ['name' => 'source', 'title' => 'Источник страны', 'descr' => 'Внешний сервис получает IP посетителя. Cloudflare требует доверенных прокси.', 'type' => 'select', 'values' => ['none' => 'Не определять', 'local' => 'Локальная CSV-база', 'cloudflare' => 'Cloudflare', 'api' => 'Внешний сервис ipwho.is'], 'html_flags' => 'id="geo-block-source"'],
    ['name' => 'database', 'title' => 'Путь к локальной CSV-базе', 'descr' => 'Оставьте пустым для встроенной базы IPtoASN; свой файл: абсолютный путь и строки IP или CIDR,код страны.', 'type' => 'input', 'html_flags' => 'id="geo-block-database"'],
    ['name' => 'country_mode', 'title' => 'Режим стран', 'descr' => 'При неизвестной стране доступ разрешается. IP из списка ниже блокируются всегда.', 'type' => 'select', 'values' => ['block' => 'Блокировать выбранные страны', 'allow' => 'Разрешать только выбранные страны']],
    ['name' => 'countries', 'title' => 'Выбранные страны', 'descr' => 'Отметьте страны для выбранного режима. Названия зависят от расширения PHP intl.', 'type' => 'manual', 'input' => $countryInput],
    ['name' => 'unknown_block', 'title' => 'Если страна не определена', 'descr' => 'Только для Twig-проверки visitor.show_block. Доступ к сайту это не меняет; заблокированные IP не показывают блок.', 'type' => 'select', 'values' => ['1' => 'Показывать блок', '0' => 'Не показывать блок']],
    ['name' => 'blocked_ips', 'title' => 'Запрещённые IP и сети', 'descr' => 'IPv4 или IPv6, по одному на строку; сети в формате CIDR.', 'type' => 'text'],
    ['name' => 'trusted_proxies', 'title' => 'Доверенные прокси Cloudflare', 'descr' => 'Только фактические адреса или сети Cloudflare, по одному на строку. Не указывайте сети посетителей.', 'type' => 'text'],
];
foreach ($entries as &$entry) {
    $entry['value'] = $values[$entry['name']];
    $entry['error'] = '';
    $entry['html_flags'] = $entry['html_flags'] ?? '';
}
unset($entry);
$cfg = [['mode' => 'group', 'title' => 'Блокировка по IP и странам', 'entries' => $entries]];
generate_config_page('geo_block', $cfg);

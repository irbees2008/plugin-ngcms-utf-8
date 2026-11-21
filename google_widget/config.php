<?php

if (!defined('NGCMS')) {
    die('HAL');
}

global $lang, $main_admin;

LoadPluginLang('google_widget', 'main', '', 'google_widget', ':');
LoadPluginLang('google_widget', 'config', '', 'google_widget', ':');
pluginsLoadConfig();

$languages = array(
    'ru' => $lang['google_widget:language_russian'],
    'uk' => $lang['google_widget:language_ukrainian'],
    'be' => $lang['google_widget:language_belarusian'],
    'kk' => $lang['google_widget:language_kazakh'],
    'uz' => $lang['google_widget:language_uzbek'],
    'ky' => $lang['google_widget:language_kyrgyz'],
    'tg' => $lang['google_widget:language_tajik'],
    'en' => $lang['google_widget:language_english'],
    'de' => $lang['google_widget:language_german'],
    'zh' => $lang['google_widget:language_chinese']
);
$locations = array(
    'left' => $lang['google_widget:location_left'],
    'right' => $lang['google_widget:location_right'],
    'top' => $lang['google_widget:location_top'],
    'bottom' => $lang['google_widget:location_bottom'],
    'sidebar' => $lang['google_widget:location_sidebar']
);

if (isset($_REQUEST['action']) && $_REQUEST['action'] === 'commit') {
    $location = isset($_POST['location']) && is_string($_POST['location']) && isset($locations[$_POST['location']])
        ? $_POST['location']
        : 'left';
    $defaultLang = isset($_POST['default_lang']) && is_string($_POST['default_lang']) && isset($languages[$_POST['default_lang']])
        ? $_POST['default_lang']
        : 'ru';

    pluginSetVariable('google_widget', 'location', $location);
    pluginSetVariable('google_widget', 'default_lang', $defaultLang);
    foreach ($languages as $code => $name) {
        pluginSetVariable(
            'google_widget',
            'lang_' . $code,
            isset($_POST['lang_' . $code]) && $_POST['lang_' . $code] === '1' ? '1' : '0'
        );
    }

    if (pluginsSaveConfig()) {
        print_commit_complete('google_widget');
    }
} else {
    $languageEntries = array();
    foreach ($languages as $code => $name) {
        $enabled = pluginGetVariable('google_widget', 'lang_' . $code);
        $languageEntries[] = array(
            'name' => 'lang_' . $code,
            'title' => $name,
            'type' => 'checkbox',
            'value' => $enabled === null || $enabled === ''
                ? (in_array($code, array('ru', 'en'), true) ? '1' : '0')
                : $enabled
        );
    }

    $cfg = array(
        array(
            'mode' => 'group',
            'title' => $lang['google_widget:settings_group'],
            'entries' => array(
                array(
                    'name' => 'location',
                    'title' => $lang['google_widget:location'],
                    'descr' => $lang['google_widget:location_descr'],
                    'type' => 'select',
                    'values' => $locations,
                    'value' => pluginGetVariable('google_widget', 'location') ?: 'left'
                ),
                array(
                    'name' => 'default_lang',
                    'title' => $lang['google_widget:default_lang'],
                    'descr' => $lang['google_widget:default_lang_descr'],
                    'type' => 'select',
                    'values' => $languages,
                    'value' => pluginGetVariable('google_widget', 'default_lang') ?: 'ru'
                )
            )
        ),
        array(
            'mode' => 'group',
            'title' => $lang['google_widget:languages_title'],
            'entries' => $languageEntries
        )
    );

    generate_config_page('google_widget', $cfg);

    if (function_exists('plugin_documentation_markup')) {
        list($documentationButton, $documentationModal) = plugin_documentation_markup('google_widget', 'google_widget');
        $headerPosition = strpos($main_admin, 'data-plugin-settings-header');
        if ($documentationButton !== '' && $headerPosition !== false && strpos($main_admin, 'data-plugin-documentation') === false) {
            $headerEnd = strpos($main_admin, '</h5>', $headerPosition);
            if ($headerEnd !== false) {
                $main_admin = substr_replace($main_admin, $documentationButton, $headerEnd, 0) . $documentationModal;
            }
        }
    }
}

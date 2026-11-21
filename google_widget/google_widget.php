<?php

if (!defined('NGCMS')) {
    die('HAL');
}

LoadPluginLang('google_widget', 'main', '', 'google_widget', ':');

function google_widget_languages()
{
    global $lang;

    return array(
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
}

function plugin_google_widget_show($params)
{
    global $twig, $lang;

    pluginsLoadConfig();
    $params = is_array($params) ? $params : array();
    $locations = array('left', 'right', 'top', 'bottom', 'sidebar');
    $location = pluginGetVariable('google_widget', 'location');
    if (!in_array($location, $locations, true)) {
        $location = 'left';
    }
    if (isset($params['location']) && is_string($params['location']) && in_array($params['location'], $locations, true)) {
        $location = $params['location'];
    } elseif (isset($params['position']) && $params['position'] === 'static') {
        $location = 'sidebar';
    }

    $configuredLanguages = google_widget_languages();
    $defaultLang = isset($params['default_lang'])
        && is_string($params['default_lang'])
        && isset($configuredLanguages[$params['default_lang']])
        ? $params['default_lang']
        : (string)(pluginGetVariable('google_widget', 'default_lang') ?: 'ru');
    if (!isset($configuredLanguages[$defaultLang])) {
        $defaultLang = 'ru';
    }

    $flags = array(
        'ru' => '🇷🇺',
        'uk' => '🇺🇦',
        'be' => '🇧🇾',
        'kk' => '🇰🇿',
        'uz' => '🇺🇿',
        'ky' => '🇰🇬',
        'tg' => '🇹🇯',
        'en' => '🇬🇧',
        'de' => '🇩🇪',
        'zh' => '🇨🇳'
    );
    $languages = array();
    foreach ($configuredLanguages as $code => $name) {
        $enabled = pluginGetVariable('google_widget', 'lang_' . $code);
        if (($enabled === null || $enabled === '' ? in_array($code, array('ru', 'en'), true) : (bool)(int)$enabled) || $code === $defaultLang) {
            $languages[$code] = array(
                'code' => $code === 'zh' ? 'zh-CN' : $code,
                'label' => strtoupper($code),
                'name' => $name,
                'flag' => $flags[$code]
            );
        }
    }

    $widget = array(
        'default_lang' => $defaultLang === 'zh' ? 'zh-CN' : $defaultLang,
        'langs' => $languages,
        'location' => $location,
        'title' => $lang['google_widget:widget_title'],
        'assets_url' => rtrim(admin_url, '/') . '/plugins/google_widget/tpl'
    );
    $templatePaths = locatePluginTemplates(array('google-widget'), 'google_widget', 1);
    $template = $twig->loadTemplate($templatePaths['google-widget'] . 'google-widget.tpl');
    return $template->render(array('google_widget' => $widget));
}

twigRegisterFunction('google_widget', 'show', 'plugin_google_widget_show');

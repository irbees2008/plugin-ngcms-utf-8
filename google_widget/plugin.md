---
id: "google_widget"
icons: "<i class=\"fa fa-language fa-3x\" aria-hidden=\"true\"></i>"
name: "Google Translate Widget"
version: "1.03"
acts: "twig"
file: "google_widget.php"
config: "config.php"
type: "widget"
description: "Клиентский виджет Google Translate с выбором языков"
author: "irbees2008"
author_uri: "https://ngcms.org"
minenginebuild: "2020731"
title: "Google Translate Widget"
information: "Переводит страницы сайта через внешний виджет Google Translate"
preinstall: "no"
---
# Google Translate Widget

Отдельный плагин для клиентского виджета Google Translate. Он не использует API-ключ и не зависит от плагина YTranslate. Перевод выполняется сторонним кодом Google в браузере посетителя.

## Установка и настройка

1. Включите `google_widget` в панели плагинов.
2. В настройках плагина выберите местоположение виджета, исходный язык сайта и языки для переключателя.
3. Добавьте вызов в Twig-шаблон:

```twig
{{ callPlugin('google_widget.show', {}) }}
```

Положение по умолчанию задаётся выпадающим списком в настройках: слева, справа, сверху, снизу или в сайдбаре. При необходимости его можно переопределить для конкретного вызова:

```twig
{{ callPlugin('google_widget.show', {
    location: 'sidebar',
    default_lang: 'ru'
}) }}
```

Доступные коды исходного языка: `ru`, `uk`, `be`, `kk`, `uz`, `ky`, `tg`, `en`, `de`, `zh`.
В шаблоне `default` режим «В блоке сайдбара» выводит виджет внутри боковой колонки с заголовком.

## Ограничения

- Код Google загружается с `translate.google.com`; блокировка домена или отказ внешнего виджета отключит перевод.
- Перевод динамический и выполняется на стороне браузера; плагин не создаёт отдельных SEO-страниц и не позволяет редактировать перевод.
- Выбор языка сохраняется в cookie `googtrans`.

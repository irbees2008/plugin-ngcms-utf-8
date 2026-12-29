---
id: "boxers"
name: "rating of boxers"
version: "0.1"
acts: "ppages, index"
actions: "rpc; boxers_ajax.php"
file: "boxers.php"
type: "plugin"
install: "install.php"
deinstall: "uninstall.php"
config: "config.php"
description: "Рейтинги боксеров"
author: "Alexey N. Zhukov (Wolverine)"
author_uri: "http://digitalplace.ru/"
---

## Страницы на сайте

- Рейтинги боксёров: `https://адрес-сайта/plugin/boxers/ratings/`.
  На странице можно выбрать организацию, весовую категорию и дату рейтинга.
- Список боксёров: `https://адрес-сайта/plugin/boxers/`.
- Профиль боксёра: `https://адрес-сайта/plugin/boxers/profile/?name=имя`.
  Вместо `имя` укажите транслитерированное имя из карточки боксёра.

Замените `https://адрес-сайта` адресом своего сайта. При нестандартных
настройках маршрутов адрес может отличаться.

## Настройки

Вкладки открывают списки боксёров, весовых категорий и организаций,
рейтинги и общие настройки. При добавлении и редактировании записи
выделена вкладка соответствующего раздела.

Чтобы добавить блоки рейтинга на главную страницу, во вкладке «Рейтинги»
укажите их количество и сохраните. Затем настройте появившиеся блоки и
снова сохраните; для каждого блока указана переменная шаблона. Ноль отключает
эти блоки, но не удаляет страницу рейтингов и архив. Блок не выводится, пока
не выбраны организация и категория и не указано количество боксёров.

### Переменные основного шаблона сайта

В `main.tpl` активной темы вставьте нужные блоки:

```twig
{{ boxer_rating_1|raw }}
{{ boxer_rating_2|raw }}
{{ boxer_random|raw }}
```

`boxer_rating_N` — настроенный блок с номером N; `boxer_random` — случайный
из настроенных блоков. Значения содержат готовый HTML. Для ненастроенного
блока результат пустой. В комплекте есть шаблоны блоков 1–4; для остальных
нужны каталоги `tpl/boxer_rating_N/` с файлами `entries.tpl` и `rating.tpl`.

### Переменные шаблонов плагина

Шаблоны плагина используют Twig: текст выводится как `{{ name|e }}`, готовый
HTML — как `{{ entries|raw }}`. Фильтр `raw` применяйте только к готовой
разметке, а не к произвольному тексту пользователя. Локализация доступна как
`{{ lang['boxers:button_save']|e }}`; отдельные языковые строки содержат HTML.
Некоторые старые поля имён и названий хранятся уже экранированными; комплектные
шаблоны сохраняют их прежний вывод без повторного экранирования.
Старые пользовательские шаблоны с `{name}` продолжают обрабатываться движком.

Шаблоны сайта и блоков рейтинга:

| Шаблон | Доступные переменные |
| --- | --- |
| `profile.tpl` | `full_name`, `biography`, `birthday`, `weight`, `country`, `photo`, `translit_name`, `wins`, `defeats`, `draws`, `debut`, `height`, `reach`, `stance`, `boxrecid`, `www`, `nickname`, `hometown`, `knockouts`, `summary`, `flag`, `ratings_position`, `fights` |
| `plugin.fights.tpl` | `number`, `date`, `flag`, `boxer_link`, `boxer_name`, `news`, `photo`, `video`, `del_link`, `edit_link` |
| `plugin.alphabet.tpl` | `entries` — список букв либо сообщение об отсутствии боксёров |
| `plugin.letter.tpl` | `letter`, `boxers` |
| `plugin.ratings.tpl` | `orgs`, `weights`, `history`, `ratings` — готовые элементы и таблицы |
| `plugin.rating.all.all.tpl` | ячейки вида `wbc_1`, `wba_1`, `ibf_1`, `wbo_1`; суффикс — ID весовой категории, в комплектном шаблоне 1–17 |
| `plugin.rating.all.all.entries.tpl` | `profile_link`, `full_name` |
| `plugin.rating.all.one.tpl` | `name`, `entries` |
| `plugin.rating.entries.all.one.tpl`, `boxer_rating_N/entries.tpl` | `position`, `flag`, `profile_link`, `full_name`, `photo`, `country`, `birthday`, `wins`, `defeats`, `draws`; также передаются `biography`, `weight`, `translit_name`, `debut`, `height`, `reach`, `stance`, `boxrecid`, `www`, `nickname` |
| `boxer_rating_N/rating.tpl` | `entries` — готовый список |

Например, для отображения боёв в профиле можно добавить
`{{ fights|raw }}` в `profile.tpl`; по умолчанию этот блок в шаблоне отсутствует.
В некоторых вариантах рейтинга отдельные дополнительные поля могут быть пустыми.

Шаблоны админки:

| Шаблон | Доступные переменные |
| --- | --- |
| `conf.main.tpl` | `lang`, `action`, `active_tab`, `entries`, `documentation_button`, `documentation_modal` |
| `conf.config.tpl` | `_context['photos.url']`, `_context['photos.dir']`, `pagination`, `cacheExpire`, `selected_cache_0`, `selected_cache_1`, `selected_localsource_0`, `selected_localsource_1`, `token` |
| `conf.ratings.tpl` | `_context['ratings.count']`, `ratings`, `history`, `history_migration_required`, `token` |
| `conf.add.boxers.form.tpl` | `weight_list`, `flags`, `ratings` |
| `conf.edit.boxers.form.tpl` | `id`, `full_name`, `weight_list`, `birthday`, `photo`, `flags`, `hometown`, `translit_name`, `wins`, `defeats`, `draws`, `knockouts`, `debut`, `height`, `reach`, `stance`, `boxrecid`, `www`, `nickname`, `ratings`, `biography`, `fights`, `admin_url`, `skins_url`, `token` |
| `conf.add.weight.form.tpl`, `conf.edit.weight.form.tpl` | `id`, `name` |
| `conf.add.organization.form.tpl`, `conf.edit.organization.form.tpl` | `name`, `db_name` |
| `conf.edit.fights.tpl` | `id_with`, `id_who`, `date`, `f_date`, `f_photo`, `f_video`, `f_news` |
| `conf.fights.tpl` | `number`, `date`, `boxer_link`, `boxer_name`, `photo`, `video`, `news`, `del_link`, `edit_link` |
| `conf.list.boxers.tpl` | `entries`, `pagination` |
| `conf.list.boxers.row.tpl` | `full_name`, `id`, `admin_url`, `token` |
| `conf.list.weights.tpl`, `conf.list.organization.tpl` | `entries` |
| `conf.list.weights.row.tpl` | `name`, `id`, `admin_url`, `token` |
| `conf.list.organization.row.tpl` | `name`, `db_name`, `admin_url`, `token` |

Помимо указанных значений, в шаблоны передаются `lang`, `admin_url`,
`skins_url` и `tpl_url` (если соответствующие константы доступны).

Дата рождения и дата профдебюта необязательны. Заполненные даты указываются
в формате `ГГГГ-ММ-ДД` или выбираются в календаре; пустые поля сохраняются
без даты.

По умолчанию фотографии хранятся в подпапке `photos` системной папки
изображений. URL и путь на диске можно изменить в настройках плагина;
они должны указывать на одну и ту же папку. При добавлении и редактировании
можно загрузить JPEG, PNG, GIF или WebP либо указать имя уже имеющегося файла.
Ошибки загрузки останавливают сохранение записи.

## Установка

Текстовые файлы плагина и начальные данные используют UTF-8 без BOM.
Существующие записи базы данных и архив рейтингов при обновлении не изменяются.

Установите плагин в разделе «Управление плагинами». Установщик создаёт таблицы
и добавляет начальные весовые категории и организации, а также создаёт папку
`photos` в системной папке изображений. Уже настроенные пути не изменяются.
Для установленного плагина пустые пути используют те же значения по умолчанию;
папка создаётся при первой загрузке фотографии. После прерванной
установки её можно повторить: уже добавленные категории и колонки рейтингов
не создаются повторно.

Все шаблоны, начинающиеся с conf.***.tpl это шаблоны админской части. 

* conf.add.boxers.form.tpl - добавление боксера
* conf.add.organization.form.tpl - добавление организаций, типа WBC
* conf.add.weight.form.tpl - добавление весовых категорий
* conf.config.tpl - шаблон пункта "Настройки"
* conf.edit.boxers.form.tpl - редактирование боксера
* conf.edit.fights.tpl - редактирование боя
* conf.edit.organization.form.tpl - редактирование организаций
* conf.edit.weight.form.tpl - редактирование весовых категорий
* conf.fights.tpl - шаблон строки одного боя в списке боев в админке
* conf.list.boxers.row.tpl - шаблон строки одного боксера в списке боксеров в админке
* conf.list.boxers.tpl - список боксеров
* conf.list.organization.row.tpl - шаблон строки одной организации в списке организаций в админке
* conf.list.organization.tpl - список организаций
* conf.list.weights.row.tpl - шаблон строки одной категории в списке весовых категорий в админке
* conf.list.weights.tpl - список весовых категорий
* conf.main.tpl - основной шаблон админки внутри которого выводятся списки боксеров, списки весовых категорий, рейтинги и т.п.
* conf.ratings.tpl - управление рейтингами в админке


Все шаблоны, начинающиеся с plugin.***.tpl это шаблоны страниц на сайте. 

* plugin.alphabet.tpl - /plugin/boxers/
  Если список пуст, `{{ entries }}` содержит локализованное сообщение об отсутствии боксёров.
* plugin.letter.tpl - - /plugin/boxers/ шаблон для одной буквы
* plugin.rating.all.all.entries.tpl - /plugin/boxers/ratings/ шаблон для ячейки таблицы рейтингов Все весовые - Все организации
* plugin.rating.all.all.tpl - /plugin/boxers/ratings/ сама таблица рейтингов Все весовые - Все организации
* plugin.rating.all.one.tpl - /plugin/boxers/ratings/ шаблон внутри которого выводятся элементы из plugin.rating.entries.all.one.tpl. Все весовые - Одна организация, Одна организация - Все весовые, Одна весовая - Одна организация
* plugin.rating.entries.all.one.tpl - /plugin/boxers/ratings/ шаблон для одного рейтинга Все весовые - Одна организация, Одна организация - Все весовые, Одна весовая - Одна организация
* plugin.ratings.tpl - /plugin/boxers/ratings/ костяк внутри которого выводятся выпадающие списки с выбором весов, рейтингов, истории и сами 	рейтинги
* profile.tpl - профиль боксера /boxer/ИМЯ

## Архив рейтингов и административные изменения

При первом открытии вкладки «Рейтинги» после обновления старые даты архива
по-прежнему читаются из `history.txt`. Нажмите «Перенести архив в базу данных»,
чтобы однократно импортировать даты из файла и имеющихся снимков рейтингов в
таблицу `boxers_ratings_dates`. Перенос выполняется по явному действию,
идемпотентен и не изменяет и не удаляет `history.txt`. Если в базе нет самих
снимков для старых дат, миграция не создаёт фиктивные рейтинги.

Сохранение снимка заменяет снимок текущего дня транзакционно; повторное
сохранение той же даты не создаёт дубликат. Удаление даты удаляет снимки и
запись индекса вместе. Код организации — уникальный идентификатор из строчной
латиницы, цифр и `_`, начинающийся с латинской буквы. Переименование проверяет
обе рейтинг-колонки; удалить организацию с заполненными рейтингами нельзя.
Изменяющие формы админки используют POST и проверяют токен NGCMS.

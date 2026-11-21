# plugin-ngcms-utf-8

В этом репозитории собраны плагины NGCMS в кодировке UTF-8. Здесь есть плагины разных поколений: не все они совместимы с актуальной версией движка, а у некоторых есть замены. Перед установкой проверяйте требования и совместимость в документации конкретного плагина.

## Список плагинов

Плагины сгруппированы по категориям. Вложенные варианты и копии плагинов указаны отдельными строками с полным путём. Ссылки ведут к документации или основному файлу плагина.

- [Создание и редактирование контента](#создание-и-редактирование-контента)
- [Вывод новостей и навигация](#вывод-новостей-и-навигация)
- [Комментарии, рейтинги и опросы](#комментарии-рейтинги-и-опросы)
- [Пользователи и авторизация](#пользователи-и-авторизация)
- [Защита от ботов и безопасность](#защита-от-ботов-и-безопасность)
- [SEO и мета-данные](#seo-и-мета-данные)
- [Реклама и монетизация](#реклама-и-монетизация)
- [Доска объявлений](#доска-объявлений)
- [Импорт, экспорт и парсинг](#импорт-экспорт-и-парсинг)
- [Медиа, галереи и редакторы](#медиа-галереи-и-редакторы)
- [Магазин, платежи и финансы](#магазин-платежи-и-финансы)
- [Формы, рассылки и уведомления](#формы-рассылки-и-уведомления)
- [Сообщество и социальные сети](#сообщество-и-социальные-сети)
- [Информеры и виджеты](#информеры-и-виджеты)
- [Игры, спорт и мероприятия](#игры-спорт-и-мероприятия)
- [Шаблоны и интерфейс](#шаблоны-и-интерфейс)
- [Системные и инструменты разработчика](#системные-и-инструменты-разработчика)

### Создание и редактирование контента

| Плагин | Краткое описание |
|---|---|
| [addnews](./addnews/plugin.md) | Добавление новостей с сайта Add news from front-end |
| [addnews_2](./addnews_2/plugin.md) | Добавление новостей с сайта |
| [ai_rewriter](./ai_rewriter/plugin.md) | Автоматический рерайт текста новости при добавлении/редактировании через выбранного ИИ-провайдера |
| [autokeys](./autokeys/plugin.md) | Автоматическое добавление поля keywords |
| [cat_description](./cat_description/plugin.md) | Описание категорий |
| [content_generator](./content_generator/plugin.md) | Создание тестовых данных |
| [fish](./fish/plugin.md) | Наполнение рыбой |
| [ireplace](./ireplace/plugin.md) | Замена подстрок в БД |
| [ireplace/ireplace](./ireplace/ireplace/plugin.md) | Замена подстрок в БД |
| [make_links](./make_links/plugin.md) | Превращает заданные слова в новостях в ссылки на главную страницу. |
| [news_templates](./news_templates/plugin.md) | Предустановленные шаблоны текста для вставки в редактор новости |
| [nsched](./nsched/plugin.md) | Публикация/снятие с публикации новостей по расписанию |
| [nsm](./nsm/plugin.md) | Позволяет добавлять/редактировать новости со страниц сайта, не заходя в админку |
| [re_stat](./re_stat/plugin.md) | Управление перенаправлением статических страниц |
| [text_replace](./text_replace/plugin.md) | Подмена слов на ссылки |
| [varmgr](./varmgr/plugin.md) | Управление доп. переменными в новостях |
| [xfields](./xfields/plugin.md) | Дополнительные поля для новостей, пользователей и табличных данных |

### Вывод новостей и навигация

| Плагин | Краткое описание |
|---|---|
| [archive](./archive/plugin.md) | Показать архив новостей сайта (с ng-helpers v0.2.2) |
| [blokmanager](./blokmanager/plugin.md) | Управление блоками сайта |
| [breadcrumbs](./breadcrumbs/plugin.md) | Показывает посетителю его местонахождение на сайте |
| [calendar](./calendar/plugin.md) | Показать календарь |
| [favorites](./favorites/plugin.md) | Отображение новостей из закладок администратора |
| [lastnews](./lastnews/plugin.md) | Отображение последних новостей |
| [menu_pro](./menu_pro/plugin.md) | Отображение меню |
| [neighboring_news](./neighboring_news/plugin.md) | Предыдущая и следующая новости |
| [news_informer](./news_informer/plugin.md) | Выводит блок новостей для вставки на другие сайты |
| [news_ins](./news_ins/plugin.md) | Выборка новостей по запросу и вывод в статику |
| [other_user_news](./other_user_news/plugin.md) | Другие новости от пользователя |
| [plugin_update](./plugin_update/plugin.md) | Отображение популярных новостей |
| [popular](./popular/plugin.md) | Отображение популярных новостей |
| [same_category_news](./same_category_news/plugin.md) | Выводит внутри новости список новостей из такой(их)-же категории что и данная новость |
| [scn](./scn/plugin.md) | Выводит ссылки на другие новости из тех же категорий на странице полной новости. |
| [similar](./similar/plugin.md) | Показывает новости с совпадающими тегами |
| [tags](./tags/plugin.md) | Использование тегов и облака тегов (совместимо с PHP 8.3) |
| [top_news](./top_news/plugin.md) | Отображение популярных новостей |
| [ublog](./ublog/plugin.md) | Показывает все новости пользователя на отдельной странице |
| [user_news](./user_news/plugin.md) | Новости пользователей |
| [x_filter](./x_filter/plugin.md) | Фильтр новостей по категориям и дополнительным полям. |
| [xfilter](./xfilter/plugin.md) | Фильтр новостей по категориям и дополнительным полям |
| [xmenu](./xmenu/plugin.md) | Плагин для управления меню на сайте |
| [xnews](./xnews/plugin.md) | Вывод блоков новостей |

### Комментарии, рейтинги и опросы

| Плагин | Краткое описание |
|---|---|
| [comments](./comments/plugin.md) | Комментарии пользователей |
| [comments_akismet](./comments_akismet/plugin.md) | Фильтрует спам в комментариях |
| [complain](./complain/plugin.md) | Позволяет сообщить автору новости/администратору о проблеме |
| [filter](./filter/plugin.md) | Заменяет или блокирует заданные фразы в комментариях. |
| [lastcomments](./lastcomments/plugin.md) | Вывод последних комментариев |
| [newsvotes](./newsvotes/plugin.md) | Создание и проведение опросов, связанных с новостями. |
| [rangs](./rangs/plugin.md) | Ведение рейтинга новостей, статей, пользователей и комментариев |
| [rating](./rating/plugin.md) | Ведение рейтинга новостей |
| [rating/rating](./rating/rating/plugin.md) | Ведение рейтинга новостей, статей, пользователей и комментариев |
| [rating1/rating](./rating1/rating/plugin.md) | Ведение рейтинга новостей, статей, пользователей и комментариев |
| [reputation](./reputation/plugin.md) | Репутация пользователей |
| [show_comments](./show_comments/plugin.md) | Плагин выводит список всех комментариев на сайте |
| [subscribe_comments](./subscribe_comments/plugin.md) | Позволяет подписываться на комментарии с отложенной рассылкой |
| [thanks](./thanks/plugin.md) | Кнопка/ссылка "Спасибо", нажав на которую, пользователь благодарит автора новости/статьи |
| [unirating](./unirating/plugin.md) | Универсальный рейтинг |
| [voting](./voting/plugin.md) | Управление голосованиями |

### Пользователи и авторизация

| Плагин | Краткое описание |
|---|---|
| [auth_basic](./auth_basic/plugin.md) | базовая авторизация |
| [auth_loginza](./auth_loginza/plugin.md) | Аутентификация через Google, Yandex, Twitter, Facebook и т.д. |
| [auth_punbb](./auth_punbb/plugin.md) | авторизация с использованием БД форума punBB |
| [auth_social](./auth_social/plugin.md) | Аутентификация через ВК, Google, Yandex, Facebook и т.д. |
| [auth_vb](./auth_vb/plugin.md) | авторизация с использованием БД форума vBulletin |
| [avatar_news](./avatar_news/plugin.md) | Вывод аватара пользователя, который добавил новость |
| [bookmarks](./bookmarks/plugin.md) | Закладки пользователей |
| [category_access](./category_access/plugin.md) | Управление доступом к категориям по группам и персональным правилам |
| [journalist](./journalist/plugin.md) | Плагин выводит информацию о работе журналистов |
| [k_online](./k_online/plugin.md) | Показвыает кто сейчас на сайте |
| [news_author_info](./news_author_info/plugin.md) | Информации об авторе новости |
| [suser](./suser/plugin.md) | поиск и сортировка пользователей |
| [top_active_users](./top_active_users/plugin.md) | Топ активных пользователей |
| [uprofile](./uprofile/plugin.md) | Управление/отображение профиля пользователя |
| [uprofile_del](./uprofile_del/plugin.md) | Возможность пользователю удалить свой аккаунт с сайта |
| [user_ranks](./user_ranks/plugin.md) | Присвоение пользователям рангов |
| [userinfo_news](./userinfo_news/plugin.md) | Вывод инфо о пользователе, который добавил новость |
| [userlist](./userlist/plugin.md) | Cписок пользователей |
| [who_online](./who_online/plugin.md) | Кто сейчас на сайте |

### Защита от ботов и безопасность

| Плагин | Краткое описание |
|---|---|
| [ng-advanced-captcha](./ng-advanced-captcha/plugin.md) | Продвинутая защита форм от ботов. Локальная система с несколькими типами капчи без внешних сервисов. |
| [ng-captcha](./ng-captcha/plugin.md) | Универсальная защита форм от ботов с поддержкой Google reCAPTCHA v3, Cloudflare Turnstile и Яндекс SmartCaptcha |
| [ng-turnstile](./ng-turnstile/plugin.md) | Невидимая защита от ботов с Cloudflare Turnstile. Современная альтернатива CAPTCHA без головоломок. |
| [ng-yandex-captcha](./ng-yandex-captcha/plugin.md) | Защита форм сайта от интернет-ботов с Яндекс SmartCaptcha. Предназначен для плагинов comments, feedback и... |
| [redir](./redir/plugin.md) | Предупреждает посетителя перед переходом по внешней ссылке. |
| [tblank](./tblank/plugin.md) | Предупреждает посетителя перед переходом по внешней ссылке. |
| [xsyslog](./xsyslog/plugin.md) | Просмотр журнала действий пользователей |

### SEO и мета-данные

| Плагин | Краткое описание |
|---|---|
| [canonical](./canonical/plugin.md) | Автодобавление тега canonical для предотвращения дублей |
| [gsmg](./gsmg/plugin.md) | Генерация карты сайта для Google |
| [ognews](./ognews/plugin.md) | Добавляет Open Graph-разметку для новостей при публикации ссылок в соцсетях и мессенджерах. |
| [robots_editor](./robots_editor/plugin.md) | Плагин для редактирования файла robots.txt |
| [simple_title](./simple_title/plugin.md) | Управление заголовками |
| [simple_title_pro](./simple_title_pro/index.php) | Настраивает заголовки главной страницы, категорий, новостей и статических страниц. |
| [sitemap](./sitemap/plugin.md) | Карта сайта (modernized with ng-helpers v0.2.2, PHP 8.0+) |
| [t3s_meta](./t3s_meta/plugin.md) | генерация метатегов согласно аудиту сеошника |
| [wpinger](./wpinger/plugin.md) | Уведомляет поисковые системы об обновлениях сайта через XML-RPC. |

### Реклама и монетизация

| Плагин | Краткое описание |
|---|---|
| [ads](./ads/plugin.md) | Реклама на сайте |
| [ads_linkfeed](./ads_linkfeed/plugin.md) | Реклама с площадки LINKFEED.RU на сайте |
| [ads_pro](./ads_pro/plugin.md) | Реклама на сайте |
| [ads_sape](./ads_sape/plugin.md) | Реклама с площадки SAPE.RU на сайте |
| [ads_trade7](./ads_trade7/plugin.md) | Тизерная реклама trade7.ru |
| [mainlink](./mainlink/plugin.md) | Интегрирует ссылки рекламной сети MainLink на сайте. |
| [posters](./posters/plugin.md) | Создание и вывод анонсов на страницах сайта. |

### Доска объявлений

| Плагин | Краткое описание |
|---|---|
| [adssearch](./adssearch/plugin.md) | Поиск и сортировка новостей-обьявлений |
| [adssearch1](./adssearch1/plugin.md) | Поиск и сортировка новостей-обьявлений |
| [adssearch2](./adssearch2/plugin.md) | Поиск и сортировка новостей-обьявлений |
| [adssearch_id](./adssearch_id/plugin.md) | Поиск новостей-обьявлений по ид |
| [adssearchmetro](./adssearchmetro/plugin.md) | Поиск и сортировка по метро новостей-обьявлений |
| [adssearchregion](./adssearchregion/plugin.md) | Поиск и сортировка региональных новостей-обьявлений |
| [adssearchzarubej](./adssearchzarubej/plugin.md) | Поиск и сортировка зарубежных новостей-обьявлений |
| [zboard](./zboard/plugin.md) | Организует на сайте доску объявлений |

### Импорт, экспорт и парсинг

| Плагин | Краткое описание |
|---|---|
| [advego_import](./advego_import/plugin.md) | Плагин импортирует контент с advego.ru |
| [content_parser](./content_parser/plugin.md) | Универсальный парсер контента: RSS, Telegram (MadelineProto), VK, Instagram. Поддержка приватных каналов с... |
| [csv_import](./csv_import/plugin.md) | Импорт товаров (новостей) из CSV и YML (Яндекс.Маркет) с маппингом колонок, xfields и загрузкой изображений |
| [csv_reimport](./csv_reimport/plugin.md) | Обновление дополнительных полей существующих новостей из CSV |
| [grab](./grab/plugin.md) | Импортирует новости с других сайтов и добавляет их в NGCMS. |
| [rss_export](./rss_export/plugin.md) | Экспорт новостей в формате RSS |
| [rss_import](./rss_import/plugin.md) | Импорт новостей через RSS (ng-helpers v0.2.2, PHP 8.0+) |
| [rss_yandex](./rss_yandex/plugin.md) | Экспорт RSS потока для Яndex (ng-helpers v0.2.2, PHP 8.0+) |
| [turbo_yandex](./turbo_yandex/plugin.md) | RSS поток для Yandex Turbo |

### Медиа, галереи и редакторы

| Плагин | Краткое описание |
|---|---|
| [audioplayer](./audioplayer/plugin.md) | HTML5-плеер с плейлистом из файлов в папке uploads. |
| [bb_media](./bb_media/plugin.md) | BB код [MEDIA] |
| [code_highlight](./code_highlight/plugin.md) | Позволяет выделять синтаксис кода в новостях |
| [count_download](./count_download/count_download.php) | Сохраняет и показывает количество скачиваний файлов. |
| [downloadcounter](./downloadcounter/plugin.md) | Добавляет поддержку BB-тега [COUNTER] |
| [filecleaner](./filecleaner/plugin.md) | Поиск и безопасное удаление файлов из uploads, которые не используются в новостях. |
| [gallery](./gallery/plugin.md) | Управление галереями и отображение изображений на сайте. |
| [gmanager](./gmanager/plugin.md) | Позволяет управлять галереями на сайте |
| [gmanager/gmanager](./gmanager/gmanager/plugin.md) | Позволяет управлять галереями на сайте |
| [lazy_load](./lazy_load/plugin.md) | Автоматически добавляет нативную отложенную загрузку изображений на сайте |
| [plugin_highslide/plugin_highslide/hsgallery](./plugin_highslide/plugin_highslide/hsgallery/plugin.md) | Highslide превью и Создание фотогалерей\слайдшоу на статических страницах из каталога с фото |
| [qrcode](./qrcode/plugin.md) | Генерирует QRcode |
| [redaktor](./redaktor/plugin.md) | redaktor WysiBB. |
| [showpic](./showpic/plugin.md) | Показывает изображение на отдельной странице. |
| [syntax_highlighter](./syntax_highlighter/plugin.md) | Syntax Highlighter for Templates. |
| [tracker](./tracker/plugin.md) | BitTorrent треккер |
| [tracker/tracker](./tracker/tracker/plugin.md) | BitTorrent треккер |
| [videothumb](./videothumb/plugin.md) | Превью-изображения с YouTube |
| [wysiwyg](./wysiwyg/plugin.md) | Визуальный редактор wysiwyg |
| [zgallery](./zgallery/plugin.md) | Управление галереями |

### Магазин, платежи и финансы

| Плагин | Краткое описание |
|---|---|
| [basket](./basket/plugin.md) | Корзина заказа |
| [compare](./compare/plugin.md) | Сравнение товаров через cookie |
| [currencies](./currencies/plugin.md) | Мультивалютность с автокурсами ЦБ РФ |
| [currency](./currency/plugin.md) | Информер валют |
| [fin_sms_rb](./fin_sms_rb/plugin.md) | Пополнение счёта :: SMS :: Russian Billing |
| [fin_smscoin](./fin_smscoin/plugin.md) | Пополнение счёта :: SMS (smscoin.com) |
| [fin_wm](./fin_wm/plugin.md) | Пополнение счёта :: WebMoney |
| [finance](./finance/plugin.md) | Баланс пользователей, платный доступ к новостям и пополнение через Payments |
| [ngcms_eshop-master/engine/plugins/eshop](./ngcms_eshop-master/engine/plugins/eshop/plugin.md) | Организует на сайте интернет магазин |
| [ngcms_eshop-master/engine/plugins/breadcrumbs](./ngcms_eshop-master/engine/plugins/breadcrumbs/plugin.md) | Показывает посетителю его местонахождение на сайте |
| [ngcms_eshop-master/engine/plugins/gsmg](./ngcms_eshop-master/engine/plugins/gsmg/plugin.md) | Генерация карты сайта для Google |
| [ngcms_eshop-master/engine/plugins/messaging](./ngcms_eshop-master/engine/plugins/messaging/plugin.md) | Массовая рассылка сообщений по email и ЛС |
| [payments](./payments/plugin.md) | Платёжные адаптеры для магазина |
| [zakaz](./zakaz/plugin.md) | Форма заказа запчастей |

### Формы, рассылки и уведомления

| Плагин | Краткое описание |
|---|---|
| [avtek_callback](./avtek_callback/plugin.md) | Конструктор форм обратной связи (Email + Telegram + Leads + XLS) |
| [cookienotice](./cookienotice/plugin.md) | Всплывающее уведомление об использовании файлов cookie |
| [faq](./faq/plugin.md) | Плагин "Вопросы и ответы" с поддержкой ng-helpers v0.2.2: безопасный доступ к массивам через arrayget()... |
| [feedback](./feedback/plugin.md) | Генератор форм обратной связи с поддержкой ng-helpers v0.2.2: безопасный доступ к массивам через arrayget()... |
| [jchat_tgnotify](./jchat_tgnotify/plugin.md) | Надстройка для jChat, отправляющая уведомления администратору в Telegram о новых сообщениях в чате... |
| [mailing](./mailing/plugin.md) | Плагин для массовых email-рассылок с поддержкой сегментации, вложений, отложенной отправки и авто-рассылки... |
| [messaging](./messaging/plugin.md) | Массовая рассылка сообщений по email и ЛС |
| [news_feedback](./news_feedback/plugin.md) | Обратная связь в новости |
| [news_feedback_main](./news_feedback_main/plugin.md) | Обратная связь в новости |
| [news_messaging](./news_messaging/plugin.md) | Массовая рассылка новостей по email |
| [webpush](./webpush/plugin.md) | Web Push уведомления для подписчиков (VAPID). Библиотека встроена в плагин. Требует только HTTPS. |

### Сообщество и социальные сети

| Плагин | Краткое описание |
|---|---|
| [forum](./forum/plugin.md) | Форумный функционал с интеграцией новостных страниц и комментариев. |
| [guestbook](./guestbook/plugin.md) | Гостевая книга сайта |
| [jchat](./jchat/plugin.md) | AJAX based чат для сайта |
| [lasttopics](./lasttopics/plugin.md) | Вывод последних сообщений с любого форума (через RSS) |
| [lasttweets](./lasttweets/plugin.md) | Вывод последних постов с twitter.com |
| [pm](./pm/plugin.md) | Обмен приватными сообщениями между пользователями |
| [popular_services](./popular_services/plugin.md) | Добавляет ссылки в такие сервисы как: Яндекс, Вконтакте, Live Journal, Buzz, Facebook, Mail.ru, Twitter... |
| [share](./share/plugin.md) | Блок «Поделиться» новостью в социальных сетях |
| [social](./social/plugin.md) | Добавляет ссылки для публикации новости в социальных сервисах. |
| [twitter_post](./twitter_post/plugin.md) | Отправляет новости сайта в Twitter. |

### Информеры и виджеты

| Плагин | Краткое описание |
|---|---|
| [elka](./elka/plugin.md) | Вывод чего-либо на определенных страницах сайта |
| [ga_stat](./ga_stat/plugin.md) | Показывает графики статистики Google Analytics |
| [google_widget](./google_widget/plugin.md) | Клиентский виджет Google Translate с выбором языков (без API-ключа) |
| [holiday_decor](./holiday_decor/plugin.md) | Автоматическое добавление гирлянды и снега на сайте. |
| [holidays](./holidays/plugin.md) | Показывает прошедшие и ближайшие праздники с количеством дней до события. |
| [kurskz](./kurskz/plugin.md) | Вывод в сайдбаре информации из другого движка, в данном случае из каталога vkaragande |
| [meteo1](./meteo1/plugin.md) | Информер погоды |
| [mysidebar](./mysidebar/plugin.md) | Вывод в сайдбаре информации из другого движка, в данном случае из каталога vkaragande |
| [quotes](./quotes/plugin.md) | Отображает цитаты на главной странице или в блоке |
| [randtext](./randtext/plugin.md) | Вывод случайной фразы |
| [site_stats](./site_stats/plugin.md) | Вывод количественной статистики сайта количество новостей, пользователей, страниц и т.д. |
| [stats](./stats/plugin.md) | Вывод количественной статистики сайта количество новостей, пользователей, страниц и т.д. |
| [weather](./weather/plugin.md) | Отображает текущую погоду через TWIG |
| [ytranslate](./ytranslate/plugin.md) | Перевод страниц через Yandex, Google, Microsoft, LibreTranslate и DeepL с fallback |

### Игры, спорт и мероприятия

| Плагин | Краткое описание |
|---|---|
| [boxers](./boxers/plugin.md) | Рейтинги боксеров |
| [cs_emulation](./cs_emulation/plugin.md) | Вывод результатов соревнований |
| [csmonitor](./csmonitor/plugin.md) | Показывает состояние игровых серверов Counter-Strike. |
| [events](./events/plugin.md) | Организует на сайте систему мероприятий |
| [football_stats](./football_stats/plugin.md) | Статистика футбольных чемпионатов, матчей, команд и игроков. |
| [testmanager](./testmanager/plugin.md) | Генератор тестов проверки знаний |
| [topplayers](./topplayers/plugin.md) | Выводит рейтинги игроков и страницы их профилей. |

### Шаблоны и интерфейс

| Плагин | Краткое описание |
|---|---|
| [check_pda](./check_pda/plugin.md) | Определяет тип устройства посетителя для адаптации отображения сайта. |
| [multi_main](./multi_main/plugin.md) | Плагин позволяет Вам настраивать выбор между размыми main.tpl |
| [switcher](./switcher/plugin.md) | Переключение шаблонов/языков пользователем |
| [template_switch](./template_switch/plugin.md) | Переключение шаблонов |

### Системные и инструменты разработчика

| Плагин | Краткое описание |
|---|---|
| [clear_config](./clear_config/plugin.md) | Удаляет настройки плагинов из файлов конфигураций, создание и восстановление резервных копий |
| [cron](./cron/plugin.md) | Совместимость со встроенным планировщиком задач NGCMS |
| [dbcache](./dbcache/plugin.md) | Кеширование безопасных SELECT-запросов через файловое хранилище |
| [echo_test](./echo_test/plugin.md) | Демонстрационный плагин для проверки работы NGCMS. |
| [helloworld](./helloworld/plugin.md) | Демонстрационный плагин: страница + суффикс заголовков новостей + счётчик посещений. |
| [ip_geo](./ip_geo/readme.txt) | Определение страны и города по IP на базе Sypex Geo (SxGeo.php, SxGeo.dat). Манифеста плагина нет, инструкция в readme.txt |
| [ng-helpers](./ng-helpers/plugin.md) | Расширенная коллекция вспомогательных функций для плагинов NGCMS (60+ функций). |
| [update_to_git](./update_to_git/plugin.md) | Раздельная проверка и применение обновлений ядра и плагинов из GitHub. |

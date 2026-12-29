<section class="file-library">
    <style>
        .file-library .file-library-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 20px; font-size: 14px; }
        .file-library .file-library-filters label { display: flex; flex-direction: column; align-items: stretch; gap: 4px; margin: 0; }
        .file-library .file-library-filters input, .file-library .file-library-filters select { box-sizing: border-box; width: 100%; min-width: 0; font-size: 14px; }
        .file-library .file-library-actions { display: flex; align-items: end; gap: 10px; }
        .file-library table { width: 100%; font-size: 13px; }
        .file-library td, .file-library th { padding: 8px; vertical-align: top; }
        .file-library td { overflow-wrap: anywhere; }
        .file-library code { white-space: normal; overflow-wrap: anywhere; }
        @media (max-width: 1100px) {
            .file-library table, .file-library tbody, .file-library tr, .file-library td { display: block; width: 100%; box-sizing: border-box; }
            .file-library thead { display: none; }
            .file-library tr { margin-bottom: 12px; border: 1px solid #ddd; }
            .file-library td { display: flex; gap: 10px; border: 0; }
            .file-library td::before { content: attr(data-label); flex: 0 0 105px; font-weight: bold; }
        }
    </style>
    <h1>Файловая библиотека</h1>
    <form class="file-library-filters" method="get" action="{{ form_url|e }}">
        {% for key, value in form_query %}<input type="hidden" name="{{ key|e }}" value="{{ value|e }}">{% endfor %}
        <label>Название <input type="search" name="fl_q" value="{{ filters.fl_q|e }}"></label>
        <label>Тип
            <select name="fl_type">
                <option value="">Все типы</option>
                {% for type in types %}<option value="{{ type|e }}"{% if filters.fl_type == type %} selected{% endif %}>{{ type|e }}</option>{% endfor %}
            </select>
        </label>
        <label>Размер от, байт <input type="number" min="0" name="fl_min_size" value="{{ filters.fl_min_size|e }}"></label>
        <label>Размер до, байт <input type="number" min="0" name="fl_max_size" value="{{ filters.fl_max_size|e }}"></label>
        <label>Загружен с <input type="date" name="fl_from" value="{{ filters.fl_from|e }}"></label>
        <label>Загружен по <input type="date" name="fl_to" value="{{ filters.fl_to|e }}"></label>
        <label>Скачиваний от <input type="number" min="0" name="fl_min_downloads" value="{{ filters.fl_min_downloads|e }}"></label>
        <label>Сортировка
            <select name="fl_sort">
                {% for value, label in {'newest': 'Новые', 'oldest': 'Старые', 'name': 'Название', 'size_asc': 'Размер по возрастанию', 'size_desc': 'Размер по убыванию', 'popular': 'Самые скачиваемые'} %}
                    <option value="{{ value|e }}"{% if filters.fl_sort == value %} selected{% endif %}>{{ label|e }}</option>
                {% endfor %}
            </select>
        </label>
        <div class="file-library-actions">
            <button type="submit">Найти</button>
            <a href="{{ reset_url|e }}">Сбросить</a>
        </div>
    </form>
    {% if errors %}<div role="alert">{% for error in errors %}<p>{{ error|e }}</p>{% endfor %}</div>{% endif %}
    {% if entries %}
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Файл</th><th>Тип</th><th>Размер, байт</th><th>Загружен</th><th>Скачиваний</th><th>SHA-256</th><th>Описание</th><th></th></tr></thead>
                <tbody>
                {% for entry in entries %}
                    <tr>
                        <td data-label="Файл">{{ entry.name|e }}</td>
                        <td data-label="Тип">{{ entry.extension|e }}</td>
                        <td data-label="Размер, байт">{{ entry.size }}</td>
                        <td data-label="Загружен">{{ entry.date|date('d.m.Y') }}</td>
                        <td data-label="Скачиваний">{{ entry.downloads }}</td>
                        <td data-label="SHA-256"><code>{{ entry.hash|e }}</code></td>
                        <td data-label="Описание">{{ entry.description|e|nl2br }}</td>
                        <td data-label="Скачивание"><a href="{{ entry.url|e }}">Скачать</a></td>
                    </tr>
                {% endfor %}
                </tbody>
            </table>
        </div>
        {{ pagination|raw }}
    {% elseif not errors %}
        <p>Файлы не найдены.</p>
    {% endif %}
</section>

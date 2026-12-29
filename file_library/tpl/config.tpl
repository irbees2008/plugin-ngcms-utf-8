<tr><td colspan="2">
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link{% if tab == 'settings' %} active{% endif %}" href="{{ base_url|e }}">Настройки</a></li>
        <li class="nav-item"><a class="nav-link{% if tab == 'files' %} active{% endif %}" href="{{ base_url|e }}&amp;tab=files">Файлы</a></li>
    </ul>
{% if tab == 'files' %}
    <input type="hidden" name="tab" value="files">
    <input type="hidden" name="page" value="{{ page }}">
    <h4>Описания файлов</h4>
    {% if files %}
        {% for file in files %}
            <div class="form-group">
                <label for="file-description-{{ file.id }}">{{ file.name|e }} (#{{ file.id }})</label>
                <input type="hidden" name="file_ids[]" value="{{ file.id }}">
                <textarea class="form-control" id="file-description-{{ file.id }}" name="description[{{ file.id }}]" rows="2">{{ file.description|e }}</textarea>
            </div>
        {% endfor %}
        {% if page_count > 1 %}<div class="mt-3">{{ pagination|raw }}</div>{% endif %}
    {% else %}
        <p>В выбранных категориях и форматах файлы не найдены.</p>
    {% endif %}
    </td></tr>
{% endif %}

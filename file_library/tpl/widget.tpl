<section class="file-library-widget">
    <h3>Файлы</h3>
    {% if entries %}
        <ul>
            {% for entry in entries %}
                <li><a href="{{ entry.url|e }}">{{ entry.name|e }}</a> ({{ entry.downloads }})</li>
            {% endfor %}
        </ul>
        <a href="{{ catalog_url|e }}">Все файлы</a>
    {% else %}
        <p>Файлы не найдены.</p>
    {% endif %}
</section>

<div class="block block-site_stats">
    <h3 class="block-title">{{ lang['site_stats:block-stats'] }}</h3>
    <ul>
        {% for entry in stats %}
            <li>{{ entry.title }}: <b>{{ entry.count }}</b></li>
        {% endfor %}
    </ul>

    {% if news_breakdown %}
    <ul>
        {% for entry in news_breakdown %}
            <li>{{ entry.title }}: <b>{{ entry.count }}</b></li>
        {% endfor %}
    </ul>
    {% endif %}
    {% if activity %}
    <ul>
        {% for period in activity %}
            <li>{{ period.title }}: {% for item in period.items %}{{ item.title }}: <b>{{ item.count }}</b>{% if not loop.last %}, {% endif %}{% endfor %}</li>
        {% endfor %}
    </ul>
    {% endif %}

    <h3 class="block-title">{{ lang['site_stats:block-online'] }}</h3>
    <ul>
        {% for entry in online %}
            <li>{{ entry.title }} <b>{{ entry.count }}</b> {{ entry.content }}</li>
        {% endfor %}
    </ul>
</div>

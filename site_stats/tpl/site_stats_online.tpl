<div class="block block-site_stats-online">
    <h3 class="block-title">{{ lang['site_stats:block-online'] }}</h3>
    <ul>
        {% for entry in online %}
            <li>{{ entry.title }} <b>{{ entry.count }}</b> {{ entry.content }}</li>
        {% endfor %}
    </ul>
</div>

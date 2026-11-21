<link rel="stylesheet" href="{{ google_widget.assets_url|e('html_attr') }}/google-widget.css?v=1.02">
{% if google_widget.location == 'sidebar' %}
<div class="block google-widget__sidebar-block">
    <div class="block-title">{{ google_widget.title|e('html') }}</div>
{% endif %}
<div class="google-widget google-widget--{{ google_widget.location|e('html_attr') }} notranslate" translate="no" data-google-widget data-source-lang="{{ google_widget.default_lang|e('html_attr') }}">
    {% for language in google_widget.langs %}
        <button type="button" class="google-widget__language" data-google-lang="{{ language.code|e('html_attr') }}" title="{{ language.name|e('html_attr') }}" aria-label="{{ language.name|e('html_attr') }}">
            <span class="google-widget__flag" aria-hidden="true">{{ language.flag }}</span>
            <span class="google-widget__code">{{ language.label|e('html') }}</span>
        </button>
    {% endfor %}
</div>
{% if google_widget.location == 'sidebar' %}
</div>
{% endif %}
<div id="google-widget-native" class="google-widget__native notranslate" translate="no" aria-hidden="true"></div>
<script src="{{ google_widget.assets_url|e('html_attr') }}/google-widget.js?v=1.02" defer></script>

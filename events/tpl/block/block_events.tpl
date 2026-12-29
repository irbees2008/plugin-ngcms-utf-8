{% if entries %}
<section class="events_block">
	<ul class="events_list">
		{% for entry in entries %}
		<li class="event_item">
			<h3><a href="{{entry.fulllink|e}}">{{entry.announce_name|e}}</a></h3>
			{% if entry.cat_name %}
			<div class="event_category"><a href="{{entry.catlink|e}}">{{entry.cat_name|e}}</a></div>
			{% endif %}
			{% if entry.date %}
			<time datetime="{{entry.date|date('c')}}">{{entry.date|date('d.m.Y H:i')}}</time>
			{% endif %}
			{% if entry.author %}
			<div class="event_author"><a href="{{entry.ulink|e}}">{{entry.author|e}}</a></div>
			{% endif %}
			{% if entry.announce_description %}
			<div class="event_description">{{entry.announce_description|e}}</div>
			{% endif %}
			<div class="event_views">Просмотров: {{entry.views|e}}</div>
		</li>
		{% endfor %}
	</ul>
</section>
{% endif %}

<div class="events items">
{% for entry in entries %}
				<div class="event">
					<a href="{{entry.fulllink|e}}" class="event_name">{{entry.announce_name|e}}</a>
					<div class="event_info">
						<span class="time">{{entry.date|date('Y-m-d h:i:s')}}</span>
						<span class="place">{{entry.announce_place|e}}</span>
					</div>
					<div class="user_info">
						<a href="{{entry.author_link|e}}" class="avatar">
                            <img alt="" src="{{entry.avatar|e}}" class="avatar_round">
                        </a>
                        <div class="info">
                            <a href="{{entry.author_link|e}}" class="name">{{entry.uname|e}}</a>
                            <div class="about">
                                <span>{{entry.uage|e}} {{entry.wordage|e}}</span>, <span>{{entry.ucity|e}}</span>
                            </div>
                        </div>
                        <div class="clear"></div>
					</div>
					<div class="description">
						<div class="head">Описание</div>
						<span class="text">
							{{entry.announce_description|e}}
						</span>
					</div>
					<a href="{{entry.fulllink|e}}" class="comments">Подробнее...</a>
				</div>
{% endfor %}
<div class="clear"></div>
{{pagesss|raw}}
</div>
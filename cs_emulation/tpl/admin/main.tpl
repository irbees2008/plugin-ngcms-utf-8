{% set types = ['Групповой этап', 'Single elimination', 'Double elimination'] %}
{% set counts = ['—', '4', '8', '16', '32'] %}
{% if error %}<div class="alert alert-danger">{{ error|e }}</div>{% endif %}
{% if notice %}<div class="alert alert-info">{{ notice|e }}</div>{% endif %}
<p><a href="{{ base|e }}">Все соревнования</a></p>

{% if view == 'list' %}
  {% if not has_bracket_table %}
    <div class="alert alert-warning">Необходимо обновить таблицу сеток и перенести данные старой версии из кеша.</div>
  {% endif %}
  <form method="post" action="{{ base|e }}">
    <input type="hidden" name="token" value="{{ token|e('html_attr') }}">
    <input type="hidden" name="operation" value="upgrade">
    <button class="btn btn-outline-secondary" type="submit">Обновить таблицу и перенести сетки из кеша</button>
  </form>
  <p><a class="btn btn-primary" href="{{ base|e }}&amp;view=tournament_form">Добавить соревнование</a></p>
  <table class="table">
    <thead><tr><th>Название</th><th>Тип</th><th>Команд</th><th>Код для новости</th><th>Действия</th></tr></thead>
    <tbody>{% for tournament in tournaments %}
      <tr>
        <td><a href="{{ base|e }}&amp;view=tournament&amp;tid={{ tournament.id }}">{{ tournament.name|e }}</a></td>
        <td>{{ types[tournament.type]|default('Неизвестный')|e }}</td>
        <td>{{ counts[tournament.team_count]|default('—')|e }}</td>
        <td><code>{l_cs_{{ tournament.id }}}</code></td>
        <td>
          <a href="{{ base|e }}&amp;view=tournament_form&amp;id={{ tournament.id }}">Изменить</a>
          <form method="post" action="{{ base|e }}" onsubmit="return confirm('Удалить соревнование и все его команды, матчи и сетку?');">
            <input type="hidden" name="token" value="{{ token|e('html_attr') }}">
            <input type="hidden" name="operation" value="tournament_delete">
            <input type="hidden" name="id" value="{{ tournament.id }}">
            <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
          </form>
        </td>
      </tr>
    {% else %}<tr><td colspan="5">Соревнований пока нет.</td></tr>{% endfor %}</tbody>
  </table>
{% elseif view == 'tournament_form' %}
  <h3>{% if item %}Изменить{% else %}Добавить{% endif %} соревнование</h3>
  <form method="post" action="{{ base|e }}&amp;view=tournament_form{% if id %}&amp;id={{ id }}{% endif %}">
    <input type="hidden" name="token" value="{{ token|e('html_attr') }}">
    <input type="hidden" name="operation" value="tournament_save">
    <input type="hidden" name="id" value="{{ id ?: '' }}">
    <label>Название <input class="form-control" name="name" maxlength="255" required value="{{ item.name|default('')|e('html_attr') }}"></label>
    {% if not item %}
    <label>Тип <select class="form-control" name="type">
      {% for value, label in types %}<option value="{{ value }}">{{ label|e }}</option>{% endfor %}
    </select></label>
    <label>Число команд для плей-офф <select class="form-control" name="team_count">
      {% for value, label in counts %}{% if value > 0 %}<option value="{{ value }}">{{ label }}</option>{% endif %}{% endfor %}
    </select></label>
    {% endif %}
    <button class="btn btn-primary" type="submit">Сохранить</button>
  </form>
{% elseif view == 'tournament' %}
  <h3>{{ tournament.name|e }} — {{ types[tournament.type]|default('Неизвестный')|e }}</h3>
  {% if tournament.type == 0 %}
    <p><a href="{{ base|e }}&amp;view=team_form&amp;tid={{ tid }}">Добавить команду</a></p>
    <table class="table"><thead><tr><th>Команда</th><th>Группа</th><th>Флаг</th><th>Действия</th></tr></thead><tbody>
      {% for team in teams %}<tr><td>{{ team.name|e }}</td><td>{{ team.group|e }}</td><td>{{ team.flag|e }}</td><td>
        <a href="{{ base|e }}&amp;view=team_form&amp;tid={{ tid }}&amp;id={{ team.id }}">Изменить</a>
        <form method="post" action="{{ base|e }}&amp;view=tournament&amp;tid={{ tid }}" onsubmit="return confirm('Удалить команду и все её матчи?');">
          <input type="hidden" name="token" value="{{ token|e('html_attr') }}"><input type="hidden" name="operation" value="team_delete">
          <input type="hidden" name="tid" value="{{ tid }}"><input type="hidden" name="id" value="{{ team.id }}">
          <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
        </form></td></tr>
      {% else %}<tr><td colspan="4">Команд пока нет.</td></tr>{% endfor %}
    </tbody></table>
    <p><a href="{{ base|e }}&amp;view=game_form&amp;tid={{ tid }}">Добавить матч</a></p>
    <table class="table"><thead><tr><th>Команды</th><th>Счёт</th><th>Карта</th><th>Действия</th></tr></thead><tbody>
      {% for game in games %}<tr><td>{{ game.name1|e }} — {{ game.name2|e }}</td><td>{{ game.team1_score }}:{{ game.team2_score }}</td><td>{{ game.map|e }}</td><td>
        <a href="{{ base|e }}&amp;view=game_form&amp;tid={{ tid }}&amp;id={{ game.id }}">Изменить</a>
        <form method="post" action="{{ base|e }}&amp;view=tournament&amp;tid={{ tid }}" onsubmit="return confirm('Удалить матч?');">
          <input type="hidden" name="token" value="{{ token|e('html_attr') }}"><input type="hidden" name="operation" value="game_delete">
          <input type="hidden" name="tid" value="{{ tid }}"><input type="hidden" name="id" value="{{ game.id }}">
          <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
        </form></td></tr>
      {% else %}<tr><td colspan="4">Матчей пока нет.</td></tr>{% endfor %}
    </tbody></table>
  {% else %}
    {% if not has_bracket_table %}<div class="alert alert-warning">Перед сохранением выполните обновление на странице списка соревнований.</div>{% endif %}
    <p>Редактирование HTML сетки доступно только доверенным администраторам.</p>
    <form method="post" action="{{ base|e }}&amp;view=tournament&amp;tid={{ tid }}">
      <input type="hidden" name="token" value="{{ token|e('html_attr') }}"><input type="hidden" name="operation" value="bracket_save">
      <input type="hidden" name="tid" value="{{ tid }}">
      <textarea class="form-control" name="html" rows="20">{{ bracket|e }}</textarea>
      <button class="btn btn-primary" type="submit" {% if not has_bracket_table %}disabled{% endif %}>Сохранить сетку</button>
    </form>
  {% endif %}
{% elseif view == 'team_form' %}
  <h3>Команда — {{ tournament.name|e }}</h3>
  <form method="post" action="{{ base|e }}&amp;view=team_form&amp;tid={{ tid }}{% if id %}&amp;id={{ id }}{% endif %}">
    <input type="hidden" name="token" value="{{ token|e('html_attr') }}"><input type="hidden" name="operation" value="team_save">
    <input type="hidden" name="tid" value="{{ tid }}"><input type="hidden" name="id" value="{{ id ?: '' }}">
    <label>Название <input class="form-control" name="name" maxlength="255" required value="{{ item.name|default('')|e('html_attr') }}"></label>
    <label>Группа <select class="form-control" name="group">{% for group in 'A'..'Z' %}<option value="{{ group }}" {% if item.group|default('A') == group %}selected{% endif %}>{{ group }}</option>{% endfor %}</select></label>
    <label>Флаг <select class="form-control" name="flag">{% for flag in flags %}<option value="{{ flag|e('html_attr') }}" {% if item.flag|default('ru') == flag %}selected{% endif %}>{{ flag|e }}</option>{% endfor %}</select></label>
    <button class="btn btn-primary" type="submit">Сохранить</button>
  </form>
{% elseif view == 'game_form' %}
  <h3>Матч — {{ tournament.name|e }}</h3>
  <form method="post" action="{{ base|e }}&amp;view=game_form&amp;tid={{ tid }}{% if id %}&amp;id={{ id }}{% endif %}">
    <input type="hidden" name="token" value="{{ token|e('html_attr') }}"><input type="hidden" name="operation" value="game_save">
    <input type="hidden" name="tid" value="{{ tid }}"><input type="hidden" name="id" value="{{ id ?: '' }}">
    <label>Карта <input class="form-control" name="map" maxlength="255" required value="{{ item.map|default('')|e('html_attr') }}"></label>
    {% for number in [1, 2] %}
      {% set selected = attribute(item|default({}), 'team' ~ number ~ '_id')|default(0) %}
      <label>Команда {{ number }} <select class="form-control" name="team{{ number }}" required>
        <option value="">Выберите</option>{% for team in teams %}<option value="{{ team.id }}" {% if selected == team.id %}selected{% endif %}>{{ team.group|e }} — {{ team.name|e }}</option>{% endfor %}
      </select></label>
      <label>Счёт {{ number }} <input class="form-control" type="number" min="0" max="2147483647" name="score{{ number }}" required value="{{ attribute(item|default({}), 'team' ~ number ~ '_score')|default(0) }}"></label>
    {% endfor %}
    <p>Счёт 0:0 означает, что матч ещё не сыгран.</p>
    <button class="btn btn-primary" type="submit">Сохранить</button>
  </form>
{% endif %}

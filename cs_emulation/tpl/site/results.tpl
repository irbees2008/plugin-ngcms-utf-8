{% for name, group in groups %}
<div class="cs-emulation-group">
  <h3>Группа {{ name|e }}</h3>
  <table>
    <thead><tr><th>Команда</th><th>В</th><th>П</th><th>Н</th><th>+/-</th><th>О</th></tr></thead>
    <tbody>
      {% for team in group.teams %}
      <tr>
        <td>{% if team.flag matches '/^[a-z]{2}$/' %}<img src="{{ flags_url|e('html_attr') }}/{{ team.flag|e('html_attr') }}.gif" alt="{{ team.flag|e('html_attr') }}"> {% endif %}{{ team.name|e }}</td>
        <td>{{ team.wins }}</td><td>{{ team.losses }}</td><td>{{ team.draws }}</td>
        <td>{% if team.difference > 0 %}+{% endif %}{{ team.difference }}</td><td>{{ team.points }}</td>
      </tr>
      {% endfor %}
    </tbody>
  </table>
  <ul>
    {% for game in group.games %}
    <li>{{ game.name1|e }} — {{ game.name2|e }}:
      {% if game.score1 == 0 and game.score2 == 0 %}x:x{% else %}{{ game.score1 }}:{{ game.score2 }}{% endif %}
      ({{ game.map|e }})
    </li>
    {% endfor %}
  </ul>
</div>
{% endfor %}

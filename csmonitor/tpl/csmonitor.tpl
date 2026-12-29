<div class="csmonitor">
  {% if online %}
    <img src="{{ admin_url|raw }}/plugins/csmonitor/map/{{ ImageMap|raw }}.jpg" alt="{{ mapName|raw }}">
    <table>
      <tr><th>{{ labels.server|raw }}</th><td>{{ serverName|raw }}</td></tr>
      <tr><th>{{ labels.address|raw }}</th><td>{{ ip|raw }}</td></tr>
      <tr><th>{{ labels.map|raw }}</th><td>{{ mapName|raw }}</td></tr>
      <tr><th>{{ labels.players|raw }}</th><td>{{ playerNumber|raw }}/{{ maxPlayers|raw }}</td></tr>
    </table>
    {% if players_available %}
      <table>
        <tr><th>{{ labels.nickname|raw }}</th><th>{{ labels.score|raw }}</th><th>{{ labels.time|raw }}</th></tr>
        {{ entries|raw }}
      </table>
    {% else %}<p>{{ players_unavailable|raw }}</p>{% endif %}
  {% else %}
    <p>{{ status|raw }}{% if ip %}: {{ ip|raw }}{% endif %}</p>
  {% endif %}
</div>

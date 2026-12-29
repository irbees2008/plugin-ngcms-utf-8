<tr align="center" class="contRow1">
<td>{{ name|raw }}</td>
<td>{{ db_name|e }}</td>
<td>
<input type="image" src="{{ admin_url|e }}/plugins/boxers/tpl/images/edit.png" title="{{ lang['boxers:button_edit']|raw }}"  onmousedown="javascript:window.location.href='{{ admin_url|e }}/admin.php?mod=extra-config&plugin=boxers&action=editorganization&id={{ db_name|e }}'" />&#160;
<form method="post" action="{{ admin_url|e }}/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=delorganization">
<input type="hidden" name="token" value="{{ token|e }}" />
<input type="hidden" name="id" value="{{ db_name|e }}" />
<button type="submit" class="button" title="{{ lang['boxers:button_dell']|raw }}">X</button>
</form>
</td>
</tr>

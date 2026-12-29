<tr align="center" class="contRow1">
<td width="300">{{ full_name|raw }}</td>

<td width="300">
<input type="image" src="{{ admin_url|e }}/plugins/boxers/tpl/images/edit.png" title="{{ lang['boxers:button_edit']|raw }}"  onmousedown="javascript:window.location.href='{{ admin_url|e }}/admin.php?mod=extra-config&plugin=boxers&action=editboxer&id={{ id|e }}'" />&#160;&#160;&#160;&#160;&#160;&#160;
</td>
<td width="30">
<form method="post" action="{{ admin_url|e }}/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=delboxer">
<input type="hidden" name="token" value="{{ token|e }}" />
<input type="hidden" name="id" value="{{ id|e }}" />
<button type="submit" class="button" title="{{ lang['boxers:button_dell']|raw }}">X</button>
</form>
</td>
</tr>

<form method="post" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=editorganization-save">
<input type="hidden" name="token" value="{{ token|e }}" />
<input type="hidden" name="id" value="{{ db_name|e }}" />
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:list.organization.name']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" size="80" name="name" value="{{ name|raw }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:list.organization.db_name']|raw }}<br /><small>{{ lang['boxers:list.organization.db_name.tip']|raw }}<small></td>
<td width="50%" class="contentEntry2"><input type="text" size="80" name="db_name" value="{{ db_name|e }}" /></td>
</tr>
</table><br />

<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr><td width="100%" colspan="2">&nbsp;</td></tr>
<tr>
<td width="100%" colspan="2" class="contentEdit" align="center">
<input type="submit" value="{{ lang['boxers:button_edit']|raw }}" class="button" />
</td>
</tr>
</table>
</form>

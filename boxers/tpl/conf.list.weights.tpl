<table width="97%" class="content" border="0" cellspacing="0" cellpadding="0" align="center">
<tr align="center" width="100%" class="contHead">
<td width="70%">{{ lang['boxers:list.weights.name']|raw }}</td>
<td width="10%">ID</td>
<td width="8%">{{ lang['boxers:action']|raw }}</td>
</tr>
{{ entries|raw }}
<tr><td width="100%" colspan="3">&nbsp;</td></tr>
<tr>
<td width="100%" colspan="3" class="contentEdit" align="center">
<form method="post" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=addweight">
<input type="submit" value="{{ lang['boxers:button_add']|raw }}" class="button" />
</form>
</td>
</tr>
</table>

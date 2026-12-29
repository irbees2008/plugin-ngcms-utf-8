<form method="post" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=editfight-save">
<input type="hidden" name="token" value="{{ token|e }}" />
<input type="hidden" name="id_with" value="{{ id_with|e }}" />
<input type="hidden" name="id_who" value="{{ id_who|e }}" />
<input type="hidden" name="date" value="{{ date|e }}" />
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">Дата</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_date" id="f_date" value="{{ f_date|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">Фото</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_photo" value="{{ f_photo|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">Відео</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_video" value="{{ f_video|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">Детальніше</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_news" value="{{ f_news|e }}" /></td>
</tr>
</table>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr><td width="100%" colspan="2">&nbsp;</td></tr>
<tr>
<td width="100%" colspan="2" class="contentEdit" align="center">
<input type="submit" value="{{ lang['boxers:button_edit']|raw }}" class="button" />
</td>
</tr>
</table>
</form>

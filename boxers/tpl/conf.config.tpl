<form method="post" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=config-save">
<input type="hidden" name="token" value="{{ token|e }}" />
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:photos.url']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" size="80" name="photos_url" value="{{ _context['photos.url']|raw }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:photos.dir']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" size="80" name="photos_dir" value="{{ _context['photos.dir']|raw }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:pagination']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" size="80" name="pagination" value="{{ pagination|e }}" /></td>
</tr>
</table>

<fieldset>
<legend><b>{{ lang['boxers:legend_cache']|raw }}</b></legend>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
	<tr>
		<td width="80%" class="contentEntry1">{{ lang['boxers:label_cache']|raw }}<br /><small>{{ lang['boxers:descr_cache']|raw }}</small></td>
		<td width="20%" class="contentEntry2"><select name="cache"><option value="1" {{ selected_cache_1|e }}>{{ lang['boxers:cache_yes']|raw }}</option><option value="0" {{ selected_cache_0|e }}>{{ lang['boxers:cache_no']|raw }}</option></select></td>
	</tr>
	<tr>
		<td width="80%" class="contentEntry1">{{ lang['boxers:label_cacheExpire']|raw }}<br /><small>{{ lang['boxers:descr_cacheExpire']|raw }}</small></td>
		<td width="20%" class="contentEntry2"><input type="text" size="8" name="cacheExpire" value="{{ cacheExpire|e }}" /></td>
	</tr>
</table>
</fieldset>

<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr><td width="100%" colspan="2">&nbsp;</td></tr>
<tr>
<td width="100%" colspan="2" class="contentEdit" align="center">
<input type="submit" value="{{ lang['boxers:button_save']|raw }}" class="button" />
</td>
</tr>
</table>
</form>

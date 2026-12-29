<form method="post" enctype="multipart/form-data" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=ratings-save">
<input type="hidden" name="token" value="{{ token|e }}" />
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:ratings.count']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="number" min="0" style="width:410px;" name="ratings_count" value="{{ _context['ratings.count']|e }}" /><br /><small>{{ lang['boxers:ratings.count.help']|raw }}</small></td>
</tr>
</table><br />

{{ ratings|raw }}

<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr><td width="100%" colspan="2">&nbsp;</td></tr>
<tr>
<td width="100%" colspan="2" class="contentEdit" align="center">
<input type="submit" value="{{ lang['boxers:button_save']|raw }}" class="button" />
</td>
</tr>
</table>
</form>

<form method="post" enctype="multipart/form-data" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=history-ratings-save">
<input type="hidden" name="token" value="{{ token|e }}" />
<input type="submit" value="{{ lang['boxers:button_save_ratings']|raw }}" class="button" />
</form>

{% if history_migration_required %}
<form method="post" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=history-ratings-migrate">
<input type="hidden" name="token" value="{{ token|e }}" />
<p>{{ lang['boxers:history_migration_help']|raw }}</p>
<input type="submit" value="{{ lang['boxers:history_migrate']|raw }}" class="button" />
</form>
{% endif %}

<br /> <br />

<form method="post" enctype="multipart/form-data" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=history-ratings-delete">
<input type="hidden" name="token" value="{{ token|e }}" />
<fieldset>
<legend><b>{{ lang['boxers:history']|raw }}</b></legend>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">{{ history|raw }}
<input type="submit" value="{{ lang['boxers:button_dell']|raw }}" class="button" />
</td>
</tr>
</table>
</fieldset>
</form>

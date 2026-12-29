<script src="/engine/plugins/boxers/tpl/jquery.dd.js" type="text/javascript"></script>
<script src="/engine/plugins/boxers/tpl/jquery.wysiwyg.js" type="text/javascript"></script>
<script src="/engine/plugins/boxers/tpl/wysiwyg.link.js" type="text/javascript"></script>
<script type="text/javascript" src="{{ admin_url|e }}/includes/js/libsuggest.js"></script>
<script type="text/javascript" src="{{ admin_url|e }}/includes/js/ajax.js"></script>
<link rel="stylesheet" href="/engine/plugins/boxers/tpl/css/dd.css" type="text/css" />
<link rel="stylesheet" href="/engine/plugins/boxers/tpl/css/jquery.wysiwyg.css" type="text/css" />
<script>
	$(function() {
		$('.boxers-date').datetimepicker({
			format: 'Y-m-d', timepicker: false, validateOnBlur: false,
			scrollInput: false, yearStart: 1850, yearEnd: new Date().getFullYear() + 5
		});
		$( "#flags" ).msDropDown();

		$('#biography').wysiwyg( {
			controls: {
				html : { visible : true },
				insertImage : { visible : false },
				h1 : { visible : false },
				h2 : { visible : false },
				h3 : { visible : false },
				insertTable : { visible : false }
			}
		});

		new ngSuggest('f_name',
							{
								'iMinLen'	: 1,
								'stCols'	: 1,
								'stColsClass': ['cleft'],
								'lId'		: 'suggestLoader',
								'hlr'		: 'true',
								'stColsHLR'	: [ true ],
								'reqMethodName' : 'boxer_get_name',
							}
					);
	});
</script>
<form method="post" enctype="multipart/form-data" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=editboxer-save">
<input type="hidden" name="token" value="{{ token|e }}" />
<input type="hidden" name="id" value="{{ id|e }}" />
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:list.boxers.full_name']|raw }}<br /><small>{{ lang['boxers:list.boxers.full_name.tip']|raw }}</small></td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="full_name" value="{{ full_name|raw }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.weight']|raw }}</td>
<td width="50%" class="contentEntry2">{{ weight_list|raw }}</td>
</tr>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.birhday']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" id="birthday" name="birthday" class="boxers-date" autocomplete="off" value="{{ birthday|e }}"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.photo']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" name="photo" value="{{ photo|e }}" /><input type="button" value="{{ lang['boxers:button_upload']|raw }}" class="button" onclick="javascript:ShowOrHide('uploadphoto');" /></td>													</tr>
</tr>
<tr id="uploadphoto" style="display : none;">
<td width="50%" class="contentEntry1"><input type="hidden" name="MAX_FILE_SIZE" value="3000000" />{{ lang['boxers:add.boxer.photo.upload']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="file" name="photofile" accept="image/jpeg,image/png,image/gif,image/webp" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.flag']|raw }}</td>
<td width="50%" class="contentEntry2"><select style="width:410px;" name="flags" id="flags" onchange="showValue(this.value)">{{ flags|raw }}</select></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.hometown']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="hometown" value="{{ hometown|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.translit']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="translit_name" value="{{ translit_name|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.wins']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="wins" value="{{ wins|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.defeats']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="defeats" value="{{ defeats|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.draws']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="draws" value="{{ draws|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.knockouts']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="knockouts" value="{{ knockouts|e }}" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.debut']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" id="debut" name="debut" class="boxers-date" autocomplete="off" value="{{ debut|e }}"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.height']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="height" value="{{ height|e }}"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.reach']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="reach" value="{{ reach|e }}"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.stance']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="stance" value="{{ stance|e }}"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.boxrecid']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="boxrecid" value="{{ boxrecid|e }}"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.www']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="www" value="{{ www|e }}"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">{{ lang['boxers:add.boxer.nickname']|raw }}</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="nickname" value="{{ nickname|e }}"></td>
</tr>
</table><br />

<fieldset>
<legend><b>{{ lang['boxers:ratings_legend']|raw }}</b></legend>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
{{ ratings|raw }}
</table><br />
</fieldset>

<fieldset>
<legend><b>{{ lang['boxers:bio_legend']|raw }}</b></legend>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="100%" class="contentEntry1" align="center"><textarea name="biography" id="biography" cols="130" rows="20">{{ biography|e }}</textarea></td>
</tr>
</table>
</fieldset>

<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr><td width="100%" colspan="2">&nbsp;</td></tr>
<tr>
<td width="100%" colspan="2" class="contentEdit" align="center">
<input type="submit" value="{{ lang['boxers:button_edit']|raw }}" class="button" />
</td>
</tr>
</table>
</form>

<fieldset>
<legend><b>{{ lang['boxers:legend_fights']|raw }}</b></legend>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
	<tr bgcolor="#eeeeee">
			<TH>#</TH>
			<TH>Дата</TH>
			<TH>Противник</TH>
			<TH></TH>
			<TH></TH>
			<TH><BR></TH>
	</tr>
	{{ fights|raw }}
</table>
</fieldset>

<form method="post" action="admin.php?mod=extra-config&amp;plugin=boxers&amp;action=addfight-save">
<input type="hidden" name="token" value="{{ token|e }}" />
<input type="hidden" name="id" value="{{ id|e }}" />
<fieldset>
<legend><b>Добавить бой</b></legend>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">Соперник</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_name" id="f_name" value="" /></td>
<span id="suggestLoader" style="width: 20px; visibility: hidden;"><img src="{{ skins_url|e }}/images/loading.gif"/></span>
</tr>
<tr>
<td width="50%" class="contentEntry1">Дата</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_date" id="f_date" class="boxers-date" autocomplete="off" value="" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">Фото</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_photo" value="" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">Видео</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_video" value="" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">Подробнее</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:400px;" size="80" name="f_news" value="" /></td>
</tr>
</table>
</fieldset>
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr><td width="100%" colspan="2">&nbsp;</td></tr>
<tr>
<td width="100%" colspan="2" class="contentEdit" align="center">
<input type="submit" value="{{ lang['boxers:button_add']|raw }}" class="button" />
</td>
</tr>
</table>
</form>

<script language="javascript" type="text/javascript">
function clx(val) {
 document.getElementById('type_menu').style.display = (val == '3')?'block':'none';
 document.getElementById('type_nomenu').style.display = (val == '0'||val == '1'||val == '2')?'block':'none';
 document.getElementById('type_datarotate').style.display = (val == '4')?'block':'none';
}
</script>

<form method="post" action="admin.php?mod=extra-config&amp;plugin=blokmanager&amp;action=[add]add_submit[/add][edit]edit_submit[/edit]">
<input type="hidden" name="token" value="{token}">
<input type="hidden" name="id" value="[add]0[/add][edit]{id}[/edit]" />
<div class="card">
<div class="card-body">
<div class="mb-3 row">
<label class="col-md-6 col-form-label" for="block-name">{l_blokmanager:name}<br /><small>{l_blokmanager:name_d}</small></label>
<div class="col-md-6"><select id="block-name" class="form-control" name="name">{locationlist}</select></div>
</div>
<div class="mb-3 row">
<label class="col-md-6 col-form-label" for="block-description">{l_blokmanager:description}<br /><small>{l_blokmanager:description_d}</small></label>
<div class="col-md-6"><input id="block-description" type="text" class="form-control" name="description"[edit] value="{description}"[/edit] /></div>
</div>
<div class="form-group">
<label for="type"><strong>{l_blokmanager:type}</strong></label>
<select id="type" class="form-control" name="type" aria-describedby="block-type-help" onclick="clx(this.value);" onchange="clx(this.value);">{type_list}</select>
<div id="block-type-help" class="text-muted small mt-2">{l_blokmanager:type_d}</div>
</div>
<div class="mb-3 row">
<div class="col-md-6 col-form-label">{l_blokmanager:location}<br /><small>{l_blokmanager:location_d}</small></div>
<div class="col-md-6">
<input type="button" class="btn btn-sm btn-outline-danger mb-2" value='{l_blokmanager:location_dell}' onClick="RemoveBlok();return false;" />
<input type="button" class="btn btn-sm btn-outline-primary mb-2" value='{l_blokmanager:location_add}' onClick="AddBlok();return false;" />
<div class="table-responsive"><table id="blokup" class="table table-sm">[edit]{location_list}[/edit]</table></div>
</div>
</div>
<div class="row">
<div class="col-md-6 col-form-label">{l_blokmanager:state}<br /><small>{l_blokmanager:state_d}</small></div>
<div class="col-md-6">{state_list}</div>
</div>
</div>
</div>
<div class="card" id="type_datarotate">
<div class="card-body">
<div class="mb-3 row">
<label class="col-md-6 col-form-label" for="block-period">{l_blokmanager:period}<br /><small>{l_blokmanager:period_d}</small></label>
<div class="col-md-6"><input id="block-period" type="text" class="form-control" name="period"[edit] value="{period}"[/edit] /></div>
</div>
<div class="mb-3 row">
<label class="col-md-6 col-form-label" for="block-start-period">{l_blokmanager:start_viewperiod}<br /><small>{l_blokmanager:start_viewperiod_d}</small></label>
<div class="col-md-6"><input id="block-start-period" type="text" class="form-control block-datetime" name="start_viewperiod" autocomplete="off"[edit] value="{start_viewperiod}"[/edit] /></div>
</div>
<div class="mb-3">{l_blokmanager:changeinfo}<br /><small>{l_blokmanager:changeinfo_d}</small></div>
<textarea class="form-control editor2" id="editor2" name="blokchangecode" rows="20">[edit]{blokchangecode}[/edit]</textarea>
</div></div>
<div class="card" id="type_menu">
<div class="card-body">
<div class="row">
<label class="col-md-6 col-form-label" for="menulist">{l_blokmanager:menu}<br /><small>{l_blokmanager:choosemenu}</small></label>
<div class="col-md-6"><select id="menulist" class="form-control" name="menulist">{menu_list}</select></div>
</div>
</div></div>
<div class="card">
<div class="card-header"><strong>{l_blokmanager:sched_legend}</strong></div>
<div class="card-body">
<div class="mb-3 row">
<label class="col-md-6 col-form-label" for="block-start">{l_blokmanager:start_view}<br /><small>{l_blokmanager:start_view_d}</small></label>
<div class="col-md-6"><input id="block-start" type="text" class="form-control block-datetime" name="start_view" autocomplete="off"[edit] value="{start_view}"[/edit] /></div>
</div>
<div class="row">
<label class="col-md-6 col-form-label" for="block-end">{l_blokmanager:end_view}<br /><small>{l_blokmanager:end_view_d}</small></label>
<div class="col-md-6"><input id="block-end" type="text" class="form-control block-datetime" name="end_view" autocomplete="off"[edit] value="{end_view}"[/edit] /></div>
</div>
</div></div>
<div id="type_nomenu">
[editcontent]
<div class="card">
<div class="card-header"><strong>{l_blokmanager:blokcode_legend}</strong></div>
<div class="card-body">
<textarea class="form-control editor1" id="editor1" name="blokcode" rows="30">[edit]{blokcode}[/edit]</textarea>
</div></div>
[/editcontent]
</div>
[outerblok]
<div class="card">
<div class="card-header"><strong>{l_blokmanager:permission}</strong></div>
<div class="card-body"><div class="row">
<div class="col-md-6 col-form-label">{l_blokmanager:permission_d}</div>
<div class="col-md-6">{permlist}</div>
</div></div></div>
<div class="card">
<div class="card-header"><strong>{l_blokmanager:outer_blok_legend}</strong></div>
<div class="card-body"><div class="row">
<label class="col-md-6 col-form-label" for="block-outer">{l_blokmanager:outerblok_top}</label>
<div class="col-md-6"><textarea id="block-outer" class="form-control" name="outerblok" rows="18">{outerblok}</textarea></div>
</div></div></div>
[/outerblok]
<div class="mt-3"><button type="submit" class="btn btn-success">[add]{l_blokmanager:add_submit}[/add][edit]{l_blokmanager:edit_submit}[/edit]</button></div>
</form>
<script type="text/javascript">
$(function () {
	$('.block-datetime').datetimepicker({format: 'Y.m.d H:i', validateOnBlur: false});
});
clx('{type}');
document.getElementById('type').value = '{type}';
document.getElementById('menulist').value = '{menuid}';
</script>

<script language="javascript" type="text/javascript">
function AddBlok() {
	var tbl = document.getElementById('blokup');
	var lastRow = tbl.rows.length;
	var iteration = lastRow+1;
	var row = tbl.insertRow(lastRow);
	var cellRight = row.insertCell(0);
	cellRight.innerHTML = iteration+': ';
	cellRight = row.insertCell(1);
	cellRight.setAttribute('align', 'left');

	var el = '<select class="form-control form-control-sm d-inline-block w-auto mr-2" name="location[' + iteration + '][mode]" onchange="AddSubBlok(this, ' + iteration + ');"><option value=0>{l_blokmanager:around}</option><option value=1>{l_blokmanager:main}</option><option value=2>{l_blokmanager:not_main}</option><option value=3>{l_blokmanager:category}</option><option value=4>{l_blokmanager:static}</option></select>';
	cellRight.innerHTML += el;
	el = '<select class="form-control form-control-sm d-inline-block w-auto mr-2" name="location[' + iteration + '][view]"><option value=0>{l_blokmanager:view}</option><option value=1>{l_blokmanager:not_view}</option></select>';
	cellRight.innerHTML += el;
}
function AddSubBlok(el, iteration){
	var subel = null;
	var catsubel=null;
	var subsubel = null;
	var catsubsubel = null;
	switch (el.value){
		case '3':
			subel = createNamedElement('select', 'location[' + iteration + '][id]');
			{category_list}
			catsubel =createNamedElement('select', 'location[' + iteration + '][recursiv]');
			{recursiv}
			break;
		case '4':
			subel = createNamedElement('select', 'location[' + iteration + '][id]');
			{static_list}
			break;
	}
	while (el.nextElementSibling && (el.nextElementSibling.name == 'location[' + iteration + '][id]' ||
		el.nextElementSibling.name == 'location[' + iteration + '][recursiv]'))
		el.parentNode.removeChild(el.nextElementSibling);
	if (subel)
		el.parentNode.insertBefore(subel, el.nextSibling);
	if (catsubel)
		el.parentNode.insertBefore(catsubel, el.nextSibling);
}
function RemoveBlok() {
	var tbl = document.getElementById('blokup');
	var lastRow = tbl.rows.length;
	if (lastRow > 0){
		tbl.deleteRow(lastRow - 1);
	}
}
function createNamedElement(type, name) {
    var element = null;
    try {
        element = document.createElement('<'+type+' name="'+name+'">');
    } catch (e) {
    }
    if (!element || element.nodeName != type.toUpperCase()) {
        element = document.createElement(type);
        element.setAttribute("name", name);
    }
    element.className = 'form-control form-control-sm d-inline-block w-auto mr-2';
    return element;
}
</script>

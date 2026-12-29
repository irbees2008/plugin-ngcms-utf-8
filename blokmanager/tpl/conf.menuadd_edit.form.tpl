<form name="form1" method="post" action="admin.php?mod=extra-config&amp;plugin=blokmanager&amp;action=[add]menuadd_submit[/add][edit]menuedit_submit[/edit]">
  <input type="hidden" name="token" value="{token}">
  [edit]<input type="hidden" name="id" value="{id}">[/edit]
  <div class="card">
    <div class="card-body">
      [add]<div class="mb-3 row">
        <label class="col-md-6 col-form-label" for="menu-id">{l_blokmanager:id}<br><small>{l_blokmanager:id_d}</small></label>
        <div class="col-md-6"><input id="menu-id" type="text" class="form-control" size="5" name="id"></div>
      </div>[/add]
      <div class="mb-3 row">
        <label class="col-md-6 col-form-label" for="menu-name">{l_blokmanager:menuname}<br><small>{l_blokmanager:menuname_d}</small></label>
        <div class="col-md-6"><input id="menu-name" type="text" class="form-control" name="menuname"[edit] value="{menuname}"[/edit]></div>
      </div>
      <div class="mb-3 row">
        <label class="col-md-6 col-form-label" for="menu-categories">{l_blokmanager:menustatic_d}</label>
        <div class="col-md-6"><select id="menu-categories" class="form-control" size="10" name="menucatids[]" multiple>{catlist}</select></div>
      </div>
      <div class="form-group">
        <label for="menu-level"><strong>{l_blokmanager:menulevel}</strong></label>
        <input id="menu-level" type="text" class="form-control" name="menulevel" aria-describedby="menu-level-help"[edit] value="{menulevel}"[/edit]>
        <div id="menu-level-help" class="text-muted small mt-2">{l_blokmanager:menulevel_sd}</div>
      </div>
      <div class="mb-3 row">
        <label class="col-md-6 col-form-label" for="menu-levelmark">{l_blokmanager:levelmark}</label>
        <div class="col-md-6"><textarea id="menu-levelmark" class="form-control" name="levelmark" rows="2">[edit]{levelmark}[/edit]</textarea></div>
      </div>
      <hr class="my-4">
      <div class="form-group mb-0">
        <label for="menu-template"><strong>{l_blokmanager:menutemplate}</strong></label>
        <p id="menu-template-help" class="text-muted mb-2">{l_blokmanager:menutemplate_intro}</p>
        <textarea id="menu-template" class="form-control" name="menutemplate" rows="6" aria-describedby="menu-template-help">{menutemplate}</textarea>
        <div class="mt-3">{l_blokmanager:menutemplate_d}</div>
      </div>
    </div>
  </div>
  <div class="mt-3"><button type="submit" class="btn btn-success">[add]{l_blokmanager:add_submit}[/add][edit]{l_blokmanager:edit_submit}[/edit]</button></div>
</form>

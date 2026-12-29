<div class="card">
  <div class="card-header"><strong>{l_blokmanager:general_legend}</strong></div>
  <div class="card-body">{clear_button}</div>
</div>
[locationlist]
<form action="?mod=extra-config&amp;plugin=blokmanager&amp;action=save_bloklocation" method="post">
  <input type="hidden" name="token" value="{token}">
  <div class="card">
    <div class="card-header"><strong>{l_blokmanager:general_bloklocation}</strong></div>
    <div class="card-body">
      <div class="form-group mb-0">
        <label for="blocation"><strong>{l_blokmanager:general_bloklocation_label}</strong></label>
        <div id="blocation-help" class="text-muted mb-2">{l_blokmanager:general_bloklocation_desc}</div>
        <textarea id="blocation" name="blocation" rows="6" class="form-control" aria-describedby="blocation-help">{locationlist}</textarea>
      </div>
    </div>
  </div>
  <div class="mb-3"><button type="submit" class="btn btn-success">{l_blokmanager:button_setlocation}</button></div>
</form>
<form action="?mod=extra-config&amp;plugin=blokmanager&amp;action=save_deftemplates" method="post">
  <input type="hidden" name="token" value="{token}">
  <div class="card">
    <div class="card-header"><strong>{l_blokmanager:general_deftemplates}</strong></div>
    <div class="card-body">
      <div class="form-group mb-4">
        <label for="defblokouter"><strong>{l_blokmanager:general_defblokouter_label}</strong></label>
        <div id="defblokouter-help" class="text-muted mb-2">{l_blokmanager:general_defblokouter}</div>
        <textarea id="defblokouter" name="defblokouter" rows="6" class="form-control" aria-describedby="defblokouter-help">{defblokouter}</textarea>
      </div>
      <hr class="my-4">
      <div class="form-group mb-0">
        <label for="defmenurow"><strong>{l_blokmanager:menutemplate}</strong></label>
        <p id="defmenurow-help" class="text-muted mb-2">{l_blokmanager:menutemplate_intro}</p>
        <textarea id="defmenurow" name="defmenurow" rows="6" class="form-control" aria-describedby="defmenurow-help">{defmenurow}</textarea>
        <div class="mt-3">{l_blokmanager:menutemplate_d}</div>
      </div>
    </div>
  </div>
  <div class="mt-3"><button type="submit" class="btn btn-success">{l_blokmanager:button_setlocation}</button></div>
</form>
[/locationlist]

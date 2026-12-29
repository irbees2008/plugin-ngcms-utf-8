<div class="container-fluid">
  <div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0 text-dark">blokmanager</h1></div>
    <div class="col-sm-6">
      <ol class="breadcrumb float-sm-right">
        <li class="breadcrumb-item"><a href="admin.php"><i class="fa fa-home"></i></a></li>
        <li class="breadcrumb-item"><a href="admin.php?mod=extras">{{ lang['extras']|e }}</a></li>
        <li class="breadcrumb-item active">blokmanager — {{ action|e }}</li>
      </ol>
    </div>
  </div>
</div>
<div class="card plugin-settings-card">
  <h5 class="card-header d-flex justify-content-between align-items-center" data-plugin-settings-header>
    <span>blokmanager</span>{{ documentation_button|raw }}
  </h5>
  <div class="card-body plugin-settings-content">
    <ul class="nav nav-tabs nav-fill mb-3 d-md-flex d-block">
      <li class="nav-item"><a class="nav-link{% if active_tab == 'general' %} active{% endif %}" href="?mod=extra-config&amp;plugin=blokmanager">{{ lang['blokmanager:button_general']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'menulist' %} active{% endif %}" href="?mod=extra-config&amp;plugin=blokmanager&amp;action=menulist">{{ lang['blokmanager:button_menu_list']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'menuadd' %} active{% endif %}" href="?mod=extra-config&amp;plugin=blokmanager&amp;action=menuadd">{{ lang['blokmanager:button_menu_add']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'list' %} active{% endif %}" href="?mod=extra-config&amp;plugin=blokmanager&amp;action=list">{{ lang['blokmanager:button_list']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'add' %} active{% endif %}" href="?mod=extra-config&amp;plugin=blokmanager&amp;action=add">{{ lang['blokmanager:button_add']|e }}</a></li>
    </ul>
    {{ entries|raw }}
  </div>
</div>
{{ documentation_modal|raw }}

<div class="container-fluid">
  <div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0 text-dark">boxers</h1></div>
    <div class="col-sm-6">
      <ol class="breadcrumb float-sm-right">
        <li class="breadcrumb-item"><a href="admin.php"><i class="fa fa-home"></i></a></li>
        <li class="breadcrumb-item"><a href="admin.php?mod=extras">{{ lang['extras']|e }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">boxers — {{ action|e }}</li>
      </ol>
    </div>
  </div>
</div>
<div class="card plugin-settings-card">
  <h5 class="card-header d-flex justify-content-between align-items-center" data-plugin-settings-header>
    <span>boxers</span>{{ documentation_button|raw }}
  </h5>
  <div class="card-body plugin-settings-content">
    <ul class="nav nav-tabs nav-fill mb-3 d-md-flex d-block">
      <li class="nav-item"><a class="nav-link{% if active_tab == 'boxers' %} active{% endif %}" href="?mod=extra-config&amp;plugin=boxers&amp;action=boxers"{% if active_tab == 'boxers' %} aria-current="page"{% endif %}>{{ lang['boxers:button_list.boxers']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'weights' %} active{% endif %}" href="?mod=extra-config&amp;plugin=boxers&amp;action=weights"{% if active_tab == 'weights' %} aria-current="page"{% endif %}>{{ lang['boxers:button_list.weights']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'organization' %} active{% endif %}" href="?mod=extra-config&amp;plugin=boxers&amp;action=organization"{% if active_tab == 'organization' %} aria-current="page"{% endif %}>{{ lang['boxers:button_list.organization']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'ratings' %} active{% endif %}" href="?mod=extra-config&amp;plugin=boxers&amp;action=ratings"{% if active_tab == 'ratings' %} aria-current="page"{% endif %}>{{ lang['boxers:button_list.ratings']|e }}</a></li>
      <li class="nav-item"><a class="nav-link{% if active_tab == 'config' %} active{% endif %}" href="?mod=extra-config&amp;plugin=boxers&amp;action=config"{% if active_tab == 'config' %} aria-current="page"{% endif %}>{{ lang['boxers:button_list.config']|e }}</a></li>
    </ul>
    {{ entries|raw }}
  </div>
</div>
{{ documentation_modal|raw }}

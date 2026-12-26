@include('app.partials.confirm-modal', ['id' => 'cf-creation-delete', 'title' => __('creations.delete_title'), 'text' => __('creations.delete_text', ['name' => '__NAME__']), 'confirm' => __('creations.delete_confirm')])
@include('app.partials.confirm-modal', ['id' => 'cf-creation-replace', 'title' => __('creations.replace_title'), 'text' => __('creations.replace_text'), 'confirm' => __('creations.replace_confirm'), 'danger' => false, 'icon' => 'bi-arrow-repeat'])
@include('app.partials.preview-modal')
@include('app.partials.design-bank')

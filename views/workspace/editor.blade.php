@php
    $fields = $controller->modalFields();
    $modalTabs = collect();
    $defaultModalTab = '';
    $lecture = $preset === 'slms.lessons';
    if ($lecture) {
        $fields = array_values(array_filter($fields, fn ($field) => !in_array($field['name'], ['slug', 'details.list_image'], true)));
    }
    $headingFields = ['title', 'details.longtitle', 'details.image'];
    $inlineEditor = $inlineEditor ?? false;
@endphp
<form
    class="slms-workspace__form {{ $lecture ? 'slms-workspace__form--lecture' : '' }}"
    @if($lecture) aria-label="{{ $controller->modalTitle() }}" @endif
    data-evo-form
    x-ref="editor"
    wire:key="workspace-editor-{{ $selection }}-{{ $modalRecordId ?? 'new' }}-{{ $settingsSection }}-{{ $settingsLocale }}-{{ $editorMountRevision }}"
    x-data="{
        selectedModalTab: @js($defaultModalTab),
        fieldVisible(field, expected = true) { return field.split('.').reduce((data, key) => data?.[key], this.modalData) === expected; }
    }"
    x-on:input="syncFormValues($event)"
    x-on:change="syncFormValues($event)"
    x-on:submit.prevent="syncEditorValues().then(() => $wire.saveModal())"
>
    @if($selection !== 'settings' && !$inlineEditor && !$lecture)<h3>{{ $controller->modalTitle() }}</h3>@endif
    @if($errors->any())
        <div class="evo-ui-alert evo-ui-alert--danger" role="alert">
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="evo-ui-form-grid slms-workspace__fields">
        @if($lecture)
            <div class="slms-workspace__lecture-heading">
                <div class="slms-workspace__lecture-heading-fields">
                    @foreach($fields as $field)
                        @if(in_array($field['name'], ['title', 'details.longtitle'], true))
                            @include('evo::components.table.module.modal-field', ['field' => $field])
                        @endif
                    @endforeach
                </div>
                @foreach($fields as $field)
                    @if($field['name'] === 'details.image')
                        @include('evo::components.table.module.modal-field', ['field' => array_replace($field, ['view' => 'sLMS::workspace.lecture-image'])])
                    @endif
                @endforeach
            </div>
        @endif
        @foreach($fields as $field)
            @if(!$lecture || !in_array($field['name'], $headingFields, true))
                @if($lecture && $field['name'] === 'attachments')
                    @include('sLMS::workspace.course-materials')
                @endif
                @include('evo::components.table.module.modal-field', ['field' => $field])
            @endif
        @endforeach
    </div>
    <footer class="slms-workspace__save">
        <span aria-live="polite">
            <span x-show="dirty()">@lang('sLMS::workspace.unsaved')</span>
            @if($saved)<span x-show="!dirty()">@lang('sLMS::workspace.saved')</span>@endif
        </span>
        <div class="slms-workspace__actions">
            @if($inlineEditor)
                <x-evo::button :label="__('sLMS::workspace.close_lecture')" x-on:click="go('module', {{ $moduleId }})" />
                @if($modalRecordId)
                    <x-evo::button icon="edit" :label="__('sLMS::workspace.full_editor')" x-on:click="go('lesson', {{ $modalRecordId }})" />
                @endif
            @elseif($preset === 'slms.trainers')
                <x-evo::button :label="__('sLMS::workspace.back_to_module')" x-on:click="go('module', {{ $moduleId }})" />
                @if($selection === 'trainer')
                    <div x-data="{ confirming: false }">
                        <x-evo::button tone="danger" :label="__('sLMS::workspace.remove_trainer')" x-on:click="confirming = true" x-show="!confirming" />
                        <div x-show="confirming" x-cloak class="slms-workspace__actions">
                            <span>@lang('sLMS::workspace.confirm_remove_trainer')</span>
                            <x-evo::button tone="danger" :label="__('sLMS::workspace.remove_trainer')" x-on:click="go('remove-trainer', {{ $modalRecordId }})" />
                            <x-evo::button :label="__('evo::global.action_cancel')" x-on:click="confirming = false" />
                        </div>
                    </div>
                @endif
            @endif
            @if($selection === 'lesson' && $nextLectureId)
                <x-evo::button icon="chevron-right" :label="__('sLMS::workspace.next_lecture')" x-on:click="go('lesson', {{ $nextLectureId }})" />
            @endif
            <button type="submit" class="evo-ui-btn evo-ui-btn--primary evo-ui-btn--filled" wire:loading.attr="disabled">
                <x-evo::icon name="check" /> {{ __('sLMS::workspace.save_' . ($lecture ? 'lecture' : ($preset === 'slms.trainers' ? 'trainer' : (in_array($selection, ['question', 'new-question'], true) ? 'question' : ($selection === 'settings' ? 'settings' : 'module'))))) }}
            </button>
        </div>
    </footer>
</form>

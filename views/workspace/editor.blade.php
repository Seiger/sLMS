@php
    $fields = $controller->modalFields();
    $modalTabs = collect();
    $defaultModalTab = '';
    $lecture = $preset === 'slms.lessons';
    $advanced = ['slug', 'details.image', 'details.list_image'];
@endphp
<form
    class="slms-workspace__form {{ $lecture ? 'slms-workspace__form--lecture' : '' }}"
    data-evo-form
    x-ref="editor"
    wire:key="workspace-editor-{{ $selection }}-{{ $modalRecordId ?? 'new' }}-{{ $settingsSection }}-{{ $settingsLocale }}"
    x-data="{
        selectedModalTab: @js($defaultModalTab),
        fieldVisible(field, expected = true) { return field.split('.').reduce((data, key) => data?.[key], this.modalData) === expected; }
    }"
    x-on:input="syncEditorValues()"
    x-on:change="syncEditorValues()"
    x-on:submit.prevent="syncEditorValues().then(() => $wire.saveModal())"
>
    @if($selection !== 'settings')<h3>{{ $controller->modalTitle() }}</h3>@endif
    @if($errors->any())
        <div class="evo-ui-alert evo-ui-alert--danger" role="alert">
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="evo-ui-form-grid slms-workspace__fields">
        @foreach($fields as $field)
            @if(!$lecture || !in_array($field['name'], $advanced, true))
                @include('evo::components.table.module.modal-field', ['field' => $field])
            @endif
        @endforeach
    </div>
    @if($lecture)
        <details class="slms-workspace__advanced" @if(collect($advanced)->contains(fn ($name) => $errors->has('modalData.' . $name))) open @endif>
            <summary>@lang('sLMS::workspace.additional_settings')</summary>
            <div class="slms-workspace__fields">
                @foreach($fields as $field)
                    @if(in_array($field['name'], $advanced, true))
                        @include('evo::components.table.module.modal-field', ['field' => $field])
                    @endif
                @endforeach
            </div>
        </details>
    @endif
    <footer class="slms-workspace__save">
        <span aria-live="polite">
            <span x-show="dirty()">@lang('sLMS::workspace.unsaved')</span>
            @if($saved)<span x-show="!dirty()">@lang('sLMS::workspace.saved')</span>@endif
        </span>
        <div class="slms-workspace__actions">
            @if($selection === 'lesson' && $nextLectureId)
                <x-evo::button icon="chevron-right" :label="__('sLMS::workspace.next_lecture')" x-on:click="go('lesson', {{ $nextLectureId }})" />
            @endif
            <button type="submit" class="evo-ui-btn evo-ui-btn--primary evo-ui-btn--filled" wire:loading.attr="disabled">
                <x-evo::icon name="check" /> {{ __('sLMS::workspace.save_' . ($lecture ? 'lecture' : (in_array($selection, ['question', 'new-question'], true) ? 'question' : ($selection === 'settings' ? 'settings' : 'module')))) }}
            </button>
        </div>
    </footer>
</form>

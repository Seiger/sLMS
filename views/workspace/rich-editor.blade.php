@php
    $editorOptions = $controller->modalEditorOptions($field);
    $activeEditor = $controller->modalEditorValue($field, $fieldId);
    $mountId = $fieldId;
@endphp
<div class="slms-workspace__editor-picker" x-data="{ switching: false }">
    <select class="evo-ui-editor-field__select" aria-label="@lang('sLMS::workspace.editor')"
            x-bind:disabled="switching || @js(count($editorOptions) < 2)"
            x-on:change="switching = true; switchWorkspaceEditor(@js($fieldId), $event.target.value).finally(() => switching = false)"
            wire:key="lecture-editor-picker-{{ $mountId }}" @disabled(count($editorOptions) < 2)>
        @foreach($editorOptions as $editorOption)
            <option value="{{ $editorOption['value'] }}" @selected($activeEditor === $editorOption['value'])>{{ $editorOption['label'] }}</option>
        @endforeach
    </select>
</div>
<div class="slms-workspace__editor-mount" wire:key="lecture-editor-mount-{{ $mountId }}">
    <div class="evo-ui-editor-field" wire:ignore x-data="{
        init() { this.$nextTick(() => EvoUI.initRichEditorField(this.$el)); },
        destroy() {
            const field = this.$el.querySelector('[data-evo-rich-editor]');
            if (!field) return;
            window.tinymce?.get?.(field.id)?.remove();
            window.dTuiEditor?.remove?.(field);
        }
    }">
        <textarea id="{{ $mountId }}" class="evo-ui-textarea evo-ui-textarea--editor" rows="{{ (int) ($field['rows'] ?? 12) }}"
                  data-evo-rich-editor data-evo-rich-editor-model="{{ $model }}">{{ $value }}</textarea>
        {!! $controller->modalEditorHtml($field, $mountId) !!}
    </div>
</div>

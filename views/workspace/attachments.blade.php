<div class="slms-workspace__attachments" wire:key="attachments-{{ $controller->modalRecordId ?? 'new' }}-{{ count((array) $value) }}">
    @forelse((array) $value as $index => $attachment)
        @php($inputId = $fieldId . '-' . $index)
        <div class="slms-workspace__attachment" wire:key="attachment-{{ $controller->modalRecordId ?? 'new' }}-{{ $index }}">
            <div>
                <label for="{{ $inputId }}-title">@lang('sLMS::workspace.attachment_title')</label>
                <input id="{{ $inputId }}-title" class="evo-ui-input" type="text" wire:model.live.debounce.250ms="{{ $model }}.{{ $index }}.title">
                @error($model . '.' . $index . '.title')<span class="evo-ui-field__error">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="{{ $inputId }}-path">@lang('sLMS::workspace.attachment_path')</label>
                <div class="evo-ui-image-field evo-ui-image-field--no-preview"><div class="evo-ui-image-field__control">
                    <input id="{{ $inputId }}-path" class="evo-ui-input" type="text" wire:model.live.debounce.250ms="{{ $model }}.{{ $index }}.path">
                    <button type="button" class="evo-ui-btn evo-ui-btn--icon" aria-label="@lang('sLMS::workspace.choose_file')" x-on:click.prevent="EvoUI.browseMediaField(@js($inputId . '-path'), 'files')"><x-evo::icon name="folder-open" /></button>
                </div></div>
                @error($model . '.' . $index . '.path')<span class="evo-ui-field__error">{{ $message }}</span>@enderror
            </div>
            <div class="slms-workspace__actions">
                <x-evo::button icon="chevron-up" :label="__('sLMS::workspace.move_up')" icon-only :disabled="$loop->first" wire:click="moveModalItem('{{ $field['name'] }}', {{ $index }}, 'up')" />
                <x-evo::button icon="chevron-down" :label="__('sLMS::workspace.move_down')" icon-only :disabled="$loop->last" wire:click="moveModalItem('{{ $field['name'] }}', {{ $index }}, 'down')" />
                <x-evo::button icon="trash" :label="__('sLMS::workspace.remove_attachment')" icon-only wire:click="removeModalItem('{{ $field['name'] }}', {{ $index }})" />
            </div>
        </div>
    @empty
        <p class="slms-workspace__muted">@lang('sLMS::workspace.no_attachments')</p>
    @endforelse
    <x-evo::button icon="plus" :label="__('sLMS::workspace.add_attachment')" wire:click="addModalItem('{{ $field['name'] }}')" />
</div>

<div
    x-ref="outlineMenu"
    x-show="outlineMenu"
    x-cloak
    class="slms-workspace__context-menu"
    role="menu"
    aria-label="@lang('sLMS::workspace.outline_actions')"
    x-on:keydown="outlineMenuKeydown($event)"
>
    <div class="slms-workspace__context-title" x-text="outlineMenu?.title" role="presentation"></div>
    <button type="button" role="menuitem" tabindex="-1" x-on:click="outlineAction('edit')">
        <x-evo::icon :name="$canWrite ? 'edit' : 'eye'" />
        @if($canWrite)
            <span x-text="outlineMenu?.kind === 'module' ? @js(__('sLMS::workspace.module_details')) : @js(__('evo::global.action_edit'))"></span>
        @else
            @lang('sLMS::workspace.outline_open')
        @endif
    </button>
    @if($canWrite)
        <button type="button" role="menuitem" tabindex="-1" x-show="outlineMenu?.kind === 'module'" x-on:click="outlineAction('new-lesson')">
            <x-evo::icon name="plus" /> @lang('sLMS::workspace.add_lecture')
        </button>
        <button type="button" role="menuitem" tabindex="-1" x-show="outlineMenu?.kind === 'module' && outlineMenu?.assessmentEnabled" x-on:click="outlineAction('assessment')">
            <x-evo::icon name="clipboard-check" /> @lang('sLMS::workspace.module_test')
        </button>
        <div role="separator" x-show="outlineMenu?.kind !== 'test'"></div>
        <button type="button" role="menuitem" tabindex="-1" x-show="outlineMenu?.kind !== 'test'" :disabled="outlineMenu?.first" x-on:click="outlineAction('up')">
            <x-evo::icon name="chevron-up" /> @lang('sLMS::workspace.move_up')
        </button>
        <button type="button" role="menuitem" tabindex="-1" x-show="outlineMenu?.kind !== 'test'" :disabled="outlineMenu?.last" x-on:click="outlineAction('down')">
            <x-evo::icon name="chevron-down" /> @lang('sLMS::workspace.move_down')
        </button>
    @endif
</div>

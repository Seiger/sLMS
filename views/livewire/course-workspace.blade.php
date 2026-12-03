<div
    class="slms-workspace"
    data-evo-form-dirty="false"
    data-slms-unsaved-message="@lang('sLMS::workspace.unsaved')"
    x-data="{
        navigationOpen: false,
        outlineMenu: null,
        outlineMenuTrigger: null,
        workspaceElement: null,
        openOutlineMenu(event) {
            const node = event.currentTarget.closest('[data-slms-outline-node]');
            if (!node) return;
            this.outlineMenuTrigger = event.target.closest('button') || node.querySelector('.slms-workspace__link');
            this.outlineMenu = {
                kind: node.dataset.slmsOutlineKind,
                id: Number(node.dataset.slmsOutlineId),
                title: node.querySelector('.slms-workspace__node-title').textContent,
                first: node.dataset.slmsOutlineFirst === 'true',
                last: node.dataset.slmsOutlineLast === 'true',
                assessmentEnabled: node.dataset.slmsOutlineAssessmentEnabled === 'true'
            };
            const pointer = event.type === 'contextmenu' && (event.clientX || event.clientY);
            const anchor = node.getBoundingClientRect();
            const x = pointer ? event.clientX : anchor.left;
            const y = pointer ? event.clientY : anchor.bottom;
            this.$nextTick(() => {
                if (!this.outlineMenu) return;
                const menu = this.$refs.outlineMenu;
                menu.style.left = Math.max(8, Math.min(x, window.innerWidth - menu.offsetWidth - 8)) + 'px';
                menu.style.top = Math.max(8, Math.min(y, window.innerHeight - menu.offsetHeight - 8)) + 'px';
                menu.querySelector('[role=menuitem]:not(:disabled)')?.focus({ preventScroll: true });
            });
        },
        closeOutlineMenu(restoreFocus = false) {
            if (!this.outlineMenu) return;
            this.outlineMenu = null;
            if (restoreFocus && this.outlineMenuTrigger?.isConnected) this.outlineMenuTrigger.focus({ preventScroll: true });
            this.outlineMenuTrigger = null;
        },
        outlineMenuKeydown(event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                this.closeOutlineMenu(true);
                return;
            }
            if (event.key === 'Tab') {
                this.closeOutlineMenu(true);
                return;
            }
            if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const items = [...this.$refs.outlineMenu.querySelectorAll('[role=menuitem]:not(:disabled)')].filter(item => item.getClientRects().length);
            const current = items.indexOf(document.activeElement);
            const index = event.key === 'Home' ? 0 : event.key === 'End' ? items.length - 1
                : (current + (event.key === 'ArrowUp' ? -1 : 1) + items.length) % items.length;
            items[index]?.focus();
        },
        async outlineAction(action) {
            const item = this.outlineMenu;
            if (!item) return;
            this.closeOutlineMenu(true);
            if (action === 'up' || action === 'down') {
                await $wire.moveOutline(item.kind, item.id, action);
            } else {
                const selection = action === 'edit' ? (item.kind === 'module' ? 'module-details' : item.kind === 'test' ? 'assessment' : 'lesson') : action;
                await this.go(selection, item.id);
            }
        },
        modalData: $wire.entangle('modalData'),
        cleanData: $wire.entangle('cleanData'),
        init() {
            const workspace = this.$el.closest('.slms-workspace');
            this.workspaceElement = workspace;
            const refresh = () => {
                if (workspace.slmsEditorRefresh) return;
                workspace.slmsEditorRefresh = window.requestAnimationFrame(() => {
                    workspace.slmsEditorRefresh = null;
                    this.bindEditorEvents();
                });
            };
            workspace.slmsEditorObserver = new MutationObserver(refresh);
            workspace.slmsEditorObserver.observe(workspace, { childList: true, subtree: true });
            refresh();
        },
        destroy() {
            const workspace = this.workspaceElement || this.$el.closest('.slms-workspace');
            workspace.slmsEditorObserver?.disconnect();
            if (workspace.slmsEditorRefresh) window.cancelAnimationFrame(workspace.slmsEditorRefresh);
            workspace.slmsBoundEditors?.forEach(({ editor, events, handler }) => editor.off(events, handler));
            this.syncManagerDirty(false, true);
            if (window.checkDirt === workspace.slmsCheckDirt) delete window.checkDirt;
        },
        bindEditorEvents() {
            const workspace = this.workspaceElement || this.$el.closest('.slms-workspace');
            workspace.slmsBoundEditors ||= new Map();
            const fieldIds = new Set([...workspace.querySelectorAll('[data-evo-rich-editor][id]')].map(field => field.id));
            workspace.slmsBoundEditors.forEach(({ editor, events, handler }, id) => {
                if (!fieldIds.has(id)) { editor.off(events, handler); workspace.slmsBoundEditors.delete(id); }
            });
            workspace.querySelectorAll('[data-evo-rich-editor][id]').forEach(field => {
                const tiny = window.tinymce?.get?.(field.id);
                const editor = tiny || window.dTuiEditorInstances?.[field.dataset?.dtuiEditorId];
                if (!editor || workspace.slmsBoundEditors.get(field.id)?.editor === editor) return;
                const previous = workspace.slmsBoundEditors.get(field.id);
                previous?.editor.off(previous.events, previous.handler);
                const events = tiny ? 'input change Undo Redo SetContent init' : 'change';
                const handler = () => {
                    if (editor.initialized === false) return;
                    this.$nextTick(async () => {
                        await this.syncEditorValues();
                        this.syncManagerDirty(this.dirty());
                    });
                };
                workspace.slmsBoundEditors.set(field.id, { editor, events, handler });
                editor.on(events, handler);
            });
            this.editorValues();
            this.syncManagerDirty(this.dirty());
        },
        editorValues() {
            const form = (this.workspaceElement || this.$el.closest('.slms-workspace')).querySelector('form[data-evo-form]');
            if (!form) return [];
            return [...form.querySelectorAll('[data-evo-rich-editor][data-evo-rich-editor-model]')].flatMap(field => {
                const model = field.getAttribute('data-evo-rich-editor-model') || '';
                if (!model.startsWith('modalData.')) return [];
                const path = model.slice(10).split('.');
                const current = path.reduce((data, key) => data?.[key], this.modalData);
                const tiny = field.id ? window.tinymce?.get?.(field.id) : null;
                const candidate = tiny || window.dTuiEditorInstances?.[field.dataset?.dtuiEditorId];
                const editor = candidate?.initialized === false ? null : candidate;
                const html = editor ? (tiny ? (editor.getContent() || '') : window.dTuiEditor.getValue(field)) : null;
                if (!field.slmsEditorSource || field.slmsEditorSource.editor !== editor) {
                    field.slmsEditorSource = { editor, value: current ?? field.defaultValue ?? '',
                        html: editor && (typeof editor.isDirty !== 'function' || !editor.isDirty()) ? html : null };
                }
                let value = field.value || '';
                if (editor && html !== null) {
                    // TinyMCE.save() resets isDirty before the server has saved anything.
                    // Only the original serialization maps back to the untouched raw payload.
                    value = html === field.slmsEditorSource.html ? field.slmsEditorSource.value : html;
                } else if (value === field.defaultValue) {
                    // Preserve the original payload, including textarea line endings.
                    value = field.slmsEditorSource.value;
                }
                if (/^(?:\s|\u0026nbsp;|<p>|<\/p>|<br\s*\/?>)*$/i.test(value)) value = '';
                return [{ model, path, current, value }];
            });
        },
        dirty() {
            return JSON.stringify(this.modalData) !== JSON.stringify(this.cleanData)
                || this.editorValues().some(({ path, value }) => value !== path.reduce((data, key) => data?.[key], this.cleanData));
        },
        syncManagerDirty(isDirty, notifySaved = false) {
            const workspace = this.workspaceElement || this.$el.closest('.slms-workspace');
            const otherDirty = [...document.querySelectorAll('[data-evo-form-dirty=true]:not([data-evo-form-saved=true])')]
                .some(surface => !workspace.contains(surface));
            const next = isDirty || otherDirty;
            const previous = window.documentDirty === true;
            window.documentDirty = next;
            if (typeof window.checkDirt !== 'function') {
                workspace.slmsCheckDirt = event => {
                    if (!window.documentDirty) return;
                    let message = workspace.getAttribute('data-slms-unsaved-message');
                    try { message = window.parent?.evo?.lang?.warning_not_saved || message; } catch (_) {}
                    if (event) event.returnValue = message;
                    return message;
                };
                window.checkDirt = workspace.slmsCheckDirt;
            }
            // Address this iframe's tab, including manager versions without saved-event support.
            try {
                const page = window.frameElement?.closest('.evo-tab-page');
                if (page?.id.startsWith('evo-tab-page-')) {
                    const tab = page.ownerDocument.getElementById(page.id.replace('evo-tab-page-', 'evo-tab-'));
                    tab?.classList.toggle('changed', next);
                }
            } catch (_) {}
            if (!next && (previous || notifySaved)) {
                document.dispatchEvent(new CustomEvent('evo:saved', { detail: { source: 'slms-workspace' } }));
            }
        },
        afterWorkspaceSaved() {
            this.$nextTick(() => {
                // Livewire has now applied the saved payload; retain any newer edits.
                if (this.dirty()) return;
                const workspace = this.workspaceElement || this.$el.closest('.slms-workspace');
                workspace.setAttribute('data-evo-form-dirty', 'false');
                workspace.setAttribute('data-evo-form-saved', 'true');
                workspace.querySelectorAll('form[data-evo-form][data-evo-form-dirty]').forEach(form => {
                    form.setAttribute('data-evo-form-dirty', 'false');
                });
                this.syncManagerDirty(false, true);
            });
        },
        async syncFormValues(event) {
            const field = event.target;
            const binding = field.getAttributeNames?.().find(name => name === 'wire:model' || name.startsWith('wire:model.'));
            const model = binding ? field.getAttribute(binding) : '';
            if (model.startsWith('modalData.') && field.type !== 'file' && !(field.type === 'radio' && !field.checked)) {
                const value = field.type === 'checkbox' ? field.checked
                    : field.multiple ? [...field.selectedOptions].map(option => option.value) : field.value;
                await $wire.set(model, value, false);
            }
            await this.syncEditorValues();
            this.syncManagerDirty(this.dirty());
        },
        async syncEditorValues() {
            for (const { model, current, value } of this.editorValues()) {
                if (current !== value) await $wire.set(model, value, false);
            }
        },
        async switchWorkspaceEditor(fieldId, editor) {
            await this.syncEditorValues();
            await $wire.selectModalEditor(fieldId, editor);
        },
        async go(selection, id = 0) {
            this.closeOutlineMenu();
            await this.syncEditorValues();
            await $wire.requestOpen(selection, id);
            if (!$wire.pendingNavigation) this.navigationOpen = false;
        },
        async goSettings(section, locale = '') {
            await this.syncEditorValues();
            await $wire.requestSettings(section, locale);
            if (!$wire.pendingNavigation) this.navigationOpen = false;
        }
    }"
    x-bind:data-evo-form-dirty="dirty() ? 'true' : 'false'"
    x-bind:data-evo-form-saved="dirty() ? 'false' : 'true'"
    x-effect="syncManagerDirty(dirty())"
    x-on:slms-workspace-saved="afterWorkspaceSaved()"
    x-on:beforeunload.window="if (dirty()) { $event.preventDefault(); $event.returnValue = ''; }"
    x-on:pointerdown.window="if (outlineMenu && !$refs.outlineMenu.contains($event.target)) closeOutlineMenu()"
    x-on:resize.window="closeOutlineMenu(true)"
    x-on:scroll.window.capture="if (outlineMenu && !$refs.outlineMenu.contains($event.target)) closeOutlineMenu(true)"
>
    @include('sLMS::workspace.styles')
    <header class="slms-workspace__header">
        <div class="slms-workspace__heading">
            <x-evo::button icon="chevron-left" :label="__('sLMS::global.curriculum.back_to_courses')" icon-only x-on:click="go('back')" />
            <h2>{{ $course->title }}</h2>
        </div>
        <span class="slms-workspace__summary">@choice('sLMS::workspace.lecture_count', $modules->sum(fn ($item) => $item->lessons->count())) · @choice('sLMS::workspace.test_count', $modules->where('assessment_enabled', true)->count()) · {{ __('sLMS::global.courses.' . ($course->published ? 'published' : 'draft')) }}</span>
    </header>
    <nav class="evo-ui-form-tabs slms-workspace__tabs" aria-label="{{ $course->title }}">
        <button type="button" @class(['evo-ui-form-tab', 'is-active' => $selection !== 'settings']) @if($selection !== 'settings') aria-current="page" @endif x-on:click="go(@js($moduleId ? 'module' : 'empty'), {{ $moduleId ?? 0 }})">
            <x-evo::icon name="list-details" /> @lang('sLMS::workspace.program')
        </button>
        <button type="button" @class(['evo-ui-form-tab', 'is-active' => $selection === 'settings']) @if($selection === 'settings') aria-current="page" @endif x-on:click="go('settings')">
            <x-evo::icon name="settings" /> @lang('sLMS::workspace.settings')
        </button>
    </nav>
    <button type="button" class="evo-ui-btn slms-workspace__navigation-toggle" x-on:click="navigationOpen = !navigationOpen" x-bind:aria-expanded="navigationOpen"><x-evo::icon name="list" /> @lang('sLMS::workspace.navigation')</button>



    <div @class(['slms-workspace__layout', 'slms-workspace__layout--settings' => $selection === 'settings'])>
        @if($selection === 'settings')
            <aside class="slms-workspace__outline" x-bind:class="{ 'is-open': navigationOpen }" aria-label="@lang('sLMS::workspace.settings')">
                @foreach(['general' => 'settings', 'materials' => 'paperclip', 'page' => 'file-text', 'certificate' => 'award', 'notifications' => 'bell', 'seo' => 'search', 'publication' => 'eye'] as $section => $icon)
                    <button type="button" @class(['slms-workspace__link', 'is-active' => $settingsSection === $section]) @if($settingsSection === $section) aria-current="page" @endif x-on:click="goSettings(@js($section))"><x-evo::icon :name="$icon" /> {{ __('sLMS::workspace.section_' . $section) }}</button>
                @endforeach
            </aside>
        @else
            <aside class="slms-workspace__outline" x-bind:class="{ 'is-open': navigationOpen }" aria-label="@lang('sLMS::workspace.structure')">
                <div class="slms-workspace__outline-header">
                    <h3>@lang('sLMS::workspace.structure')</h3>
                    @if($canWrite)
                        <x-evo::button icon="plus" :label="__('sLMS::global.curriculum.create_module')" icon-only x-on:click="go('new-module')" />
                    @endif
                </div>
                <div
                    @if($canWrite)
                        data-evo-dnd
                        data-evo-dnd-group-method="sortOutline"
                        data-evo-dnd-item-method="sortOutline"
                    @endif
                >
                    @foreach($modules as $outlineModule)
                        <section
                            class="slms-workspace__module"
                            wire:key="outline-module-{{ $outlineModule->id }}"
                            x-data="{ expanded: @js($moduleId === $outlineModule->id) }"
                            x-effect="if ($wire.moduleId === {{ $outlineModule->id }}) expanded = true"
                            @if($canWrite)
                                data-evo-dnd-group
                                data-evo-dnd-uid="module:{{ $outlineModule->id }}"
                            @endif
                        >
                            <div @class(['slms-workspace__node', 'is-active' => in_array($selection, ['module', 'module-details'], true) && $moduleId === $outlineModule->id])
                                data-slms-outline-node data-slms-outline-kind="module" data-slms-outline-id="{{ $outlineModule->id }}"
                                data-slms-outline-first="{{ $loop->first ? 'true' : 'false' }}" data-slms-outline-last="{{ $loop->last ? 'true' : 'false' }}"
                                data-slms-outline-assessment-enabled="{{ $outlineModule->assessment_enabled ? 'true' : 'false' }}"
                                x-on:contextmenu.prevent.stop="openOutlineMenu($event)"
                                x-on:keydown.shift.f10.prevent.stop="openOutlineMenu($event)"
                                x-on:keydown.context-menu.prevent.stop="openOutlineMenu($event)"
                            >
                                <button type="button" class="slms-workspace__fold" x-on:click="expanded = !expanded" x-bind:aria-expanded="expanded" aria-label="{{ $outlineModule->title }}">
                                    <x-evo::icon name="chevron-down" x-show="expanded" />
                                    <x-evo::icon name="chevron-right" x-show="!expanded" x-cloak />
                                </button>
                                <button type="button" class="slms-workspace__node-icon" aria-haspopup="menu" :aria-expanded="outlineMenu?.kind === 'module' && outlineMenu?.id === {{ $outlineModule->id }}"
                                    aria-label="{{ __('sLMS::workspace.outline_actions') }}: {{ $outlineModule->title }}"
                                    @if($canWrite) draggable="true" data-evo-dnd-handle title="@lang('evo::global.drag_to_reorder')" @endif
                                    x-on:click.stop="openOutlineMenu($event)" x-on:dragstart="closeOutlineMenu()"
                                >
                                    <x-evo::icon name="folder" />
                                </button>
                                <button type="button" class="slms-workspace__link" title="{{ $outlineModule->title }}" @if(in_array($selection, ['module', 'module-details'], true) && $moduleId === $outlineModule->id) aria-current="page" @endif x-on:click="go('module', {{ $outlineModule->id }})">
                                    <span class="slms-workspace__node-text">
                                        <span class="slms-workspace__node-title">{{ $outlineModule->title }}</span>
                                        <small class="slms-workspace__node-count" title="@choice('sLMS::workspace.lecture_count', $outlineModule->lessons->count())" aria-label="@choice('sLMS::workspace.lecture_count', $outlineModule->lessons->count())">{{ $outlineModule->lessons->count() }}</small>
                                    </span>
                                </button>
                            </div>
                            <div x-show="expanded" class="slms-workspace__children">
                                <div data-evo-dnd-list data-evo-dnd-group-uid="module:{{ $outlineModule->id }}">
                                    @foreach($outlineModule->lessons as $lesson)
                                        <div
                                            @class(['slms-workspace__node', 'is-active' => in_array($selection, ['lesson', 'lesson-inline'], true) && $modalRecordId === $lesson->id])
                                            wire:key="outline-lesson-{{ $lesson->id }}"
                                            data-slms-outline-node data-slms-outline-kind="lesson" data-slms-outline-id="{{ $lesson->id }}"
                                            data-slms-outline-first="{{ $loop->first ? 'true' : 'false' }}" data-slms-outline-last="{{ $loop->last ? 'true' : 'false' }}"
                                            x-on:contextmenu.prevent.stop="openOutlineMenu($event)"
                                            x-on:keydown.shift.f10.prevent.stop="openOutlineMenu($event)"
                                            x-on:keydown.context-menu.prevent.stop="openOutlineMenu($event)"
                                            @if($canWrite)
                                                data-evo-dnd-item
                                                data-evo-dnd-uid="lesson:{{ $lesson->id }}"
                                            @endif
                                        >
                                            <button type="button" class="slms-workspace__node-icon" aria-haspopup="menu" :aria-expanded="outlineMenu?.kind === 'lesson' && outlineMenu?.id === {{ $lesson->id }}"
                                                aria-label="{{ __('sLMS::workspace.outline_actions') }}: {{ $lesson->title }}"
                                                @if($canWrite) draggable="true" data-evo-dnd-handle title="@lang('evo::global.drag_to_reorder')" @endif
                                                x-on:click.stop="openOutlineMenu($event)" x-on:dragstart="closeOutlineMenu()"
                                            >
                                                <x-evo::icon name="file-text" />
                                            </button>
                                            <button type="button" class="slms-workspace__link" title="{{ $lesson->title }}" @if(in_array($selection, ['lesson', 'lesson-inline'], true) && $modalRecordId === $lesson->id) aria-current="page" @endif x-on:click="go('lesson', {{ $lesson->id }})">
                                                <span class="slms-workspace__node-text">
                                                    <span class="slms-workspace__node-title">{{ $lesson->title }}@if(!$lesson->published)<small class="slms-workspace__node-draft">@lang('sLMS::global.courses.draft')</small>@endif</span>
                                                    @if($lesson->duration_seconds)<small class="slms-workspace__node-meta">{{ \Seiger\sLMS\Support\LessonMedia::duration($lesson->duration_seconds) }}</small>@endif
                                                </span>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                                @if($outlineModule->assessment_enabled)
                                <div @class(['slms-workspace__node', 'is-active' => in_array($selection, ['assessment', 'assessment-list', 'question', 'new-question'], true) && $moduleId === $outlineModule->id])
                                    data-slms-outline-node data-slms-outline-kind="test" data-slms-outline-id="{{ $outlineModule->id }}"
                                    x-on:contextmenu.prevent.stop="openOutlineMenu($event)"
                                    x-on:keydown.shift.f10.prevent.stop="openOutlineMenu($event)"
                                    x-on:keydown.context-menu.prevent.stop="openOutlineMenu($event)"
                                >
                                    <button type="button" class="slms-workspace__node-icon" aria-haspopup="menu" :aria-expanded="outlineMenu?.kind === 'test' && outlineMenu?.id === {{ $outlineModule->id }}"
                                        aria-label="{{ __('sLMS::workspace.outline_actions') }}: {{ __('sLMS::workspace.module_test') }}"
                                        x-on:click.stop="openOutlineMenu($event)"
                                    ><x-evo::icon name="clipboard-check" /></button>
                                    <button type="button" class="slms-workspace__link" @if(in_array($selection, ['assessment', 'assessment-list', 'question', 'new-question'], true) && $moduleId === $outlineModule->id) aria-current="page" @endif x-on:click="go('assessment', {{ $outlineModule->id }})">
                                        <span class="slms-workspace__node-text"><span class="slms-workspace__node-title">@lang('sLMS::global.assessment.title')</span><small class="slms-workspace__node-count" title="@choice('sLMS::workspace.question_count', $outlineModule->assessment?->questions_count ?? 0)" aria-label="@choice('sLMS::workspace.question_count', $outlineModule->assessment?->questions_count ?? 0)">{{ $outlineModule->assessment?->questions_count ?? 0 }}</small></span>
                                    </button>
                                </div>
                                @endif
                            </div>
                        </section>
                    @endforeach
                </div>
            </aside>
        @endif

        <section class="slms-workspace__editor" aria-label="@lang('sLMS::workspace.editor')">
            @if($pendingNavigation)
                <div class="evo-ui-alert evo-ui-alert--warning slms-workspace__notice" role="alert">
                    <strong>@lang('evo::global.unsaved_changes_title')</strong>
                    <div class="slms-workspace__actions">
                        <x-evo::button tone="primary" variant="filled" :label="__('evo::global.action_save')" x-on:click="syncEditorValues().then(() => $wire.resolveNavigation('save'))" wire:loading.attr="disabled" />
                        <x-evo::button :label="__('evo::global.action_discard')" wire:click="resolveNavigation('discard')" />
                        <x-evo::button :label="__('evo::global.action_cancel')" wire:click="resolveNavigation('stay')" />
                    </div>
                </div>
            @endif
            @if($selection === 'empty')
                <div class="slms-workspace__empty">
                    <p>@lang('sLMS::workspace.empty')</p>
                    @if($canWrite)
                        <x-evo::button icon="plus" :label="__('sLMS::global.curriculum.create_module')" x-on:click="go('new-module')" />
                    @endif
                </div>
            @elseif(!$assessmentReady && in_array($selection, ['assessment', 'assessment-list', 'question', 'new-question'], true))
                <p class="evo-ui-empty">@lang('sLMS::global.assessment.schema_missing')</p>
            @elseif(in_array($selection, ['assessment', 'assessment-list'], true))
                <div class="slms-workspace__editor-header">
                    <div>
                        <small>{{ $module->title }}</small>
                        <h3>@lang('sLMS::global.assessment.title')</h3>
                    </div>
                    @if($canWrite)
                        <x-evo::button icon="plus" :label="__('sLMS::global.assessment.create_question')" x-on:click="go('new-question', {{ $moduleId }})" />
                    @endif
                </div>
                <div class="evo-ui-table-wrap">
                    <table class="evo-ui-table">
                        <thead><tr><th>@lang('sLMS::global.assessment.prompt')</th><th>@lang('sLMS::global.assessment.options')</th>@if($canWrite)<th>@lang('evo::global.column_actions')</th>@endif</tr></thead>
                        <tbody>
                            @forelse($questions as $question)
                                <tr wire:key="workspace-question-{{ $question['id'] }}">
                                    <td>{{ $question['prompt'] }}</td>
                                    <td>{{ $question['options_count'] }}</td>
                                    @if($canWrite)
                                        <td><x-evo::button icon="edit" :label="__('sLMS::global.assessment.edit_question')" icon-only x-on:click="go('question', {{ $question['id'] }})" /></td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ $canWrite ? 3 : 2 }}" class="evo-ui-table-empty">@lang('evo::global.table_empty')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($questionCount > $perPage)
                    <div class="slms-workspace__actions">
                        <x-evo::button icon="chevron-left" :label="__('evo::global.previous')" wire:click="previousPage" :disabled="$page === 1" />
                        <span>{{ $page }} / {{ (int) ceil($questionCount / $perPage) }}</span>
                        <x-evo::button icon="chevron-right" :label="__('evo::global.next')" wire:click="nextPage" :disabled="$page * $perPage >= $questionCount" />
                    </div>
                @endif
            @elseif($modalOpen && !$moduleOverview)
                @if($selection === 'settings')
                    <div class="slms-workspace__editor-header">
                        <h3>{{ __('sLMS::workspace.section_' . $settingsSection) }}</h3>
                        @if(in_array($settingsSection, ['page', 'notifications', 'seo'], true))
                            <nav class="evo-ui-form-tabs" aria-label="@lang('sLMS::workspace.content_language')">
                                @foreach(['uk' => 'UA', 'en' => 'EN'] as $locale => $label)
                                    <button type="button" @class(['evo-ui-form-tab', 'is-active' => $settingsLocale === $locale]) x-on:click="goSettings(@js($settingsSection), @js($locale))">{{ $label }}</button>
                                @endforeach
                            </nav>
                        @endif
                    </div>
                @elseif(in_array($selection, ['question', 'new-question'], true))
                    <div class="slms-workspace__question-navigation">
                        @if($selection === 'question')
                            <x-evo::button icon="chevron-left" :label="__('sLMS::workspace.previous_question')" icon-only :disabled="$questionIndex === false || $questionIndex === 0" x-on:click="go('question', {{ $questionNavigation->get(max(0, (int) $questionIndex - 1))?->id ?? 0 }})" />
                            <select class="evo-ui-input" aria-label="@lang('sLMS::workspace.questions')" x-on:change="go('question', Number($event.target.value))">
                                @foreach($questionNavigation as $question)
                                    <option value="{{ $question->id }}" @selected($modalRecordId === (int) $question->id)>{{ $loop->iteration }}. {{ \Illuminate\Support\Str::limit($question->prompt, 110) }}</option>
                                @endforeach
                            </select>
                            <x-evo::button icon="chevron-right" :label="__('sLMS::workspace.next_question')" icon-only :disabled="$questionIndex === false || $questionIndex >= $questionNavigation->count() - 1" x-on:click="go('question', {{ $questionNavigation->get((int) $questionIndex + 1)?->id ?? 0 }})" />
                        @endif
                        <x-evo::button icon="list" :label="__('sLMS::workspace.all_questions')" x-on:click="go('assessment-list', {{ $moduleId }})" />
                        <x-evo::button icon="plus" :label="__('sLMS::global.assessment.create_question')" x-on:click="go('new-question', {{ $moduleId }})" />
                    </div>
                @endif
                @include('sLMS::workspace.editor')
            @elseif($record && !$moduleOverview)
                <h3>{{ $record->title }}</h3>
                <p class="slms-workspace__readonly">{{ $record->content ?? $record->description }}</p>
                @if($selection === 'lesson')
                    <p>@lang('sLMS::workspace.duration'): {{ \Seiger\sLMS\Support\LessonMedia::duration($record->duration_seconds) ?: '—' }}</p>
                    @if($record->video_url && \Seiger\sLMS\Support\LessonMedia::safePath($record->video_url))
                        <p><a class="evo-ui-table-link" href="{{ $record->video_url }}" target="_blank" rel="noopener noreferrer">@lang('sLMS::workspace.video_url')</a></p>
                    @endif
                    @foreach($record->materials() as $attachment)
                        @if(\Seiger\sLMS\Support\LessonMedia::safePath($attachment['path'] ?? ''))
                            <p><a class="evo-ui-table-link" href="{{ \Seiger\sLMS\Support\LessonMedia::publicUrl($attachment['path']) }}" target="_blank" rel="noopener noreferrer">{{ $attachment['title'] }}</a></p>
                        @endif
                    @endforeach
                @endif
            @endif

            @if($moduleOverview && $module)
                @include('sLMS::workspace.course-materials')
                @include('sLMS::workspace.module-overview')
            @endif
        </section>
    </div>
    @include('sLMS::workspace.outline-menu')
</div>

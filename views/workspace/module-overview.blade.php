<div class="slms-workspace__module-overview">
    <div class="slms-workspace__editor-header">
        <div class="slms-workspace__module-heading">
            <h3>{{ $module->title }}</h3>
            <small class="slms-workspace__muted">@choice('sLMS::workspace.lecture_count', $module->lessons->count()) · {{ \Seiger\sLMS\Support\LessonMedia::summaryDuration((int) $module->lessons->sum('duration_seconds')) }}</small>
        </div>
        @if($canWrite)
            <div class="slms-workspace__actions">
                <div class="slms-workspace__add" x-data="{ addOpen: false }" x-on:click.outside="addOpen = false" x-on:keydown.escape.stop="addOpen = false; $refs.addTrigger.focus()">
                    <button type="button" class="evo-ui-btn evo-ui-btn--primary" x-ref="addTrigger" x-bind:aria-expanded="addOpen.toString()" x-on:click="addOpen = !addOpen" aria-controls="slms-add-{{ $courseId }}-{{ $moduleId }}">
                        <x-evo::icon name="plus" class="evo-ui-btn__icon" /> @lang('sLMS::workspace.add') <x-evo::icon name="chevron-down" class="evo-ui-btn__icon" />
                    </button>
                    <div class="slms-workspace__add-menu" id="slms-add-{{ $courseId }}-{{ $moduleId }}" x-show="addOpen" x-cloak role="group" aria-label="@lang('sLMS::workspace.add')">
                        <button type="button" @disabled(!$trainersReady) x-on:click="addOpen = false; go('new-trainer', {{ $moduleId }})"><x-evo::icon name="user-plus" /> @lang('sLMS::workspace.add_trainer')</button>
                        <button type="button" x-on:click="addOpen = false; go('new-lesson', {{ $moduleId }})"><x-evo::icon name="file-plus" /> @lang('sLMS::workspace.add_lecture')</button>
                        <button type="button" @disabled($module->assessment_enabled || !$assessmentReady) x-on:click="addOpen = false; go('enable-test', {{ $moduleId }})"><x-evo::icon name="clipboard-check" /> @lang('sLMS::workspace.add_test') @if($module->assessment_enabled)<small>@lang('sLMS::workspace.already_added')</small>@endif</button>
                    </div>
                </div>
                <x-evo::button icon="settings" :label="__('sLMS::workspace.module_details')" icon-only x-on:click="go('module-details', {{ $moduleId }})" />
            </div>
        @endif
    </div>
    @if(!$trainersReady && $canWrite)
        <p class="slms-workspace__muted">@lang('sLMS::workspace.trainers_schema_missing')</p>
    @elseif($trainersReady && $module->trainers->isNotEmpty())
        <div class="slms-workspace__trainers" aria-label="@lang('sLMS::workspace.trainers')">
            @foreach($module->trainers as $trainer)
                @php($trainerImage = \Seiger\sLMS\Support\LessonMedia::publicUrl($trainer->image))
                <div class="slms-workspace__trainer" wire:key="module-trainer-{{ $trainer->id }}">
                    @if($trainerImage)
                        <img class="slms-workspace__trainer-avatar" src="{{ $trainerImage }}" alt="" loading="lazy" />
                    @else
                        <span class="slms-workspace__trainer-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($trainer->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        @if($canWrite)
                            <button type="button" class="evo-ui-table-link" x-on:click="go('trainer', {{ $trainer->id }})">{{ $trainer->name }}</button>
                        @else
                            <span>{{ $trainer->name }}</span>
                        @endif
                        @if($trainer->role)<small class="slms-workspace__muted">{{ $trainer->role }}</small>@endif
                        @if(!$canWrite && $trainer->description)<details><summary>@lang('sLMS::workspace.trainer_description')</summary><p class="slms-workspace__readonly">{{ $trainer->description }}</p></details>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    <div class="slms-workspace__lesson-list">
        @foreach($module->lessons as $lesson)
            @php($inlineActive = $selection === 'lesson-inline' && $modalRecordId === (int) $lesson->id && $modalOpen)
            <section class="slms-workspace__lesson-row" wire:key="module-lecture-{{ $lesson->id }}">
                <div class="slms-workspace__lesson-summary">
                    <span class="slms-workspace__lesson-index" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div class="slms-workspace__lesson-main">
                        <button type="button" class="slms-workspace__lesson-title" @if($canWrite) aria-expanded="{{ $inlineActive ? 'true' : 'false' }}" aria-controls="inline-lecture-{{ $lesson->id }}" @endif x-on:click="go(@js($canWrite ? ($inlineActive ? 'module' : 'lesson-inline') : 'lesson'), {{ $inlineActive ? $moduleId : $lesson->id }})">{{ $lesson->title }}</button>
                        @if($lesson->video_url || count($lesson->attachments ?? []))
                            <div class="slms-workspace__lesson-meta">
                                @if($videoUrl = \Seiger\sLMS\Support\LessonMedia::publicUrl($lesson->video_url))
                                    <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer"><x-evo::icon name="video" /> @lang('sLMS::workspace.video')</a>
                                @endif
                                @if(count($lesson->attachments ?? []))
                                    <details><summary><x-evo::icon name="paperclip" /> @lang('sLMS::workspace.attachments') ({{ count($lesson->attachments) }})</summary>
                                        <div class="slms-workspace__lesson-files">
                                            @foreach($lesson->attachments as $attachment)
                                                @if($attachmentUrl = \Seiger\sLMS\Support\LessonMedia::publicUrl($attachment['path'] ?? ''))
                                                    <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener noreferrer">{{ $attachment['title'] ?? '' }}</a>
                                                @endif
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                            </div>
                        @endif
                    </div>
                    <span class="slms-workspace__lesson-duration">{{ \Seiger\sLMS\Support\LessonMedia::duration($lesson->duration_seconds) ?: '—' }}</span>
                    <span class="slms-workspace__lesson-status" role="img" aria-label="{{ __('sLMS::global.courses.' . ($lesson->published ? 'published' : 'draft')) }}" title="{{ __('sLMS::global.courses.' . ($lesson->published ? 'published' : 'draft')) }}"><x-evo::icon :name="$lesson->published ? 'check' : 'circle-dashed'" /></span>
                    <button type="button" class="slms-workspace__lesson-edit" aria-label="{{ __($canWrite ? 'evo::global.action_edit' : 'sLMS::workspace.outline_open') }}: {{ $lesson->title }}" title="{{ __($canWrite ? 'evo::global.action_edit' : 'sLMS::workspace.outline_open') }}" @if($canWrite) aria-expanded="{{ $inlineActive ? 'true' : 'false' }}" aria-controls="inline-lecture-{{ $lesson->id }}" @endif x-on:click="go(@js($canWrite ? ($inlineActive ? 'module' : 'lesson-inline') : 'lesson'), {{ $inlineActive ? $moduleId : $lesson->id }})"><x-evo::icon :name="$canWrite ? ($inlineActive ? 'chevron-up' : 'edit') : 'eye'" /></button>
                </div>
                <div id="inline-lecture-{{ $lesson->id }}">
                    @if($inlineActive)
                        <div class="slms-workspace__inline-editor">@include('sLMS::workspace.editor', ['inlineEditor' => true])</div>
                    @endif
                </div>
            </section>
        @endforeach
        @if($selection === 'new-lesson' && $modalOpen)
            <section class="slms-workspace__lesson-row slms-workspace__inline-editor">
                <h3>@lang('sLMS::workspace.create_lecture')</h3>
                @include('sLMS::workspace.editor', ['inlineEditor' => true])
            </section>
        @elseif($module->lessons->isEmpty())
            <p class="evo-ui-empty">@lang('sLMS::workspace.no_lectures')</p>
        @endif
    </div>
    @if($module->assessment_enabled)
        <div class="slms-workspace__module-test">
            <div class="slms-workspace__module-test-title"><x-evo::icon name="clipboard-check" /><div><h3>@lang('sLMS::workspace.module_test')</h3><small class="slms-workspace__muted">@choice('sLMS::workspace.question_count', $module->assessment?->questions_count ?? 0)</small></div></div>
            <div class="slms-workspace__actions">
                <x-evo::button :icon="$canWrite ? 'edit' : 'eye'" :label="__($canWrite ? 'evo::global.action_edit' : 'sLMS::workspace.outline_open')" x-on:click="go('assessment', {{ $moduleId }})" />
                @if($canWrite)<x-evo::button :label="__('sLMS::workspace.disable_test')" x-on:click="go('disable-test', {{ $moduleId }})" />@endif
            </div>
        </div>
    @endif
</div>

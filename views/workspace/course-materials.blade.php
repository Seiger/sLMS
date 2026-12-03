@php($courseMaterials = $course->materials())
@if($courseMaterials)
    <details class="slms-workspace__course-materials">
        <summary>@lang('sLMS::workspace.section_materials') ({{ count($courseMaterials) }})</summary>
        <p class="slms-workspace__muted">@lang('sLMS::workspace.course_materials_help')</p>
        <div class="slms-workspace__lesson-files">
            @foreach($courseMaterials as $attachment)
                <a class="evo-ui-table-link" href="{{ \Seiger\sLMS\Support\LessonMedia::publicUrl($attachment['path']) }}" target="_blank" rel="noopener noreferrer">{{ $attachment['title'] }}</a>
            @endforeach
        </div>
        @if($canWrite ?? false)
            <button type="button" class="evo-ui-table-link" x-on:click="goSettings('materials')">@lang('evo::global.action_edit')</button>
        @endif
    </details>
@endif

<x-evo::module-tab-shell :tabs="$tabs" model="activeTab" label="sLMS" :panel-class="$course ? 'slms-course-panel' : ''" x-on:slms-workspace-saved.window="afterSaved()">
    @if($activeTab === 'configuration')
        <livewire:slms.configuration-form key="slms-configuration" />
    @elseif(!$schemaReady)
        <p class="evo-ui-empty">@lang('sLMS::global.courses.schema_missing')</p>
    @elseif($activeTab === 'overview')
        @include('sLMS::overview', ['overview' => $overview])
    @elseif($course)
        <livewire:slms.course-workspace
            :context="['course_id' => $course->id, 'section' => $courseSection]"
            :key="'slms-course-workspace-' . $course->id"
        />
    @else
        <livewire:slms.catalogue-table preset="slms.courses" key="slms-courses" />
    @endif
</x-evo::module-tab-shell>

{{--
    A helpful "nothing here yet" message inside a table.
    @include('partials.empty-row', ['cols' => 8, 'icon' => 'bi-people', 'title' => 'No students yet',
        'text' => 'What this page is for and what to do first.', 'action' => ['New admission', route('admissions.create')]])
    When the page is filtered or searched, it says nothing matched and offers to clear the filters instead.
--}}
@php($filtered = collect(request()->query())->except(['page', 'sort', 'dir'])->filter(fn ($v) => filled($v))->isNotEmpty())
<tr class="empty-row"><td colspan="{{ $cols }}" class="text-center py-5">
    @include('partials.empty-body')
</td></tr>

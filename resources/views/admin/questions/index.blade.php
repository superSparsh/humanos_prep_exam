@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Questions')

@section('actions')
    <a href="{{ route('admin.questions.import') }}" class="btn-primary">Upload Excel</a>
    <a href="{{ route('admin.questions.create') }}" class="btn-secondary">Add question</a>
@endsection

@section('content')
<div class="panel mb-4 p-4 text-sm text-ink-soft">
    Upload questions here: <a class="font-semibold text-accent underline" href="{{ route('admin.questions.import') }}">Upload Excel</a>
    (create/update by <code>question_id</code>) · or add one by one with <strong>Add question</strong>.
</div>
<form class="filter-bar">
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search ID, stem, topic, region">
    <input class="input" name="topic_id" value="{{ request('topic_id') }}" placeholder="Topic ID">
    <input class="input" name="region_id" value="{{ request('region_id') }}" placeholder="Region ID">
    <button class="btn-secondary">Filter</button>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
        <tr>
            <th>ID</th>
            <th>Stem</th>
            <th>Topic</th>
            <th>Region</th>
            <th>Status</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @foreach($questions as $question)
            <tr>
                <td class="font-semibold whitespace-nowrap">{{ $question->question_id }} <span class="text-xs text-ink-soft">v{{ $question->version }}</span></td>
                <td class="max-w-md">{{ \Illuminate\Support\Str::limit($question->stem, 110) }}</td>
                <td>{{ $question->topic_id ?: '—' }}</td>
                <td>{{ $question->region_display ?: $question->region_id ?: '—' }}</td>
                <td><span class="badge badge-muted">{{ \Illuminate\Support\Str::headline($question->review_status ?: 'Pending') }}</span></td>
                <td>
                    <div class="row-actions">
                        <a class="btn-ghost btn-sm" href="{{ route('admin.questions.preview', $question) }}">Preview</a>
                        <a class="btn-ghost btn-sm" href="{{ route('admin.questions.edit', $question) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.questions.destroy', $question) }}" onsubmit="return confirm('Delete question?')">
                            @csrf @method('DELETE')
                            <button class="btn-danger-soft btn-sm">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $questions->links() }}</div>
@endsection

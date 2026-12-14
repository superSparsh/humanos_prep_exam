@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Quizzes')

@section('actions')
    <a href="{{ route('admin.quizzes.create') }}" class="btn-primary">Create quiz</a>
@endsection

@section('content')
<form class="filter-bar">
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search quizzes">
    <button class="btn-secondary">Search</button>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
        <tr>
            <th>Title</th>
            {{-- Client: hide quiz duration (kept for later) --}}
            {{-- <th>Time</th> --}}
            <th>Pass</th>
            <th>Questions</th>
            <th>Attempts</th>
            <th>Status</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @foreach($quizzes as $quiz)
            <tr>
                <td>
                    <div class="font-semibold">{{ $quiz->title }}</div>
                    <div class="text-xs text-ink-soft">by {{ $quiz->creator?->name }}</div>
                </td>
                {{-- Client: hide quiz duration (kept for later) --}}
                {{-- <td>{{ $quiz->duration_minutes }} min</td> --}}
                <td>{{ $quiz->pass_mark }}%</td>
                <td>{{ $quiz->questions_count }}</td>
                <td>{{ $quiz->attempts_count }}</td>
                <td>
                    <span class="badge {{ $quiz->is_published ? 'badge-ok' : 'badge-muted' }}">
                        {{ $quiz->is_published ? 'Published' : 'Draft' }}
                    </span>
                </td>
                <td>
                    <div class="row-actions">
                        <a class="btn-ghost btn-sm" href="{{ route('admin.quizzes.preview', $quiz) }}">Preview</a>
                        <a class="btn-ghost btn-sm" href="{{ route('admin.quizzes.invites', $quiz) }}">Links</a>
                        <a class="btn-ghost btn-sm" href="{{ route('admin.quizzes.results', $quiz) }}">Results</a>
                        <a class="btn-ghost btn-sm" href="{{ route('admin.quizzes.edit', $quiz) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.quizzes.destroy', $quiz) }}" onsubmit="return confirm('Delete quiz?')">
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
<div class="mt-4">{{ $quizzes->links() }}</div>
@endsection

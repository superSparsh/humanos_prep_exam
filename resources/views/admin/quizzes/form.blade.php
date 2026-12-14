@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', $quiz->exists ? 'Edit quiz' : 'Create quiz')

@section('content')
<form method="POST" action="{{ $quiz->exists ? route('admin.quizzes.update', $quiz) : route('admin.quizzes.store') }}" class="space-y-6">
    @csrf
    @if($quiz->exists) @method('PUT') @endif

    <div class="panel grid gap-4 p-6 md:grid-cols-2">
        <div class="md:col-span-2">
            <label class="label">Title</label>
            <input class="input" name="title" value="{{ old('title', $quiz->title) }}" required>
        </div>
        <div class="md:col-span-2">
            <label class="label">Description</label>
            <textarea class="textarea" name="description" rows="3">{{ old('description', $quiz->description) }}</textarea>
        </div>
        {{-- Client: hide quiz duration (kept for later) --}}
        {{--
        <div>
            <label class="label">Duration (minutes)</label>
            <input class="input" type="number" min="1" name="duration_minutes" value="{{ old('duration_minutes', $quiz->duration_minutes) }}" required>
        </div>
        --}}
        <input type="hidden" name="duration_minutes" value="{{ old('duration_minutes', $quiz->duration_minutes ?: 30) }}">
        <div>
            <label class="label">Pass mark (%)</label>
            <input class="input" type="number" min="0" max="100" name="pass_mark" value="{{ old('pass_mark', $quiz->pass_mark) }}" required>
        </div>
        <div>
            <label class="label">Max attempts (students)</label>
            <input class="input" type="number" min="1" name="max_attempts" value="{{ old('max_attempts', $quiz->max_attempts) }}" placeholder="Blank = unlimited">
            <p class="mt-1.5 text-xs text-ink-soft">Applies to students only. Admins and professors can always preview without this limit.</p>
        </div>
        <div>
            <label class="label">Starts at</label>
            <input class="input" type="datetime-local" name="starts_at" value="{{ old('starts_at', optional($quiz->starts_at)->format('Y-m-d\TH:i')) }}">
        </div>
        <div>
            <label class="label">Ends at</label>
            <input class="input" type="datetime-local" name="ends_at" value="{{ old('ends_at', optional($quiz->ends_at)->format('Y-m-d\TH:i')) }}">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_retakes" value="1" @checked(old('allow_retakes', $quiz->allow_retakes))> Allow retakes</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $quiz->shuffle_questions))> Shuffle questions</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $quiz->is_published))> Published</label>
    </div>

    <div class="panel p-6">
        <h2 class="section-title">Questions</h2>
        <p class="mt-1 text-sm text-ink-soft">Select the questions included in this quiz.</p>
        <div class="mt-4 max-h-[420px] space-y-2 overflow-y-auto rounded-xl border border-line p-3">
            @foreach($questions as $question)
                <label class="flex items-start gap-3 rounded-xl px-3 py-2 hover:bg-paper">
                    <input type="checkbox" name="question_ids[]" value="{{ $question->id }}" @checked(in_array($question->id, old('question_ids', $selectedQuestionIds)))>
                    <span>
                        <span class="font-semibold">{{ $question->question_id }}</span>
                        <span class="block text-sm text-ink-soft">{{ \Illuminate\Support\Str::limit($question->stem, 120) }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        <button class="btn-primary">Save quiz</button>
        <a href="{{ route('admin.quizzes.index') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection

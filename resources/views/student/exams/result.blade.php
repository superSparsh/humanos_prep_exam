@extends('layouts.app')

@section('eyebrow', 'Result')
@section('title', $attempt->quiz?->title)

@section('actions')
    <a href="{{ route('student.exams.index') }}" class="btn-secondary">Back to exams</a>
@endsection

@section('content')
<div class="panel mb-6 p-6">
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div>
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Score</div>
            <div class="font-display text-2xl font-semibold tracking-tight tabular-nums">{{ $attempt->score_percent }}%</div>
        </div>
        <div>
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Correct</div>
            <div class="font-display text-2xl font-semibold tracking-tight tabular-nums">{{ $attempt->score_correct }}/{{ $attempt->score_total }}</div>
        </div>
        <div>
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Result</div>
            <div class="mt-2">
                <span class="badge {{ $attempt->passed ? 'badge-ok' : 'badge-bad' }}">{{ $attempt->passed ? 'Passed' : 'Not passed' }}</span>
            </div>
        </div>
        <div>
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Status</div>
            <div class="mt-2 font-semibold capitalize">{{ $attempt->status }}</div>
        </div>
    </div>
</div>

<div class="space-y-4">
    @foreach($attempt->answers as $answer)
        @php($q = $answer->question)
        <div class="panel p-5">
            <div class="flex items-center justify-between gap-3">
                <div class="badge {{ $answer->is_correct ? 'badge-ok' : 'badge-bad' }}">
                    {{ $answer->is_correct ? 'Correct' : 'Incorrect' }}
                </div>
                <div class="text-xs text-ink-soft">{{ $q?->question_id }}</div>
            </div>
            <h3 class="mt-3 text-[0.9375rem] font-semibold leading-relaxed tracking-tight">{{ $q?->stem }}</h3>
            <div class="mt-3 grid gap-2 text-sm md:grid-cols-2">
                <div>Your answer: <strong>{{ $answer->selected_option ?: '—' }}</strong> {{ $q?->optionsMap()[$answer->selected_option] ?? '' }}</div>
                <div>Correct answer: <strong>{{ $q?->correct_option }}</strong> {{ $q?->optionsMap()[$q->correct_option] ?? '' }}</div>
            </div>
            @if($q?->rationaleFor($answer->selected_option ?: $q->correct_option))
                <p class="mt-3 rounded-xl bg-paper p-3 text-sm">{{ $q->rationaleFor($answer->selected_option ?: $q->correct_option) }}</p>
            @endif
            @if($q?->key_point)
                <p class="mt-2 text-sm"><span class="font-semibold">Key point:</span> {{ $q->key_point }}</p>
            @endif
        </div>
    @endforeach
</div>
@endsection

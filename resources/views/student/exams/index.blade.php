@extends('layouts.app')

@section('eyebrow', 'Practice')
@section('title', 'Practice sets')

@section('content')
@if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        {{ $errors->first() }}
    </div>
@endif

<div class="mb-4 panel p-5">
    <h2 class="section-title">How do you want to practise?</h2>
    <p class="mt-1 text-sm text-ink-soft">Choose CBME topics or region-based sets. Feedback appears as soon as you answer.</p>
    <div class="mt-4 flex flex-wrap gap-3">
        <a href="{{ route('student.practice.hub') }}" class="btn-primary inline-flex">Open practice modes</a>
        <a href="{{ route('student.practice.cbme') }}" class="btn-secondary inline-flex">CBME learning</a>
        <a href="{{ route('student.practice.regions') }}" class="btn-secondary inline-flex">Region-based learning</a>
    </div>
</div>

<div class="grid gap-4 md:grid-cols-2">
    @forelse($quizzes as $quiz)
        <div class="panel p-6">
            {{-- Client: remove exam feel — was "Timed test" --}}
            {{-- <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">Timed test</div> --}}
            <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">Practice set</div>
            <h2 class="mt-2 section-title">{{ $quiz->title }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ $quiz->description ?: 'Practise with 3D anatomy. Instant feedback after each answer.' }}</p>
            <div class="mt-4 flex flex-wrap gap-2 text-sm">
                <span class="badge badge-muted">{{ $quiz->questions_count }} questions</span>
                {{-- Client: hide duration / pass mark (kept for later) --}}
                {{-- <span class="badge badge-muted">{{ $quiz->duration_minutes }} min</span> --}}
                {{-- <span class="badge badge-muted">Pass {{ $quiz->pass_mark }}%</span> --}}
                @if($quiz->max_attempts)
                    <span class="badge badge-muted">Max {{ $quiz->max_attempts }} attempts</span>
                @endif
            </div>
            {{-- <a href="{{ route('student.exams.prepare', $quiz) }}" class="btn-primary mt-5 inline-flex">Start exam</a> --}}
            <a href="{{ route('student.exams.prepare', $quiz) }}" class="btn-primary mt-5 inline-flex">Start practice</a>
        </div>
    @empty
        <div class="panel col-span-full p-8 text-ink-soft">No published practice sets available right now.</div>
    @endforelse
</div>
@endsection

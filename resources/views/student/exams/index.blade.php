@extends('layouts.app')

@section('eyebrow', 'Exams')
@section('title', 'Available exams')

@section('content')
<div class="grid gap-4 md:grid-cols-2">
    @forelse($quizzes as $quiz)
        <div class="panel p-6">
            <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">Timed test</div>
            <h2 class="mt-2 section-title">{{ $quiz->title }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ $quiz->description ?: 'Complete within the time limit. Marks and analysis appear after submit.' }}</p>
            <div class="mt-4 flex flex-wrap gap-2 text-sm">
                <span class="badge badge-muted">{{ $quiz->questions_count }} questions</span>
                <span class="badge badge-muted">{{ $quiz->duration_minutes }} min</span>
                <span class="badge badge-muted">Pass {{ $quiz->pass_mark }}%</span>
            </div>
            <form method="POST" action="{{ route('student.exams.start', $quiz) }}" class="mt-5">
                @csrf
                <button class="btn-primary">Start exam</button>
            </form>
        </div>
    @empty
        <div class="panel col-span-full p-8 text-ink-soft">No published exams available right now.</div>
    @endforelse
</div>
@endsection

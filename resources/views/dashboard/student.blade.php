@extends('layouts.app')

@section('eyebrow', 'Student')
@section('title', 'Your lab')

@section('actions')
    <a href="{{ route('student.practice.hub') }}" class="btn-primary">Start practice</a>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
    <div class="panel p-6">
        <h2 class="section-title">Practice modes</h2>
        <p class="mt-1 text-sm text-ink-soft">Pick CBME topics or a body region. Instant feedback after each answer.</p>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            <a href="{{ route('student.practice.cbme') }}" class="rounded-xl border border-line bg-paper/50 p-4 transition hover:border-accent hover:bg-accent-soft/40">
                <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">CBME</div>
                <div class="mt-2 font-semibold">CBME learning</div>
                <div class="mt-1 text-sm text-ink-soft">Practise by competency topic.</div>
            </a>
            <a href="{{ route('student.practice.regions') }}" class="rounded-xl border border-line bg-paper/50 p-4 transition hover:border-accent hover:bg-accent-soft/40">
                <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">Region</div>
                <div class="mt-2 font-semibold">Region-based learning</div>
                <div class="mt-1 text-sm text-ink-soft">Practise by anatomy region.</div>
            </a>
        </div>

        <h2 class="section-title mt-8">Practice sets</h2>
        {{-- Client: was "Timed tests with marks…" --}}
        {{-- <p class="mt-1 text-sm text-ink-soft">Timed tests with marks and analysis after submit.</p> --}}
        <p class="mt-1 text-sm text-ink-soft">Curated question sets with 3D review.</p>
        <div class="mt-5 space-y-3">
            @forelse($quizzes as $quiz)
                <div class="flex flex-col gap-3 rounded-xl border border-line bg-paper/50 p-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <div class="font-semibold">{{ $quiz->title }}</div>
                        {{-- <div class="mt-1 text-sm text-ink-soft">{{ $quiz->questions_count }} questions · {{ $quiz->duration_minutes }} min · pass {{ $quiz->pass_mark }}%</div> --}}
                        <div class="mt-1 text-sm text-ink-soft">{{ $quiz->questions_count }} questions</div>
                    </div>
                    <a href="{{ route('student.exams.prepare', $quiz) }}" class="btn-primary inline-flex">Start</a>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-line bg-paper p-6 text-sm text-ink-soft">No published practice sets yet.</div>
            @endforelse
        </div>
    </div>

    <div class="panel p-6">
        <h2 class="section-title">Recent results</h2>
        <div class="mt-4 space-y-3">
            @forelse($attempts as $attempt)
                <a href="{{ route('student.exams.result', $attempt) }}" class="block rounded-xl border border-line p-4 transition hover:border-accent hover:bg-accent-soft/40">
                    <div class="font-semibold">{{ $attempt->quiz?->title }}</div>
                    <div class="mt-1 text-sm text-ink-soft">{{ $attempt->score_percent }}% · {{ $attempt->statusLabel() }}</div>
                </a>
            @empty
                <div class="text-sm text-ink-soft">No attempts yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

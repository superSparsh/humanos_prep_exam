@extends('layouts.app')

@section('eyebrow', 'Insights')
@section('title', 'Analytics')

@section('content')
@php
    $avgScore = (float) $summary['avg_score'];
    $passRate = (float) $summary['pass_rate'];
@endphp

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <div class="stat">
        <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Attempts</div>
        <div class="stat-value">{{ number_format($summary['attempts']) }}</div>
        <div class="mt-1 text-xs font-semibold capitalize text-ink-soft">Submitted / expired</div>
    </div>
    <div class="stat">
        <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Average score</div>
        <div class="stat-value">{{ $avgScore }}%</div>
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line">
            <div class="h-full rounded-full bg-accent" style="width: {{ min(100, max(0, $avgScore)) }}%"></div>
        </div>
    </div>
    <div class="stat">
        <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Pass rate</div>
        <div class="stat-value {{ $passRate >= 60 ? 'text-ok' : ($passRate > 0 ? 'text-warn' : '') }}">{{ $passRate }}%</div>
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line">
            <div class="h-full rounded-full {{ $passRate >= 60 ? 'bg-ok' : 'bg-warn' }}" style="width: {{ min(100, max(0, $passRate)) }}%"></div>
        </div>
    </div>
    <div class="stat">
        <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Active students</div>
        <div class="stat-value">{{ number_format($summary['active_students']) }}</div>
        <div class="mt-1 text-xs font-semibold capitalize text-ink-soft">Currently enrolled</div>
    </div>
</div>

<div class="mt-6 grid gap-5 lg:grid-cols-2">
    <section class="panel overflow-hidden">
        <div class="border-b border-line px-5 py-4">
            <h2 class="section-title">Quiz performance</h2>
            <p class="mt-0.5 text-sm text-ink-soft">Top quizzes by attempt volume</p>
        </div>

        @if($byQuiz->isEmpty())
            <div class="px-5 py-10 text-center">
                <div class="text-sm font-medium text-ink">No quiz data yet</div>
                <p class="mt-1 text-sm text-ink-soft">Completed attempts will show average scores here.</p>
            </div>
        @else
            <ul class="divide-y divide-line">
                @foreach($byQuiz as $quiz)
                    <li class="px-5 py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold tracking-tight">{{ $quiz->title }}</div>
                                <div class="mt-0.5 text-xs text-ink-soft">
                                    {{ number_format($quiz->attempts_count) }}
                                    {{ \Illuminate\Support\Str::plural('attempt', $quiz->attempts_count) }}
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <div class="text-sm font-semibold tabular-nums tracking-tight">{{ round($quiz->avg_score ?? 0, 1) }}%</div>
                                <div class="text-[0.65rem] text-ink-soft">avg score</div>
                            </div>
                        </div>
                        <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-line">
                            <div
                                class="h-full rounded-full {{ round($quiz->avg_score ?? 0, 1) >= 70 ? 'bg-ok' : (round($quiz->avg_score ?? 0, 1) >= 40 ? 'bg-accent' : 'bg-warn') }}"
                                style="width: {{ min(100, max(0, round($quiz->avg_score ?? 0, 1))) }}%"
                            ></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="panel overflow-hidden">
        <div class="border-b border-line px-5 py-4">
            <h2 class="section-title">Hardest questions</h2>
            <p class="mt-0.5 text-sm text-ink-soft">Lowest correct rate first</p>
        </div>

        @if($hardQuestions->isEmpty())
            <div class="px-5 py-10 text-center">
                <div class="text-sm font-medium text-ink">No answer logs yet</div>
                <p class="mt-1 text-sm text-ink-soft">Once students answer questions, difficulty will appear here.</p>
            </div>
        @else
            <ul class="divide-y divide-line">
                @foreach($hardQuestions as $question)
                    <li class="px-5 py-3.5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-md bg-paper text-xs font-semibold tabular-nums text-ink-soft">
                                    {{ $loop->iteration }}
                                </span>
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-semibold tracking-tight">{{ $question->question_id }}</div>
                                    <div class="mt-0.5 text-xs text-ink-soft">
                                        {{ number_format($question->total) }}
                                        {{ \Illuminate\Support\Str::plural('attempt', $question->total) }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                @php
                                    $correctPct = $question->total
                                        ? round(($question->correct_count / $question->total) * 100, 1)
                                        : 0;
                                    $difficulty = $correctPct < 40 ? 'Hard' : ($correctPct < 70 ? 'Medium' : 'Easy');
                                    $badgeClass = $correctPct < 40 ? 'badge-bad' : ($correctPct < 70 ? 'badge-warn' : 'badge-ok');
                                    $barClass = $correctPct < 40 ? 'bg-bad' : ($correctPct < 70 ? 'bg-warn' : 'bg-ok');
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ $difficulty }}</span>
                                <span class="min-w-[3.25rem] text-right text-sm font-semibold tabular-nums tracking-tight">{{ $correctPct }}%</span>
                            </div>
                        </div>
                        <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-line">
                            <div class="h-full rounded-full {{ $barClass }}" style="width: {{ min(100, max(0, $correctPct)) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection

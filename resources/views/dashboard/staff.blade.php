@extends('layouts.app')

@section('eyebrow', 'Overview')
@section('title', 'Dashboard')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <div class="stat"><div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Students</div><div class="stat-value">{{ $stats['students'] }}</div></div>
    <div class="stat"><div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Professors</div><div class="stat-value">{{ $stats['professors'] }}</div></div>
    <div class="stat"><div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Questions</div><div class="stat-value">{{ $stats['questions'] }}</div></div>
    <div class="stat"><div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Quizzes</div><div class="stat-value">{{ $stats['quizzes'] }}</div></div>
    <div class="stat"><div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Completed attempts</div><div class="stat-value">{{ $stats['attempts'] }}</div></div>
    <div class="stat"><div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Overall accuracy</div><div class="stat-value">{{ $stats['accuracy'] }}%</div></div>
</div>

<div class="panel mt-6 overflow-hidden">
    <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
        <div>
            <h2 class="section-title">Recent attempts</h2>
            <p class="mt-0.5 text-sm text-ink-soft">Latest exam activity across the lab</p>
        </div>
    </div>
    <div class="table-wrap !rounded-none !border-0">
        <table class="data">
            <thead>
            <tr>
                <th>Student</th>
                <th>Quiz</th>
                <th>Score</th>
                <th>Status</th>
                <th>When</th>
            </tr>
            </thead>
            <tbody>
            @forelse($recentAttempts as $attempt)
                <tr>
                    <td class="font-medium">{{ $attempt->user?->name }}</td>
                    <td>{{ $attempt->quiz?->title }}</td>
                    <td>{{ $attempt->score_percent }}%</td>
                    <td>
                        <span class="badge {{ $attempt->passed ? 'badge-ok' : 'badge-warn' }}">
                            {{ $attempt->statusLabel() }}{{ $attempt->passed ? ' · Pass' : '' }}
                        </span>
                    </td>
                    <td class="text-ink-soft">{{ optional($attempt->submitted_at ?? $attempt->created_at)->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-ink-soft">No attempts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

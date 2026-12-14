@extends('layouts.app')

@section('eyebrow', 'Results')
@section('title', $quiz->title)

@section('content')
<div class="panel mb-4 p-5">
    {{-- Client: hide quiz duration (kept for later) --}}
    {{-- <div class="text-sm text-ink-soft">{{ $quiz->duration_minutes }} min · pass {{ $quiz->pass_mark }}% · {{ $quiz->questions()->count() }} questions</div> --}}
    <div class="text-sm text-ink-soft">pass {{ $quiz->pass_mark }}% · {{ $quiz->questions()->count() }} questions</div>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
        <tr>
            <th>Student</th>
            <th>Score</th>
            <th>Result</th>
            <th>Status</th>
            <th>Submitted</th>
        </tr>
        </thead>
        <tbody>
        @forelse($attempts as $attempt)
            <tr>
                <td>{{ $attempt->user?->name }} <span class="text-xs text-ink-soft">{{ $attempt->user?->student_code }}</span></td>
                <td>{{ $attempt->score_correct }}/{{ $attempt->score_total }} ({{ $attempt->score_percent }}%)</td>
                <td><span class="badge {{ $attempt->passed ? 'badge-ok' : 'badge-bad' }}">{{ $attempt->passed ? 'Pass' : 'Fail' }}</span></td>
                <td>{{ $attempt->statusLabel() }}</td>
                <td>{{ optional($attempt->submitted_at)->format('d M Y H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">No completed attempts yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $attempts->links() }}</div>
@endsection

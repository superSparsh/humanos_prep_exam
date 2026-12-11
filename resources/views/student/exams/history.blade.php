@extends('layouts.app')

@section('eyebrow', 'Student')
@section('title', 'My results')

@section('content')
<form class="filter-bar mb-4" method="GET" action="{{ route('student.exams.history') }}">
    <input
        class="input"
        type="search"
        name="q"
        value="{{ $q ?? request('q') }}"
        placeholder="Search by quiz, score, or status"
    >
    <button class="btn-secondary" type="submit">Search</button>
    @if(!empty($q))
        <a class="btn-ghost" href="{{ route('student.exams.history') }}">Clear</a>
    @endif
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
        <tr>
            <th>Quiz</th>
            <th>Score</th>
            <th>Result</th>
            <th>Status</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse($attempts as $attempt)
            <tr>
                <td>{{ $attempt->quiz?->title }}</td>
                <td>{{ $attempt->score_percent }}%</td>
                <td>
                    @if(in_array($attempt->status, ['submitted','expired']))
                        {{-- Client: hide Pass/Fail framing — show score context instead --}}
                        {{-- <span class="badge {{ $attempt->passed ? 'badge-ok' : 'badge-bad' }}">{{ $attempt->passed ? 'Pass' : 'Fail' }}</span> --}}
                        <span class="badge badge-muted">{{ $attempt->score_correct }}/{{ $attempt->score_total }}</span>
                    @else
                        <span class="badge badge-warn">In Progress</span>
                    @endif
                </td>
                <td>{{ $attempt->statusLabel() }}</td>
                <td class="text-right">
                    @if($attempt->status === 'in_progress')
                        <a class="btn-primary btn-sm" href="{{ route('student.exams.take', $attempt) }}">Continue</a>
                    @else
                        <a class="btn-ghost btn-sm" href="{{ route('student.exams.result', $attempt) }}">View</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">{{ !empty($q) ? 'No matching attempts.' : 'No attempts yet.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $attempts->links() }}</div>
@endsection

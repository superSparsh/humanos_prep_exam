@extends('layouts.app')

@section('eyebrow', 'Quizzes')
@section('title', 'Exam links · '.$quiz->title)

@section('actions')
    <a href="{{ route('admin.quizzes.edit', $quiz) }}" class="btn-secondary">Edit quiz</a>
@endsection

@section('content')
@if(session('new_invite_url'))
    <div class="flash-success">
        New encrypted link ready:
        <a class="font-semibold underline" href="{{ session('new_invite_url') }}" target="_blank" rel="noopener">
            {{ session('new_invite_url') }}
        </a>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-[0.9fr_1.1fr]">
    <div class="panel p-5 sm:p-6">
        <h2 class="section-title">Create one-time link</h2>
        <p class="mt-1 text-sm text-ink-soft">Each link is encrypted and works once. Share it with a student to open the exam.</p>
        <form method="POST" action="{{ route('admin.quizzes.invites.store', $quiz) }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="label">Label</label>
                <input class="input" name="label" placeholder="e.g. Batch A – Student 12">
            </div>
            <div>
                <label class="label">Expires at (optional)</label>
                <input class="input" type="datetime-local" name="expires_at">
            </div>
            <div>
                <label class="label">How many links</label>
                <input class="input" type="number" name="count" value="1" min="1" max="50">
            </div>
            <button class="btn-primary w-full sm:w-auto">Generate link(s)</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Label</th>
                <th>Status</th>
                <th>Link</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($invites as $invite)
                <tr>
                    <td>
                        <div class="font-semibold">{{ $invite->label ?: 'Invite' }}</div>
                        <div class="text-xs text-ink-soft">{{ $invite->created_at->format('d M Y H:i') }}</div>
                    </td>
                    <td>
                        @if($invite->used_at)
                            <span class="badge badge-muted">Used</span>
                        @elseif(! $invite->is_active || ($invite->expires_at && $invite->expires_at->isPast()))
                            <span class="badge badge-bad">Inactive</span>
                        @else
                            <span class="badge badge-ok">Ready</span>
                        @endif
                    </td>
                    <td class="max-w-[240px]">
                        <a class="block truncate text-xs font-medium text-accent underline decoration-accent/30 underline-offset-2 hover:decoration-accent" href="{{ $invite->publicUrl() }}" target="_blank" rel="noopener">{{ $invite->publicUrl() }}</a>
                    </td>
                    <td class="text-right">
                        <form method="POST" action="{{ route('admin.quizzes.invites.destroy', [$quiz, $invite]) }}" onsubmit="return confirm('Delete link?')">
                            @csrf @method('DELETE')
                            <button class="btn-danger-soft btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-ink-soft">No links yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $invites->links() }}</div>
@endsection

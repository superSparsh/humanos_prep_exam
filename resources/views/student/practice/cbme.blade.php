@extends('layouts.app')

@section('eyebrow', 'CBME learning')
@section('title', 'Topics')

@section('actions')
    <a href="{{ route('student.practice.hub') }}" class="btn-ghost">All modes</a>
@endsection

@section('content')
<div class="grid gap-4 md:grid-cols-2">
    @forelse($topics as $topic)
        <div class="panel p-6">
            <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">{{ $topic->topic_id }}</div>
            <h2 class="mt-2 section-title">{{ $topic->name }}</h2>
            <div class="mt-4">
                <span class="badge badge-muted">{{ $topic->questions_count }} questions</span>
            </div>
            <a href="{{ route('student.practice.cbme.prepare', $topic->topic_id) }}" class="btn-primary mt-5 inline-flex">
                Start practice
            </a>
        </div>
    @empty
        <div class="panel col-span-full p-8 text-ink-soft">No CBME topics with questions yet.</div>
    @endforelse
</div>
@endsection

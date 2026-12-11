@extends('layouts.app')

@section('eyebrow', 'Practice')
@section('title', 'Choose a learning path')

@section('content')
<div class="grid gap-4 md:grid-cols-2">
    <a href="{{ route('student.practice.cbme') }}" class="panel block p-6 transition hover:border-accent">
        <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">Option A</div>
        <h2 class="mt-2 section-title">CBME learning</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-soft">
            Pick a CBME topic and practise its questions in order.
        </p>
        <span class="btn-primary mt-5 inline-flex">Browse topics</span>
    </a>

    <a href="{{ route('student.practice.regions') }}" class="panel block p-6 transition hover:border-accent">
        <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">Option B</div>
        <h2 class="mt-2 section-title">Region-based learning</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-soft">
            Pick a body region and practise questions for that region.
        </p>
        <span class="btn-primary mt-5 inline-flex">Browse regions</span>
    </a>
</div>
@endsection

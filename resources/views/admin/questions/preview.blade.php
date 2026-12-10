@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Preview · '.$question->question_id)

@section('actions')
    <a href="{{ route('admin.questions.edit', $question) }}" class="btn-secondary">Edit</a>
    <a href="{{ route('admin.questions.index') }}" class="btn-ghost">All questions</a>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <div>
        @include('partials.anatomy_viewer', [
            'src' => $modelUrl,
            'cameraView' => $question->camera_view ?: 'ANT',
            'heightClass' => 'min-h-[360px] aspect-video',
            'emptyText' => $question->target_zid
                ? 'Asset not registered for '.$question->target_zid
                : 'No target_zid on this question.',
        ])
        <div class="mt-3 flex flex-wrap gap-2 text-sm">
            @if($question->target_zid)
                <span class="badge badge-muted">Target {{ $question->target_zid }}</span>
            @endif
            @if($question->camera_view)
                <span class="badge badge-muted">{{ $question->camera_view }}</span>
            @endif
            <span class="badge badge-muted">{{ $question->allow_rotate ? 'Rotate on' : 'Rotate off' }}</span>
        </div>
    </div>

    <div class="panel p-5 sm:p-6">
        <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">{{ $question->question_id }} · v{{ $question->version }}</div>
        <h2 class="mt-2 section-title leading-snug">{{ $question->stem }}</h2>
        <div class="mt-5 space-y-2">
            @foreach($question->optionsMap() as $letter => $text)
                <div class="rounded-xl border px-3 py-2.5 text-sm {{ $letter === $question->correct_option ? 'border-accent bg-accent-soft' : 'border-line bg-white' }}">
                    <span class="font-semibold">{{ $letter }}.</span> {{ $text }}
                    @if($letter === $question->correct_option)
                        <span class="ml-2 text-xs font-semibold text-accent">Correct</span>
                    @endif
                </div>
            @endforeach
        </div>
        @if($question->key_point)
            <p class="mt-4 text-sm text-ink-soft"><strong class="text-ink">Key point:</strong> {{ $question->key_point }}</p>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
@endpush
